<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;
use SensitiveParameter;
use Throwable;

final class FcmSendException extends RuntimeException
{
    public readonly ?string $errorCode;
    public readonly bool $retryable;

    public function __construct(
        public readonly ?int $httpStatus,
        public readonly ?string $fcmStatus = null,
        ?string $errorCode = null,
        public readonly ?int $retryAfterSeconds = null,
        public readonly ?string $providerMessage = null,
    ) {
        $this->errorCode = $errorCode ?? $fcmStatus ?? ($httpStatus ? 'HTTP_'.$httpStatus : 'TRANSPORT');
        $this->retryable = $this->isRetryable();
        parent::__construct($httpStatus === null
            ? 'FCM send failed: '.$this->errorCode
            : 'FCM send HTTP '.$httpStatus.': '.substr((string) $fcmStatus, 0, 100));
    }

    public static function fromResponse(#[SensitiveParameter] Response $response, #[SensitiveParameter] array $secrets): self
    {
        // FCM may echo a supplied value in a validation error. Never keep the response or headers.
        $redact = static function ($value) use ($secrets): ?string {
            if (!is_string($value) || $value === '') {
                return null;
            }
            return str_replace(array_filter($secrets), '[redacted]', $value);
        };
        $identifier = static function ($value) use ($redact): ?string {
            $value = $redact($value);
            return $value && preg_match('/^[A-Z][A-Z0-9_]*$/D', $value) ? $value : null;
        };
        $code = null;
        $details = $response->json('error.details');
        foreach (is_array($details) ? $details : [] as $detail) {
            if (($detail['@type'] ?? null) === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') {
                $code = $identifier($detail['errorCode'] ?? null);
                break;
            }
        }
        $header = trim((string) $response->header('Retry-After'));
        $seconds = null;
        if (ctype_digit($header)) {
            $seconds = (int) $header;
        } elseif ($header !== '' && ($date = strtotime($header)) !== false) {
            $seconds = max(0, $date - time());
        }
        $message = $redact($response->json('error.message'));
        if ($message !== null) {
            $message = preg_replace('/Bearer\s+\S+|-----BEGIN .*?KEY-----.*|[A-Za-z0-9_:.=-]{64,}/is', '[redacted]', $message);
        }
        return new self($response->status(), $identifier($response->json('error.status')), $code, $seconds, $message);
    }

    public static function fromThrowable(Throwable $e): self
    {
        if ($e instanceof self) {
            return $e;
        }
        // Support old jobs still returning the original, tightly scoped HTTP error.
        if (preg_match('/^FCM send HTTP (\d{3}): ([A-Z][A-Z0-9_]{0,47})$/D', $e->getMessage(), $matches)) {
            return new self((int) $matches[1], $matches[2]);
        }
        // Never persist arbitrary transport traces, credential errors or exception text.
        $transport = $e instanceof ConnectionException || preg_match('/timed? ?out|connection (failed|refused)/i', $e->getMessage());
        return new self(null, null, $transport ? 'TRANSPORT' : 'SEND_ERROR');
    }

    public function isRetryable(): bool
    {
        return match ($this->errorCode) {
            'UNREGISTERED', 'INVALID_ARGUMENT', 'SENDER_ID_MISMATCH', 'THIRD_PARTY_PERMISSION_DENIED' => false,
            'UNAVAILABLE', 'INTERNAL', 'QUOTA_EXCEEDED', 'TRANSPORT' => true,
            default => in_array($this->httpStatus, [429, 500, 503], true),
        };
    }

    public function invalidatesToken(): bool
    {
        return in_array($this->errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true);
    }
}
