<?php

namespace Tests\Feature;

use App\Models\DeviceRegistration;
use App\Services\DailyFactPushDispatcher;
use App\Services\NotificationLogService;
use App\Support\FcmSendException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetryNotificationTest extends TestCase
{
    use InteractsWithNotificationLog;

    private function failedSend(DeviceRegistration $device, bool $test = false): int
    {
        $log = app(NotificationLogService::class);
        $id = $log->open($test ? 'test' : 'campaign', null, 'Original', 'Body', isTest: $test);
        $log->target($id, $device->id);
        $log->failure($id, $device->id, new FcmSendException(503, 'UNAVAILABLE'));
        $log->close($id);
        return $id;
    }

    public function test_retry_only_contacts_failed_targets_of_one_send_and_keeps_localized_payload(): void
    {
        $this->device(['locale' => 'ar']);
        $bad = $this->device(['locale' => 'fr']);
        $this->device(['locale' => 'ar']);
        $another = $this->failedSend($bad);
        $calls = [];
        $this->mockFcm(4, function ($token, $title, $body, $data) use ($bad, &$calls) {
            $calls[] = [$token, $title, $body, $data];
            if ($token === $bad->fcm_token && count($calls) < 4) {
                throw new FcmSendException(503, 'UNAVAILABLE');
            }
            return 'projects/demo/messages/'.count($calls);
        });
        app(DailyFactPushDispatcher::class)->dispatchDue($this->due());
        $send = DB::table('notification_sends')->where('event_type', 'daily_fact')->sole();
        $this->get('/admin/notifications/'.$send->id)->assertOk()->assertSee('/retry');
        $this->post('/admin/notifications/'.$send->id.'/retry')->assertRedirect();
        $this->assertCount(4, $calls);
        $this->assertSame($calls[1], $calls[3]);
        $this->assertSame('Daily fact', $calls[3][1]);
        $this->assertSame([1, 2, 1], DB::table('notification_send_targets')->where('notification_send_id', $send->id)
            ->orderBy('device_registration_id')->pluck('attempts')->all());
        $this->assertDatabaseHas('notification_sends', ['id' => $send->id, 'sent_count' => 3, 'failed_count' => 0, 'retry_count' => 1]);
        $this->assertDatabaseHas('notification_sends', ['id' => $another, 'failed_count' => 1, 'retry_count' => 0]);
        $this->assertDatabaseCount('daily_fact_push_deliveries', 3);
    }

    public function test_unregistered_is_never_retried_and_is_excluded_from_next_fact(): void
    {
        $bad = $this->device();
        $this->mockFcm(1, fn () => throw new FcmSendException(404, 'NOT_FOUND', 'UNREGISTERED'));
        $dispatcher = app(DailyFactPushDispatcher::class);
        $dispatcher->dispatchDue($this->due());
        $this->assertNotNull($bad->fresh()->push_token_invalid_at);
        $this->assertNotNull($bad->fresh()->fcm_token);
        $id = DB::table('notification_sends')->sole()->id;
        $this->get("/admin/notifications/$id")->assertOk()->assertDontSee('/retry')
            ->assertSee('كل الأجهزة الفاشلة توكنها غير صالح');
        $this->post("/admin/notifications/$id/retry")->assertSessionHas('ok', fn ($v) => str_contains($v, 'لا يوجد ما يمكن إعادة إرساله'));
        $this->assertSame(0, $dispatcher->dispatchDue($this->due()->addDay()));
        $this->assertDatabaseCount('notification_sends', 1);
        $this->assertDatabaseHas('notification_send_targets', ['attempts' => 1, 'error_code' => 'UNREGISTERED', 'retryable' => false]);
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'retry_count' => 0]);
    }

    public function test_consent_withdrawal_and_unmarking_skip_without_another_attempt(): void
    {
        $this->mockFcm(0);
        foreach (['notifications_enabled' => false, 'push_opt_in' => false, 'fcm_token' => null,
            'push_token_invalid_at' => now(), 'is_test_device' => false] as $field => $value) {
            $device = $this->device(['is_test_device' => true]);
            $id = $this->failedSend($device, true);
            $device->update([$field => $value]);
            $this->post("/admin/notifications/$id/retry")->assertRedirect();
            $this->assertDatabaseHas('notification_send_targets', [
                'notification_send_id' => $id, 'status' => 'skipped', 'attempts' => 1,
                'error_code' => 'TOKEN_WITHDRAWN', 'retryable' => false,
            ]);
            $this->assertDatabaseHas('notification_sends', ['id' => $id, 'skipped_count' => 1, 'failed_count' => 0]);
        }
        $this->assertDatabaseCount('notification_send_attempts', 5);
    }

    public function test_overlapping_presses_run_once_and_release_the_send_lock(): void
    {
        $id = $this->failedSend($this->device());
        $url = "/admin/notifications/$id/retry";
        $this->mockFcm(1);
        $lock = Cache::lock('notification-retry:'.$id, 120);
        $this->assertTrue($lock->get());
        $this->post($url)->assertSessionHas('ok', 'جاري إعادة الإرسال بالفعل');
        $this->assertDatabaseCount('notification_send_attempts', 1);
        $lock->release();
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('notification_send_attempts', 2);
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'sent_count' => 1, 'retry_count' => 1]);
        $this->assertTrue($lock->get());
        $lock->release();
    }

    public function test_attempts_are_append_only_and_permanent_retry_invalidates_the_token(): void
    {
        $device = $this->device();
        $id = $this->failedSend($device);
        $first = DB::table('notification_send_attempts')->sole();
        $this->mockFcm(1, fn () => throw new FcmSendException(400, 'INVALID_ARGUMENT'));
        $this->post("/admin/notifications/$id/retry")->assertRedirect();
        $this->post("/admin/notifications/$id/retry")->assertRedirect();
        $this->assertNotNull($device->fresh()->push_token_invalid_at);
        $this->assertEquals($first, DB::table('notification_send_attempts')->find($first->id));
        $this->assertDatabaseCount('notification_send_attempts', 2);
        $this->assertDatabaseHas('notification_send_attempts', ['attempt_no' => 2, 'error_code' => 'INVALID_ARGUMENT', 'http_status' => 400]);
        $this->assertDatabaseHas('notification_send_targets', ['attempts' => 2, 'retryable' => false]);
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'retry_count' => 1, 'failed_count' => 1]);
        $this->get("/admin/notifications/$id")->assertOk()->assertSee('UNAVAILABLE')->assertSee('INVALID_ARGUMENT');
    }

    public function test_batch_is_capped_at_one_hundred_and_next_press_continues(): void
    {
        $this->mockFcm(101);
        $log = app(NotificationLogService::class);
        $id = $log->open('campaign', null, 'Batch', 'Message');
        for ($i = 0; $i < 101; $i++) {
            $device = $this->device();
            $log->target($id, $device->id);
            $log->failure($id, $device->id, new FcmSendException(null));
        }
        $log->close($id);
        $this->post("/admin/notifications/$id/retry")->assertSessionHas('ok', fn ($v) => str_contains($v, 'متبقي 1'));
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'sent_count' => 100, 'failed_count' => 1, 'retry_count' => 1]);
        $this->post("/admin/notifications/$id/retry")->assertRedirect();
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'sent_count' => 101, 'failed_count' => 0, 'retry_count' => 2]);
        $this->assertDatabaseCount('notification_send_attempts', 202);
    }

    public function test_full_test_content_survives_transient_failure_and_preview_truncation(): void
    {
        $device = $this->device(['is_test_device' => true]);
        $payload = $this->payload([$device->id]);
        $payload['body'] = str_repeat('ع', 500);
        $bodies = [];
        $this->mockFcm(2, function ($token, $title, $body) use (&$bodies) {
            $bodies[] = $body;
            if (count($bodies) === 1) {
                throw new \Illuminate\Http\Client\ConnectionException('Connection failed '.$token);
            }
            return 'projects/demo/messages/22';
        });
        $this->post('/admin/notifications/test-send', $payload)->assertRedirect();
        $send = DB::table('notification_sends')->sole();
        $this->assertSame(255, mb_strlen($send->body_preview));
        $this->assertDatabaseHas('notification_send_targets', ['error_code' => 'TRANSPORT', 'retryable' => true]);
        $this->assertStringNotContainsString($device->fcm_token, DB::table('notification_send_attempts')->sole()->error_message);
        $this->post('/admin/notifications/'.$send->id.'/retry')->assertRedirect();
        $this->assertSame([$payload['body'], $payload['body']], $bodies);
        $this->assertDatabaseHas('notification_send_targets', ['attempts' => 2, 'status' => 'sent', 'error_code' => null]);
    }

    public function test_missing_send_and_unconfigured_retry_do_not_mutate_targets(): void
    {
        $this->mockFcm(0, configured: false);
        $id = $this->failedSend($this->device());
        $this->post('/admin/notifications/999/retry')->assertNotFound();
        $this->post("/admin/notifications/$id/retry")->assertSessionHasErrors('firebase');
        $this->assertDatabaseHas('notification_sends', ['id' => $id, 'retry_count' => 0]);
        $this->assertDatabaseCount('notification_send_attempts', 1);
    }
}
