<?php

namespace Tests\Feature;

use App\Support\FcmSendException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestSendTest extends TestCase
{
    use InteractsWithNotificationLog;

    private const URL = '/admin/notifications/test-send';

    public function test_unmarked_or_missing_device_is_refused_before_opening_a_send(): void
    {
        $this->mockFcm(0);
        $device = $this->device();
        $this->postJson(self::URL, $this->payload([$device->id]))->assertUnprocessable()
            ->assertSee(substr($device->installation_id, 0, 8))->assertDontSee($device->installation_id);
        $this->postJson(self::URL, $this->payload([99999]))->assertUnprocessable()->assertDontSee('99999');
        $this->postJson(self::URL, $this->payload([]))->assertUnprocessable();
        $this->assertDatabaseCount('notification_sends', 0);
    }

    public function test_one_unmarked_device_rejects_the_entire_selection(): void
    {
        $this->mockFcm(0);
        $marked = $this->device(['is_test_device' => true]);
        $other = $this->device();
        $this->post(self::URL, $this->payload([$marked->id, $other->id]))->assertUnprocessable();
        $this->assertDatabaseCount('notification_sends', 0);
        $this->assertDatabaseCount('notification_send_targets', 0);
    }

    public function test_only_marked_ready_devices_receive_a_test_and_others_are_skipped(): void
    {
        $good = $this->device(['is_test_device' => true]);
        $off = $this->device(['is_test_device' => true, 'notifications_enabled' => false]);
        $this->device(['is_test_device' => true]);
        $this->mockFcm(1, function ($token) use ($good) {
            $this->assertTrue($token === $good->fcm_token);
            return 'projects/demo/messages/7';
        });
        $this->from('/admin/notifications?panel=test')->post(self::URL, $this->payload([$good->id, $off->id]))
            ->assertRedirect('/admin/notifications?panel=test')->assertSessionHas('ok', 'تم إرسال تجربة إلى 1 جهاز: نجح 1، فشل 0');
        $send = DB::table('notification_sends')->sole();
        $this->assertSame('test', $send->event_type);
        $this->assertTrue((bool) $send->is_test);
        $this->assertSame('admin_test', $send->triggered_by);
        $this->assertSame($this->admin->id, $send->attempted_by);
        $this->assertSame([2, 1, 0, 1], [$send->total_targets, $send->sent_count, $send->failed_count, $send->skipped_count]);
        $this->assertDatabaseHas('notification_send_targets', ['device_registration_id' => $off->id,
            'status' => 'skipped', 'error_code' => 'TOKEN_WITHDRAWN', 'attempts' => 0, 'retryable' => false]);
        $this->assertDatabaseCount('notification_send_attempts', 1);
        $this->assertDatabaseCount('push_campaigns', 0);
        $this->assertDatabaseCount('daily_fact_push_deliveries', 0);
        $this->get('/admin/notifications')->assertOk()->assertSee(route('admin.notifications.show', $send->id))
            ->assertSee('Notifications off')->assertSee('data-admin-tabs="notifications"', false);
    }

    public function test_no_device_secret_in_responses_session_history_or_log(): void
    {
        $device = $this->device(['is_test_device' => true]);
        $this->mockFcm(1, fn ($token) => throw new FcmSendException(503, 'UNAVAILABLE', null, 3, 'Rejected '.$token));
        $payload = $this->payload([$device->id]);
        foreach (['fcm_token', 'device_key', 'token_hash'] as $key) {
            $this->postJson(self::URL, $payload + [$key => $device->fcm_token])
                ->assertUnprocessable()->assertDontSee($device->fcm_token);
        }
        $response = $this->post(self::URL, $payload)->assertRedirect();
        $send = DB::table('notification_sends')->sole();
        $output = $response->getContent().json_encode(session()->all())
            .$this->get('/admin/notifications')->assertOk()->getContent()
            .$this->get('/admin/notifications/'.$send->id)->assertOk()->assertSee('UNAVAILABLE')->getContent()
            .json_encode([$send, DB::table('notification_send_targets')->sole(), DB::table('notification_send_attempts')->sole()]);
        foreach ([$device->fcm_token, $device->token_hash, $device->installation_id, $device->getRawOriginal('fcm_token')] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_duplicate_presses_permutations_and_invalid_selections_cannot_resend(): void
    {
        $this->mockFcm(2);
        $ids = [$this->device(['is_test_device' => true])->id, $this->device(['is_test_device' => true])->id];
        $this->postJson(self::URL, $this->payload(range(1, 11)))->assertJsonValidationErrors('device_ids');
        $this->postJson(self::URL, $this->payload([$ids[0], $ids[0]]))->assertUnprocessable();
        $this->post(self::URL, $this->payload($ids))->assertRedirect();
        $this->post(self::URL, $this->payload(array_reverse($ids)))->assertSessionHas('ok', 'تم تنفيذ هذه التجربة بالفعل');
        $this->post(self::URL, $this->payload($ids))->assertRedirect();
        $this->post(self::URL, $this->payload($ids))->assertTooManyRequests();
        $this->assertDatabaseCount('notification_sends', 1);
        $this->assertDatabaseCount('notification_send_attempts', 2);
    }

    public function test_no_eligible_devices_or_missing_firebase_do_not_create_history(): void
    {
        $this->mockFcm(0);
        $device = $this->device(['is_test_device' => true, 'fcm_token' => null]);
        $this->post(self::URL, $this->payload([$device->id]))->assertSessionHasErrors('device_ids');
        $this->mockFcm(0, configured: false);
        $this->post(self::URL, $this->payload([$device->id]))->assertSessionHasErrors('firebase');
        $this->get('/admin/notifications')->assertOk()->assertSee('Firebase غير مربوط')->assertSee(route('admin.firebase.index'));
        $this->assertDatabaseCount('notification_sends', 0);
    }

    public function test_changed_test_mark_during_the_loop_blocks_later_device(): void
    {
        $first = $this->device(['is_test_device' => true]);
        $next = $this->device(['is_test_device' => true]);
        $this->mockFcm(1, function () use ($next) {
            $next->update(['is_test_device' => false]);
            return 'projects/demo/messages/1';
        });
        $this->post(self::URL, $this->payload([$first->id, $next->id]))->assertRedirect();
        $this->assertDatabaseHas('notification_send_targets', ['device_registration_id' => $next->id, 'status' => 'skipped']);
    }
}
