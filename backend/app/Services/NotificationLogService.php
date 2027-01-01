<?php

namespace App\Services;

use App\Models\DeviceRegistration;
use App\Support\FcmSendException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class NotificationLogService
{
    // An unavailable log must not interrupt existing scheduled or queued deliveries.
    // Do not report the exception itself: SQL bindings or HTTP traces can contain secrets.
    private function safely(string $operation, callable $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $e) {
            Log::warning('Notification log operation failed', ['operation' => $operation, 'exception' => $e::class]);
            return null;
        }
    }

    public function open(
        string $eventType, ?string $eventRef, string $title, string $body, array $data = [],
        array $refs = [], bool $isTest = false, ?int $userId = null, string $triggeredBy = 'scheduler'
    ): ?int {
        return $this->safely('open', function () use ($eventType, $eventRef, $title, $body, $data, $refs, $isTest, $userId, $triggeredBy) {
            $identity = ['event_type' => $eventType, 'event_ref' => $eventRef];
            $values = $identity + [
                'title' => mb_substr($title, 0, 200), 'body_preview' => mb_substr($body, 0, 255),
                'data' => json_encode(array_map('strval', $data), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'daily_fact_id' => $refs['daily_fact_id'] ?? null, 'push_campaign_id' => $refs['push_campaign_id'] ?? null,
                'is_test' => $isTest, 'attempted_by' => $userId, 'triggered_by' => $triggeredBy,
                'status' => 'sending', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ];
            if ($eventRef === null) {
                return DB::table('notification_sends')->insertGetId($values);
            }
            DB::table('notification_sends')->insertOrIgnore($values);
            return DB::table('notification_sends')->where($identity)->value('id');
        });
    }

    public function campaignSendId(int $campaignId): ?int
    {
        return $this->safely('lookup', fn () => DB::table('notification_sends')
            ->where('event_type', 'campaign')->where('event_ref', 'campaign:'.$campaignId)->value('id'));
    }

    private function targets(int $sendId): Builder
    {
        return DB::table('notification_send_targets')->where('notification_send_id', $sendId);
    }

    public function target(?int $sendId, int $deviceId): bool
    {
        if (!$sendId) {
            return false;
        }
        return (bool) $this->safely('target', fn () => DB::transaction(function () use ($sendId, $deviceId) {
            $key = ['notification_send_id' => $sendId, 'device_registration_id' => $deviceId];
            $inserted = DB::table('notification_send_targets')->insertOrIgnore($key + [
                'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($inserted) {
                DB::table('notification_sends')->where('id', $sendId)->increment('total_targets');
                return true;
            }
            return DB::table('notification_send_targets')->where($key)->exists();
        }, 3));
    }

    public function success(?int $sendId, int $deviceId, string $providerMessageId): void
    {
        $this->record($sendId, $deviceId, 'sent', ['provider_message_id' => mb_substr($providerMessageId, 0, 255)]);
    }

    public function failure(?int $sendId, int $deviceId, Throwable $e, ?DeviceRegistration $device = null): void
    {
        $failure = FcmSendException::fromThrowable($e);
        if ($failure->invalidatesToken()) {
            // Do not invalidate a replacement token submitted while FCM was responding.
            $this->safely('invalidate', fn () => DB::table('device_registrations')->where('id', $deviceId)
                ->when($device, fn ($q) => $q->where('fcm_token', $device->getRawOriginal('fcm_token')))
                ->whereNull('push_token_invalid_at')->update(['push_token_invalid_at' => now()]));
        }
        $prefix = $failure->retryable && $failure->retryAfterSeconds !== null
            ? 'Retry-After: '.$failure->retryAfterSeconds.'s — ' : '';
        $message = $failure->providerMessage ?: $failure->getMessage();
        if ($device && $failure->providerMessage) {
            $message = str_replace(array_filter([$device->fcm_token, $device->token_hash]), '[redacted]', $message);
        }
        $this->record($sendId, $deviceId, 'failed', [
            'error_code' => substr($failure->errorCode, 0, 48),
            'error_status' => $failure->fcmStatus === null ? null : substr($failure->fcmStatus, 0, 48),
            'http_status' => $failure->httpStatus, 'error_message' => mb_substr($prefix.$message, 0, 255),
        ], $failure->retryable);
    }

    public function skipped(?int $sendId, int $deviceId, string $reason = 'TOKEN_WITHDRAWN'): void
    {
        $this->record($sendId, $deviceId, 'skipped', ['error_code' => $reason]);
    }

    private function record(?int $sendId, int $deviceId, string $status, array $values, bool $retryable = false): void
    {
        if (!$sendId) {
            return;
        }
        $result = $values + [
            'status' => $status, 'provider_message_id' => null, 'error_code' => null,
            'error_status' => null, 'http_status' => null, 'error_message' => null,
        ];
        $this->safely('record', fn () => DB::transaction(function () use ($sendId, $deviceId, $status, $result, $retryable) {
            $target = $this->targets($sendId)->where('device_registration_id', $deviceId)->lockForUpdate()->first();
            if (!$target) {
                return;
            }
            $now = now();
            $changes = $result + ['retryable' => $retryable, 'updated_at' => $now];
            if ($status !== 'skipped') {
                $number = $target->attempts + 1;
                DB::table('notification_send_attempts')->insert($result + [
                    'notification_send_target_id' => $target->id, 'attempt_no' => $number, 'created_at' => $now,
                ]);
                $changes += [
                    'attempts' => $number, 'first_attempted_at' => $target->first_attempted_at ?? $now,
                    'last_attempted_at' => $now,
                ];
            }
            $this->targets($sendId)->where('id', $target->id)->update($changes);
            if ($status !== $target->status) {
                $counters = [$status.'_count' => 1];
                if (in_array($target->status, ['sent', 'failed', 'skipped'], true)) {
                    $counters[$target->status.'_count'] = -1;
                }
                DB::table('notification_sends')->where('id', $sendId)->incrementEach($counters, ['updated_at' => $now]);
            }
        }, 3));
    }

    /** The two manual actions resolve an ID again immediately before the only network call. */
    public function deliver(
        FcmSender $fcm, int $sendId, int $deviceId, bool $test, string $title, string $body,
        array $data, ?array $translations = null
    ): string {
        $device = null;
        try {
            $device = DeviceRegistration::find($deviceId);
            if (!$device?->canReceivePush() || ($test && !$device->is_test_device)) {
                $this->skipped($sendId, $deviceId);
                return 'skipped';
            }
            if ($translations !== null) {
                [$title, $body] = DailyFactPushDispatcher::notification($translations, $device->locale);
            }
            $message = $fcm->send($device->fcm_token, $title, $body, $data);
        } catch (Throwable $e) {
            $this->failure($sendId, $deviceId, $e, $device);
            return 'failed';
        }
        $this->success($sendId, $deviceId, $message);
        return 'sent';
    }

    public function close(?int $sendId, bool $retry = false): void
    {
        if (!$sendId) {
            return;
        }
        $this->safely('close', fn () => DB::transaction(function () use ($sendId, $retry) {
            $header = DB::table('notification_sends')->where('id', $sendId);
            $header->lockForUpdate()->first();
            $counts = $this->targets($sendId)->groupBy('status')->selectRaw('status, COUNT(*) AS n')->pluck('n', 'status');
            $changes = [
                'status' => 'finished', 'finished_at' => now(), 'updated_at' => now(),
                'total_targets' => $counts->sum(), 'sent_count' => $counts->get('sent', 0),
                'failed_count' => $counts->get('failed', 0), 'skipped_count' => $counts->get('skipped', 0),
            ];
            if ($retry) {
                $changes['retry_count'] = DB::raw('retry_count + 1');
            }
            $header->update($changes);
        }, 3));
    }
}
