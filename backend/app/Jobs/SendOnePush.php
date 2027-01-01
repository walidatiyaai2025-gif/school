<?php

namespace App\Jobs;

use App\Models\PushDelivery;
use App\Services\FcmSender;
use App\Services\NotificationLogService;
use App\Support\FcmSendException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOnePush implements ShouldQueue
{
    use Queueable;

    public $timeout = 60;
    public $tries = 2;

    public function __construct(public int $deliveryId) {}

    public function handle(FcmSender $fcm, NotificationLogService $log): void
    {
        $delivery = PushDelivery::with('campaign')->find($this->deliveryId);
        if (!$delivery || $delivery->status !== 'queued') {
            return;
        }
        $campaign = $delivery->campaign;
        $sendId = $log->campaignSendId($campaign->id);
        $deviceId = $delivery->device_registration_id;
        $device = $delivery->device;
        try {
            if (!$device?->canReceivePush()) {
                // Keep the original campaign counters while distinguishing non-attempts in the log.
                $delivery->update(['status' => 'failed', 'error_message' => 'Token withdrawn or missing']);
                $campaign->increment('failed_count');
                $log->skipped($sendId, $deviceId);
            } else {
                $message = $fcm->send($device->fcm_token, $campaign->title, $campaign->body);
                $delivery->update(['status' => 'sent', 'provider_message_id' => $message]);
                $campaign->increment('sent_count');
                $log->success($sendId, $deviceId, $message);
            }
        } catch (\Throwable $e) {
            $failure = FcmSendException::fromThrowable($e);
            $delivery->update(['status' => 'failed', 'error_message' => mb_substr($failure->getMessage(), 0, 250)]);
            $campaign->increment('failed_count');
            $log->failure($sendId, $deviceId, $failure, $device);
        }
        $campaign->refresh();
        if (($campaign->sent_count + $campaign->failed_count) >= $campaign->total_targets && $campaign->status === 'sending') {
            $campaign->update(['status' => 'finished', 'sent_at' => now()]);
            $log->close($sendId);
        }
    }
}
