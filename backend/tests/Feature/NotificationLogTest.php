<?php

namespace Tests\Feature;

use App\Jobs\SendCampaign;
use App\Jobs\SendOnePush;
use App\Models\PushCampaign;
use App\Services\DailyFactPushDispatcher;
use App\Services\NotificationLogService;
use App\Support\FcmSendException;
use GuzzleHttp\Psr7\Response as HttpResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationLogTest extends TestCase
{
    use InteractsWithNotificationLog;

    public function test_due_fact_logs_localized_result_and_real_error_code(): void
    {
        $bad = $this->device();
        $this->device(['locale' => 'ar']);
        $payloads = [];
        $this->mockFcm(2, function ($token, $title, $body, $data) use ($bad, &$payloads) {
            $payloads[] = [$title, $body, $data];
            if ($token === $bad->fcm_token) {
                throw new FcmSendException(429, 'RESOURCE_EXHAUSTED', 'QUOTA_EXCEEDED', 45, 'Rate limited');
            }
            return 'projects/demo/messages/2';
        });
        $this->assertSame(1, app(DailyFactPushDispatcher::class)->dispatchDue($this->due()));
        $send = DB::table('notification_sends')->sole();
        $this->assertSame('daily_fact', $send->event_type);
        $this->assertSame('daily_fact:1', $send->event_ref);
        $this->assertSame(1, $send->daily_fact_id);
        $this->assertSame('finished', $send->status);
        $this->assertSame(['Daily fact', 'معلومة كل يوم'], array_column($payloads, 0));
        $this->assertSame($payloads[0][1], $send->body_preview);
        $this->assertSame(['type' => 'daily_fact', 'fact_id' => '1', 'document_id' => 'fact:'.today()->toDateString()], $payloads[0][2]);
        $this->assertSame($payloads[0][2], json_decode($send->data, true));
        $this->assertSame([2, 1, 1, 0], [$send->total_targets, $send->sent_count, $send->failed_count, $send->skipped_count]);
        $this->assertDatabaseCount('notification_send_targets', 2);
        $this->assertDatabaseCount('notification_send_attempts', 2);
        $this->assertDatabaseHas('notification_send_targets', [
            'device_registration_id' => $bad->id, 'status' => 'failed', 'error_code' => 'QUOTA_EXCEEDED',
            'error_status' => 'RESOURCE_EXHAUSTED', 'http_status' => 429, 'retryable' => 1,
            'error_message' => 'Retry-After: 45s — Rate limited',
        ]);
        $this->assertNull($bad->fresh()->push_token_invalid_at);
        $this->get('/admin/daily-facts?edit=1')->assertOk()->assertSee('نجح 1 / فشل 1')
            ->assertSee(route('admin.notifications.show', $send->id))->assertSee('لم يُرسل بعد')->assertDontSee('Push scheduled');
    }

    public function test_repeat_dispatch_and_reopen_never_duplicate_a_fact_or_reset_counts(): void
    {
        $this->mockFcm(1);
        $this->device();
        $dispatcher = app(DailyFactPushDispatcher::class);
        $this->assertSame(1, $dispatcher->dispatchDue($this->due()));
        $this->assertSame(0, $dispatcher->dispatchDue($this->due()));
        $send = DB::table('notification_sends')->sole();
        $this->assertSame($send->id, app(NotificationLogService::class)->open('daily_fact', 'daily_fact:1', 'Other', 'Other'));
        $this->assertEquals($send, DB::table('notification_sends')->sole());
        $this->assertDatabaseCount('notification_send_attempts', 1);
    }

    public function test_campaign_log_matches_delivery_rows_and_preserves_queue_transitions(): void
    {
        $bad = $this->device(['country_code' => 'KW']);
        $this->mockFcm(2, fn ($token) => $token === $bad->fcm_token
            ? throw new FcmSendException(403, 'PERMISSION_DENIED', 'SENDER_ID_MISMATCH') : 'projects/demo/messages/2');
        $this->device(['country_code' => 'KW']);
        $this->device(['country_code' => 'EG']);
        $this->device(['country_code' => 'KW', 'push_token_invalid_at' => now()]);
        $campaign = PushCampaign::create([
            'title' => 'Campaign', 'body' => 'Message', 'country_code' => 'KW',
            'status' => 'queued', 'created_by' => $this->admin->id,
        ]);
        SendCampaign::dispatchSync($campaign->id);
        $send = DB::table('notification_sends')->sole();
        $this->assertSame('campaign:'.$campaign->id, $send->event_ref);
        $this->assertSame($this->admin->id, $send->attempted_by);
        $this->assertSame('admin_save', $send->triggered_by);
        $this->assertSame('finished', $campaign->fresh()->status);
        $this->assertSame('finished', $send->status);
        $this->assertSame([2, 1, 1], [$send->total_targets, $send->sent_count, $send->failed_count]);
        $this->assertSame(DB::table('push_deliveries')->pluck('status', 'device_registration_id')->all(),
            DB::table('notification_send_targets')->pluck('status', 'device_registration_id')->all());
        $this->assertDatabaseHas('notification_send_targets', ['error_code' => 'SENDER_ID_MISMATCH', 'retryable' => false]);
        $this->assertNull($bad->fresh()->push_token_invalid_at);
        $this->get('/admin/notifications/'.$send->id)->assertOk()->assertDontSee('Invalid token')->assertDontSee('/retry');
    }

    public function test_queued_campaign_rechecks_consent_and_skips_without_an_attempt(): void
    {
        $this->mockFcm(0);
        $device = $this->device();
        $campaign = PushCampaign::create(['title' => 'Queued', 'body' => 'Review', 'created_by' => $this->admin->id, 'status' => 'queued']);
        Queue::fake([SendOnePush::class]);
        SendCampaign::dispatchSync($campaign->id);
        $this->assertDatabaseHas('notification_send_targets', ['status' => 'queued']);
        $device->update(['push_opt_in' => false]);
        app()->call([new SendOnePush(DB::table('push_deliveries')->sole()->id), 'handle']);
        $this->assertDatabaseHas('notification_sends', ['status' => 'finished', 'skipped_count' => 1]);
        $this->assertDatabaseHas('push_campaigns', ['status' => 'finished', 'failed_count' => 1]);
        $this->assertDatabaseCount('notification_send_attempts', 0);
    }

    public function test_fcm_details_retry_after_fallbacks_and_redaction_without_http(): void
    {
        $this->mockFcm(0);
        $secret = 'sensitive-example';
        $response = new Response(new HttpResponse(404, ['Retry-After' => '23'], json_encode(['error' => [
            'status' => 'NOT_FOUND', 'message' => 'Unknown '.$secret,
            'details' => [
                ['@type' => 'google.rpc.BadRequest', 'errorCode' => 'OTHER'],
                ['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED'],
            ],
        ]])));
        $e = FcmSendException::fromResponse($response, [$secret]);
        $this->assertSame('FCM send HTTP 404: NOT_FOUND', $e->getMessage());
        $this->assertSame('UNREGISTERED', $e->errorCode);
        $this->assertSame(23, $e->retryAfterSeconds);
        $this->assertFalse($e->retryable);
        $this->assertTrue($e->invalidatesToken());
        $this->assertStringNotContainsString($secret, json_encode($e));
        $fallback = FcmSendException::fromResponse(new Response(new HttpResponse(503, [], '{}')), []);
        $this->assertSame('HTTP_503', $fallback->errorCode);
        $this->assertTrue($fallback->retryable);
        $this->assertSame('INTERNAL', (new FcmSendException(500, 'INTERNAL'))->errorCode);
        $this->assertFalse((new FcmSendException(403, 'THIRD_PARTY_PERMISSION_DENIED'))->retryable);
        $this->assertFalse((new FcmSendException(401, 'UNAUTHENTICATED'))->retryable);
    }

    public function test_guarded_migration_preserves_existing_devices_and_history_on_repeat(): void
    {
        $this->mockFcm(1);
        $device = $this->device();
        app(DailyFactPushDispatcher::class)->dispatchDue($this->due());
        $migration = require database_path('migrations/2027_01_07_000001_create_notification_log.php');
        $migration->up();
        $migration->up();
        $this->assertFalse($device->fresh()->is_test_device);
        $this->assertDatabaseCount('notification_send_attempts', 1);
        $log = app(NotificationLogService::class);
        $this->assertNotSame($log->open('test', null, 'A', 'B'), $log->open('test', null, 'A', 'B'));
    }

    public function test_one_broken_log_row_does_not_interrupt_daily_delivery(): void
    {
        $this->mockFcm(2);
        $this->device();
        $this->device();
        DB::statement("CREATE TRIGGER skip_first BEFORE INSERT ON notification_send_attempts
            WHEN NEW.notification_send_target_id = 1 BEGIN SELECT RAISE(ABORT, 'test row'); END");
        $this->assertSame(2, app(DailyFactPushDispatcher::class)->dispatchDue($this->due()));
        $this->assertDatabaseCount('daily_fact_push_deliveries', 2);
        $this->assertDatabaseHas('notification_send_attempts', ['notification_send_target_id' => 2, 'status' => 'sent']);
    }

    public function test_log_filters_metrics_pagination_and_device_readiness_are_scoped(): void
    {
        $this->mockFcm(0);
        $log = app(NotificationLogService::class);
        $first = $this->device(['last_seen_at' => now()->subDay(), 'is_test_device' => true]);
        $devices = collect(range(1, 26))->map(fn ($i) => $this->device(['last_seen_at' => now()->subMinutes($i)]));
        $id = $log->open('campaign', 'campaign:sample', 'Campaign', 'Short');
        foreach ($devices as $index => $d) {
            $log->target($id, $d->id);
            if ($index === 0) {
                $log->success($id, $d->id, 'projects/demo/messages/1');
            } else {
                $log->failure($id, $d->id, new FcmSendException(500, 'INTERNAL'));
            }
        }
        $log->close($id);
        $test = $log->open('test', 'test:sample', 'Test', 'Message', isTest: true);
        $log->target($test, $first->id);
        $log->success($test, $first->id, 'projects/demo/messages/2');
        $log->close($test);
        $page = $this->get('/admin/notifications?size_notifications_page=25')->assertOk()
            ->assertSee('size_notifications_page')->assertSee('data-admin-panel="devices"', false);
        $this->assertSame([$test, $id], $page->viewData('items')->pluck('id')->all());
        $this->assertSame(25, $page->viewData('items')->perPage());
        $this->assertSame(25, $page->viewData('recent')->count());
        $this->assertSame($devices->first()->id, $page->viewData('recent')->first()->id);
        $this->assertSame([$first->id], $page->viewData('marked')->pluck('id')->all());
        $this->assertSame(1, $page->viewData('retryableSends'));
        $this->assertSame([2, 2, 25], array_values((array) $page->viewData('today')));
        foreach (['test=0' => [$id], 'status=sent_only' => [$test], 'type=campaign&status=has_failures' => [$id],
            'from='.today()->addDay()->toDateString() => [], 'to='.today()->subDay()->toDateString() => []] as $query => $expected) {
            $this->assertSame($expected, $this->get('/admin/notifications?'.$query)->assertOk()->viewData('items')->pluck('id')->all());
        }
        $targets = $this->get("/admin/notifications/$id?status=failed&size_targets_page=25")->assertOk()
            ->assertSee('size_targets_page')->viewData('targets');
        $this->assertSame(25, $targets->total());
        $this->assertSame(25, $targets->perPage());
        $this->get('/admin/notifications?device_key=forbidden-example')->assertUnprocessable()->assertDontSee('forbidden-example');
        $this->get("/admin/notifications/$id?fcm_token=forbidden-example")->assertUnprocessable()->assertDontSee('forbidden-example');
    }
}
