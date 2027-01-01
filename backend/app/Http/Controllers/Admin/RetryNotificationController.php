<?php

namespace App\Http\Controllers\Admin;

use App\Services\FcmSender;
use App\Services\NotificationLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class RetryNotificationController
{
    // Shared cPanel requests have a short execution limit and no persistent worker.
    // Bound each press by both target count and elapsed time, even on a slow connection.
    private const LIMIT = 100;

    public function __invoke(Request $request, int $send, FcmSender $fcm, NotificationLogService $log)
    {
        abort_if($request->except('_token'), 422);
        $item = DB::table('notification_sends')->find($send);
        abort_unless($item, 404);
        $lock = Cache::lock('notification-retry:'.$send, 120);
        if (!$lock->get()) {
            return back()->with('ok', 'جاري إعادة الإرسال بالفعل');
        }
        try {
            if ($item->status !== 'finished') {
                return back()->with('ok', 'جاري الإرسال');
            }
            if (!$fcm->isConfigured()) {
                return back()->withErrors(['firebase' => 'Firebase غير مربوط']);
            }
            $failed = DB::table('notification_send_targets')->where('notification_send_id', $send)->where('status', 'failed');
            $eligible = (clone $failed)->where('retryable', true);
            // Prefer the rest of this pass over endlessly repeating a failing first page.
            $cursorKey = 'notification-retry-cursor:'.$send;
            $after = (int) Cache::get($cursorKey, 0);
            if ($after && !(clone $eligible)->where('id', '>', $after)->exists()) {
                $after = 0;
            }
            $targets = (clone $eligible)->where('id', '>', $after)->orderBy('id')->limit(self::LIMIT)->get();
            if ($targets->isEmpty()) {
                $permanent = $failed->count();
                return back()->with('ok', "لا يوجد ما يمكن إعادة إرساله. أخطاء دائمة: $permanent")
                    ->with('ok_en', "Nothing to retry. Permanent failures: $permanent");
            }
            $data = json_decode($item->data ?? '[]', true, 32, JSON_THROW_ON_ERROR);
            $body = $item->is_test ? ($data['body'] ?? $item->body_preview) : $item->body_preview;
            if ($item->push_campaign_id) {
                $body = DB::table('push_campaigns')->where('id', $item->push_campaign_id)->value('body') ?? $body;
            }
            $translations = null;
            if ($item->daily_fact_id) {
                $json = DB::table('daily_facts')->where('id', $item->daily_fact_id)->value('translations');
                $translations = $json ? json_decode($json, true) : null;
            }
            $counts = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
            $deadline = microtime(true) + 20;
            foreach ($targets as $target) {
                if (microtime(true) >= $deadline || !$lock->isOwnedByCurrentProcess()) {
                    break;
                }
                // Consume eligibility before contacting FCM. Even a lost response or log
                // failure must never make a successful delivery automatically eligible again.
                $claimed = (clone $eligible)->where('id', $target->id)->where('attempts', $target->attempts)
                    ->update(['retryable' => false, 'updated_at' => now()]);
                if (!$claimed) {
                    continue;
                }
                $after = $target->id;
                $result = $log->deliver($fcm, $send, $target->device_registration_id, (bool) $item->is_test,
                    $item->title, $body, $data, $translations);
                $counts[$result]++;
            }
            $log->close($send, retry: true);
            $sent = $counts['sent'];
            $errors = $counts['failed'];
            $total = $sent + $errors;
            $remaining = $eligible->count();
            if ($remaining && (clone $eligible)->where('id', '>', $after)->exists()) {
                Cache::put($cursorKey, $after, 3600);
            } else {
                Cache::forget($cursorKey);
            }
            $permanent = (clone $failed)->where('retryable', false)->count();
            $ar = "أُعيد الإرسال إلى $total جهاز: نجح {$sent}، فشل $errors. متبقي $remaining";
            $en = "Retried $total devices. Sent $sent, failed $errors. Remaining: $remaining";
            if ($remaining) {
                $ar .= '، اضغط إعادة المحاولة مرة أخرى.';
                $en .= '. Press Retry again to continue.';
            }
            if ($permanent) {
                $ar .= " أخطاء دائمة: $permanent";
                $en .= " Permanent failures: $permanent";
            }
            return back()->with('ok', $ar)->with('ok_en', $en);
        } finally {
            $lock->release();
        }
    }
}
