<?php

namespace App\Jobs;

use App\Models\DeviceRegistration;
use App\Models\PushCampaign;
use App\Models\PushDelivery;
use App\Services\NotificationLogService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendCampaign implements ShouldQueue
{
    use Queueable;

    public $timeout = 120;

    public function __construct(public int $campaignId) {}

    public function handle(NotificationLogService $log): void
    {
        $campaign = PushCampaign::findOrFail($this->campaignId);
        if ($campaign->status !== 'queued') {
            return;
        }
        $query = DeviceRegistration::query()->where('notifications_enabled', true)
            ->where('push_opt_in', true)->whereNotNull('fcm_token')->whereNull('push_token_invalid_at');
        if ($campaign->country_code) {
            $query->where('country_code', $campaign->country_code);
        }
        $count = (clone $query)->count();
        $campaign->update(['status' => 'sending', 'total_targets' => $count]);
        $sendId = $log->open('campaign', 'campaign:'.$campaign->id, $campaign->title, $campaign->body,
            [], ['push_campaign_id' => $campaign->id], false, $campaign->created_by, 'admin_save');
        $query->orderBy('id')->chunkById(100, function ($devices) use ($campaign, $log, $sendId) {
            foreach ($devices as $device) {
                $delivery = PushDelivery::firstOrCreate([
                    'push_campaign_id' => $campaign->id, 'device_registration_id' => $device->id,
                ], ['status' => 'queued']);
                if ($delivery->wasRecentlyCreated) {
                    $log->target($sendId, $device->id);
                    SendOnePush::dispatch($delivery->id);
                }
            }
        });
        if ($count === 0) {
            $campaign->update(['status' => 'finished', 'sent_at' => now()]);
            $log->close($sendId);
        }
    }
}
