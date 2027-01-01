<?php

namespace App\Http\Controllers\Admin;

use App\Models\DeviceRegistration;
use App\Services\FcmSender;
use App\Services\NotificationLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class TestSendController
{
    public function send(Request $request, FcmSender $fcm, NotificationLogService $log)
    {
        abort_if($request->except('_token', 'title', 'body', 'device_ids'), 422);
        $input = $request->validate([
            'title' => 'required|string|max:140', 'body' => 'required|string|max:500',
            'device_ids' => 'required|array|list|min:1|max:10',
            'device_ids.*' => 'required|integer|min:1|distinct',
        ]);
        $ids = array_map('intval', $input['device_ids']);
        sort($ids);
        $devices = DeviceRegistration::whereKey($ids)->get()->keyBy('id');
        $invalid = [];
        foreach ($ids as $id) {
            $device = $devices->get($id);
            if (!$device?->is_test_device) {
                $invalid[] = $device ? substr($device->installation_id, 0, 8).'…' : '#***'.substr((string) $id, -1);
            }
        }
        abort_if($invalid, 422, 'أجهزة غير معلّمة للتجربة أو غير موجودة / Unmarked or missing devices: '.implode(', ', $invalid));
        if (!$fcm->isConfigured()) {
            return back()->withErrors(['firebase' => 'Firebase غير مربوط']);
        }
        if (!$devices->contains(fn ($device) => $device->canReceivePush())) {
            $reasons = $devices->map(fn ($device) => match (true) {
                !$device->notifications_enabled => 'الإشعارات مغلقة / Notifications off',
                !$device->push_opt_in => 'لا توجد موافقة / Opted out',
                (bool) $device->push_token_invalid_at => 'رمز غير صالح / Invalid token',
                default => 'لا يوجد رمز / No token',
            })->unique();
            return back()->withErrors(['device_ids' => $reasons->implode(' · ')]);
        }

        // The rate limit alone still allows five identical submissions. Serialize identical
        // requests regardless of selection order, and remember completion for a minute.
        $key = 'notification-test:'.hash('sha256', json_encode([$ids, $input['title'], $input['body']], JSON_THROW_ON_ERROR));
        $lock = Cache::lock($key, 300);
        if (!$lock->get()) {
            return back()->with('ok', 'جاري الإرسال');
        }
        try {
            if ($previous = Cache::get($key.':done')) {
                return back()->with('ok', 'تم تنفيذ هذه التجربة بالفعل')->with('notification_id', $previous);
            }
            // A test has no source record. Preserve a long message in its string data
            // payload so that a retry sends the full text, never the 255-character preview.
            $data = ['type' => 'test'];
            if (mb_strlen($input['body']) > 255) {
                $data['body'] = $input['body'];
            }
            $sendId = $log->open('test', 'test:'.Str::uuid(), $input['title'], $input['body'],
                $data, [], true, $request->user()->id, 'admin_test');
            abort_unless($sendId, 503, 'Notification log unavailable');
            $counts = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
            foreach ($ids as $id) {
                if (!$log->target($sendId, $id)) {
                    $counts['skipped']++;
                    continue;
                }
                $result = $log->deliver($fcm, $sendId, $id, true, $input['title'], $input['body'], $data);
                $counts[$result]++;
            }
            $log->close($sendId);
            Cache::put($key.':done', $sendId, 60);
            $sent = $counts['sent'];
            $failed = $counts['failed'];
            $total = $sent + $failed;
            return back()->with('notification_id', $sendId)
                ->with('ok', "تم إرسال تجربة إلى $total جهاز: نجح {$sent}، فشل $failed")
                ->with('ok_en', "Tested $total devices. Sent $sent, failed $failed.");
        } finally {
            $lock->release();
        }
    }
}
