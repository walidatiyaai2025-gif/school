<?php

namespace Tests\Feature;

use App\Models\DeviceRegistration;
use App\Models\User;
use App\Services\DailyFactPushDispatcher;
use App\Services\FcmSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class DailyFactPushTest extends TestCase
{
    use RefreshDatabase;

    private function device(string $locale, bool $optIn = true, bool $token = true): DeviceRegistration
    {
        return DeviceRegistration::create([
            'installation_id' => (string) Str::uuid(),
            'token_hash' => hash('sha256', Str::random(40)),
            'platform' => 'android', 'app_version' => '1.1.31', 'locale' => $locale,
            'notifications_enabled' => $optIn, 'push_opt_in' => $optIn,
            'analytics_consent' => false,
            'fcm_token' => $token ? 'token-'.$locale.'-'.Str::random(6) : null,
            'last_seen_at' => now(),
        ]);
    }

    private function mockFcm(int $sends): void
    {
        $this->mock(FcmSender::class, function (Mockery\MockInterface $mock) use ($sends) {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('send')->times($sends)
                ->andReturnUsing(fn ($token, $title, $body, $data = []) => 'projects/x/messages/1');
        });
    }

    public function test_due_fact_pushes_once_per_opted_in_device_in_its_locale(): void
    {
        $this->device('ar');
        $this->device('en');
        $this->device('fr'); // no fr translation seeded -> English fallback
        $this->device('ar', optIn: false);
        $this->device('ar', token: false);
        $this->mockFcm(3);

        $dispatcher = app(DailyFactPushDispatcher::class);
        // Default schedule: publish_date 09:00 Asia/Kuwait (06:00 UTC).
        $before = CarbonImmutable::parse(today()->toDateString().' 05:59:00', 'UTC');
        $this->assertSame(0, $dispatcher->dispatchDue($before));
        $this->assertDatabaseCount('daily_fact_push_deliveries', 0);

        $due = CarbonImmutable::parse(today()->toDateString().' 06:00:00', 'UTC');
        $this->assertSame(3, $dispatcher->dispatchDue($due));
        $this->assertDatabaseCount('daily_fact_push_deliveries', 3);
        $this->assertSame(3, DB::table('daily_fact_push_deliveries')->where('status', 'sent')->count());
        $this->assertNotNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));

        // Idempotent: scheduler/admin/API re-runs never re-send.
        $this->assertSame(0, $dispatcher->dispatchDue($due->addHour()));
        $this->artisan('facts:dispatch-push')->assertSuccessful();
        $this->assertDatabaseCount('daily_fact_push_deliveries', 3);
    }

    public function test_future_fact_and_disabled_push_do_not_send_or_claim(): void
    {
        $this->device('ar');
        DB::table('daily_facts')->where('id', 1)
            ->update(['publish_date' => today()->addDay()->toDateString()]);
        $this->mockFcm(0);
        $due = CarbonImmutable::parse(today()->toDateString().' 12:00:00', 'UTC');
        $this->assertSame(0, app(DailyFactPushDispatcher::class)->dispatchDue($due));
        $this->assertNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));

        DB::table('daily_facts')->where('id', 1)
            ->update(['publish_date' => today()->toDateString()]);
        DB::table('daily_fact_settings')->update(['push_enabled' => false]);
        $this->assertSame(0, app(DailyFactPushDispatcher::class)->dispatchDue($due));
        $this->assertNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));
    }

    public function test_unconfigured_firebase_or_no_devices_does_not_claim_the_fact(): void
    {
        $due = CarbonImmutable::parse(today()->toDateString().' 12:00:00', 'UTC');
        $this->mock(FcmSender::class, function (Mockery\MockInterface $mock) {
            $mock->shouldReceive('isConfigured')->andReturnFalse();
            $mock->shouldNotReceive('send');
        });
        // No devices at all.
        $this->assertSame(0, app(DailyFactPushDispatcher::class)->dispatchDue($due));
        $this->assertNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));
        // Device exists but Firebase is not configured: still not claimed,
        // so configuring Firebase later the same day can still deliver.
        $this->device('ar');
        $this->assertSame(0, app(DailyFactPushDispatcher::class)->dispatchDue($due));
        $this->assertNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));
    }

    public function test_one_device_failure_does_not_block_others(): void
    {
        $bad = $this->device('ar');
        $this->device('en');
        $this->mock(FcmSender::class, function (Mockery\MockInterface $mock) use ($bad) {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('send')->twice()->andReturnUsing(
                function ($token) use ($bad) {
                    if ($token === $bad->fcm_token) {
                        throw new \RuntimeException('FCM send HTTP 404: UNREGISTERED');
                    }
                    return 'projects/x/messages/2';
                });
        });
        $due = CarbonImmutable::parse(today()->toDateString().' 12:00:00', 'UTC');
        $this->assertSame(1, app(DailyFactPushDispatcher::class)->dispatchDue($due));
        $this->assertSame(1, DB::table('daily_fact_push_deliveries')->where('status', 'sent')->count());
        $this->assertSame(1, DB::table('daily_fact_push_deliveries')->where('status', 'failed')->count());
    }

    public function test_admin_push_settings_validation_and_reschedule_rearms_push(): void
    {
        $admin = User::create(['name' => 'admin', 'email' => 'admin@example.invalid',
            'password' => Hash::make('secret123'), 'role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin);
        $this->postJson('/admin/daily-facts/settings', [
            'enabled' => 1, 'archive_days' => 30, 'push_enabled' => 1,
            'push_time' => '25:99', 'push_timezone' => 'Not/AZone',
        ])->assertJsonValidationErrors(['push_time', 'push_timezone']);
        $this->post('/admin/daily-facts/settings', [
            'enabled' => 1, 'archive_days' => 30, 'push_enabled' => 1,
            'push_time' => '08:30', 'push_timezone' => 'Africa/Cairo',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daily_fact_settings', [
            'push_enabled' => 1, 'push_time' => '08:30', 'push_timezone' => 'Africa/Cairo',
        ]);

        // A dispatched fact moved to a new date is re-armed; same-date edits are not.
        $device = $this->device('ar');
        DB::table('daily_facts')->where('id', 1)->update(['push_dispatched_at' => now()]);
        DB::table('daily_fact_push_deliveries')->insert([
            'daily_fact_id' => 1, 'device_registration_id' => $device->id,
            'status' => 'sent', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $row = DB::table('daily_facts')->where('id', 1)->first();
        $payload = ['translations' => json_decode($row->translations, true),
            'publish_date' => $row->publish_date, 'category' => 'science',
            'source_url' => $row->source_url, 'enabled' => 1];
        $this->post('/admin/daily-facts/1', $payload)->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));
        $this->assertDatabaseCount('daily_fact_push_deliveries', 1);

        DB::table('daily_facts')->where('id', 2)->update(['enabled' => false]);
        $payload['publish_date'] = today()->addDay()->toDateString();
        $this->post('/admin/daily-facts/1', $payload)->assertSessionHasNoErrors();
        $this->assertNull(DB::table('daily_facts')->where('id', 1)->value('push_dispatched_at'));
        $this->assertDatabaseCount('daily_fact_push_deliveries', 0);
    }
}
