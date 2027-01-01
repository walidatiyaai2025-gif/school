<?php
namespace App\Services;

use App\Models\FirebaseCredential;
use App\Support\FcmSendException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FcmSender
{
    private ?string $cachedToken = null;
    private int $cachedTokenUntil = 0;
    private ?string $cachedTokenAccount = null;

    public function isConfigured(): bool
    {
        try {
            $this->credentials();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    private function credentials(): array
    {
        // Dashboard credentials take precedence; preserve legacy server configuration.
        $saved = FirebaseCredential::query()->find(1);
        if ($saved) {
            return [$saved->project_id, json_decode($saved->service_account, true, 32, JSON_THROW_ON_ERROR)];
        }
        $file = config('schoolpdf.service_account_file');
        $project = config('schoolpdf.firebase_project');
        if (!$file || !$project || !is_file($file)) {
            throw new RuntimeException('Firebase service account is not configured');
        }
        return [$project, json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR)];
    }

    public function verifyServiceAccount(string $json): void
    {
        $this->oauthToken(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
    }

    private function oauthToken(array $account): string
    {
        if (empty($account['client_email']) || empty($account['private_key'])) {
            throw new RuntimeException('Invalid Firebase service account');
        }
        // One sender instance may push to many devices; reuse the OAuth
        // token instead of minting one per device.
        if ($this->cachedToken !== null && $this->cachedTokenAccount === $account['client_email']
            && time() < $this->cachedTokenUntil) {
            return $this->cachedToken;
        }
        $now = time();
        $claim = [
            'iss'=>$account['client_email'],
            'scope'=>'https://www.googleapis.com/auth/firebase.messaging',
            'aud'=>'https://oauth2.googleapis.com/token',
            'iat'=>$now, 'exp'=>$now+3000,
        ];
        $unsigned = $this->b64(json_encode(['alg'=>'RS256','typ'=>'JWT'], JSON_THROW_ON_ERROR))
            .'.'.$this->b64(json_encode($claim, JSON_THROW_ON_ERROR));
        if (!openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Firebase OAuth signing failed');
        }
        $response = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'=>$unsigned.'.'.$this->b64($signature),
        ]);
        if (!$response->successful()) throw new RuntimeException('Firebase OAuth returned HTTP '.$response->status());
        $token = $response->json('access_token');
        if (!is_string($token) || $token === '') throw new RuntimeException('Firebase OAuth token missing');
        $this->cachedToken = $token;
        $this->cachedTokenAccount = $account['client_email'];
        $this->cachedTokenUntil = time() + 2400;
        return $token;
    }

    public function send(#[\SensitiveParameter] string $token, string $title, string $body, array $data = []): string
    {
        try {
            [$project, $account] = $this->credentials();
            $accessToken = $this->oauthToken($account);
            $response = Http::withToken($accessToken)->timeout(20)->post(
                'https://fcm.googleapis.com/v1/projects/'.rawurlencode($project).'/messages:send',
                ['message'=>array_filter([
                    'token'=>$token,
                    'notification'=>['title'=>$title,'body'=>$body],
                    'data'=>array_map('strval', $data),
                    'android'=>['notification'=>['channel_id'=>'schoolpdf_updates']],
                    'apns'=>['payload'=>['aps'=>['sound'=>'default']]],
                ], fn ($value) => $value !== [])]
            );
        } catch (ConnectionException) {
            throw new FcmSendException(null);
        }

        $secrets = [$token, $accessToken, $account['private_key'], $account['client_email']];
        if (!$response->successful()) {
            throw FcmSendException::fromResponse($response, $secrets);
        }
        $name = (string) $response->json('name', '');
        return str_replace(array_filter($secrets), '[redacted]', $name);
    }
}
