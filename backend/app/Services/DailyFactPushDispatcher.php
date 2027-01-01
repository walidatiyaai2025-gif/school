<?php

namespace App\Services;

use App\Http\Controllers\Admin\DailyFactController as AdminFacts;
use App\Models\DeviceRegistration;
use App\Support\FcmSendException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends one FCM push per opted-in device when a scheduled daily fact
 * becomes due (publish_date at the configured time/timezone).
 *
 * Idempotent: a fact is claimed once via push_dispatched_at, and each
 * (fact, device) pair has a unique delivery row, so re-running the
 * scheduler, the admin save hook or the opportunistic API trigger can
 * never send the same fact twice to the same device.
 */
final class DailyFactPushDispatcher
{
    public function __construct(
        private readonly FcmSender $fcm,
        private readonly NotificationLogService $log,
    ) {}

    /** Returns the number of pushes handed to FCM in this run. */
    public function dispatchDue(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now('UTC');
        $settings = DB::table('daily_fact_settings')->find(1);
        if (!$settings || !($settings->enabled ?? false) || !($settings->push_enabled ?? false)) {
            return 0;
        }
        $timezone = in_array($settings->push_timezone ?? '', timezone_identifiers_list(), true)
            ? $settings->push_timezone : 'Asia/Kuwait';
        $time = preg_match('/^\d{2}:\d{2}$/', (string) ($settings->push_time ?? ''))
            ? $settings->push_time : '09:00';

        $due = DB::table('daily_facts')
            ->where('enabled', true)
            ->whereNull('push_dispatched_at')
            ->where('publish_date', '<=', $now->setTimezone($timezone)->toDateString())
            ->orderByDesc('publish_date')->orderByDesc('id')
            ->get()
            ->filter(fn ($fact) => CarbonImmutable::parse($fact->publish_date.' '.$time, $timezone)
                ->lessThanOrEqualTo($now))
            ->values();
        if ($due->isEmpty()) {
            return 0;
        }
        $fact = $due->first();

        $targets = DeviceRegistration::query()
            ->where('notifications_enabled', true)
            ->where('push_opt_in', true)
            ->whereNotNull('fcm_token')
            ->whereNull('push_token_invalid_at');
        // Do not claim the fact when nobody can receive it yet (no opted-in
        // devices, or Firebase not configured): a later trigger the same
        // day can still deliver it instead of silently dropping the push.
        if ((clone $targets)->count() === 0 || !$this->fcm->isConfigured()) {
            return 0;
        }

        // Atomic claim: only one runner (cron, admin hook, API trigger)
        // wins, even when they fire at the same moment.
        $claimed = DB::table('daily_facts')->where('id', $fact->id)
            ->whereNull('push_dispatched_at')
            ->update(['push_dispatched_at' => $now, 'updated_at' => $now]);
        if ($claimed === 0) {
            return 0;
        }
        // Older undispatched facts are superseded by the latest one; mark
        // them so a scheduler outage never turns into a backlog of pushes.
        foreach ($due->skip(1) as $stale) {
            DB::table('daily_facts')->where('id', $stale->id)
                ->whereNull('push_dispatched_at')
                ->update(['push_dispatched_at' => $now, 'updated_at' => $now]);
        }

        $translations = json_decode((string) $fact->translations, true) ?: [];
        $firstLocale = (clone $targets)->orderBy('id')->value('locale');
        [, $preview] = self::notification($translations, (string) $firstLocale);
        $data = [
            'type' => 'daily_fact',
            'fact_id' => (string) $fact->id,
            // Existing mobile tap handling opens fact:<date>.
            'document_id' => 'fact:'.$fact->publish_date,
        ];
        $sendId = $this->log->open('daily_fact', 'daily_fact:'.$fact->id, 'معلومة كل يوم',
            $preview, $data, ['daily_fact_id' => $fact->id]);
        $sent = 0;
        $targets->orderBy('id')->chunkById(100, function ($devices) use ($fact, $translations, $data, $sendId, &$sent) {
            foreach ($devices as $device) {
                $deliveryId = DB::table('daily_fact_push_deliveries')->insertOrIgnore([
                    'daily_fact_id' => $fact->id,
                    'device_registration_id' => $device->id,
                    'status' => 'queued',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($deliveryId === 0) {
                    continue; // Already delivered/attempted for this device.
                }
                $this->log->target($sendId, $device->id);
                $current = null;
                try {
                    // A heartbeat can change consent after the chunk was read.
                    $current = $device->fresh();
                    if (!$current?->canReceivePush()) {
                        $this->log->skipped($sendId, $device->id);
                        DB::table('daily_fact_push_deliveries')
                            ->where('daily_fact_id', $fact->id)
                            ->where('device_registration_id', $device->id)
                            ->update(['status' => 'failed', 'error_message' => 'Token withdrawn or missing',
                                'updated_at' => now()]);
                        continue;
                    }
                    [$title, $body] = self::notification($translations, (string) $current->locale);
                    $message = $this->fcm->send((string) $current->fcm_token, $title, $body, $data);
                    DB::table('daily_fact_push_deliveries')
                        ->where('daily_fact_id', $fact->id)
                        ->where('device_registration_id', $device->id)
                        ->update(['status' => 'sent', 'provider_message_id' => $message,
                            'updated_at' => now()]);
                    $sent++;
                    $this->log->success($sendId, $device->id, $message);
                } catch (\Throwable $e) {
                    $e = FcmSendException::fromThrowable($e);
                    $this->log->failure($sendId, $device->id, $e, $current ?? $device);
                    // One bad token must not block the rest; the delivery row
                    // keeps the failure visible and prevents duplicate sends.
                    DB::table('daily_fact_push_deliveries')
                        ->where('daily_fact_id', $fact->id)
                        ->where('device_registration_id', $device->id)
                        ->update(['status' => 'failed',
                            'error_message' => mb_substr($e->getMessage(), 0, 250),
                            'updated_at' => now()]);
                    Log::warning('Daily fact push failed for one device', [
                        'fact_id' => $fact->id, 'error' => $e->getMessage(),
                    ]);
                }
            }
        });
        $this->log->close($sendId);
        return $sent;
    }

    /** Use exactly the same locale fallback and truncation on a manual retry. */
    public static function notification(array $translations, string $locale): array
    {
        $locale = self::locale($locale);
        $question = trim((string) ($translations[$locale]['question']
            ?? $translations['en']['question'] ?? ''));
        if ($question === '') {
            $question = trim((string) ($translations['ar']['question'] ?? ''));
        }
        return [
            $locale === 'ar' ? 'معلومة كل يوم' : 'Daily fact',
            mb_strlen($question) > 120 ? mb_substr($question, 0, 119).'…' : $question,
        ];
    }

    private static function locale(string $locale): string
    {
        if (in_array($locale, AdminFacts::LOCALES, true)) {
            return $locale;
        }
        $language = strtolower(strtok($locale, '-_') ?: '');
        foreach (AdminFacts::LOCALES as $candidate) {
            if (strtolower(strtok($candidate, '-')) === $language) {
                return $candidate;
            }
        }
        return 'en';
    }
}
