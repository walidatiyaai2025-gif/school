<?php

namespace Tests\Feature;

use App\Models\DeviceRegistration;
use App\Models\User;
use App\Services\FcmSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mockery\MockInterface;

trait InteractsWithNotificationLog
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->admin = User::create([
            'name' => 'Operator', 'email' => 'operator@example.invalid', 'password' => 'example-password',
            'role' => 'super_admin', 'is_active' => true,
        ]);
        $this->actingAs($this->admin);
    }

    private function mockFcm(int $sends, ?callable $answer = null, bool $configured = true): void
    {
        $this->mock(FcmSender::class, function (MockInterface $mock) use ($sends, $answer, $configured) {
            $mock->shouldReceive('isConfigured')->andReturn($configured);
            $mock->shouldReceive('send')->times($sends)
                ->andReturnUsing($answer ?? fn () => 'projects/demo/messages/1');
        });
    }

    private function device(array $overrides = []): DeviceRegistration
    {
        return DeviceRegistration::create($overrides + [
            'installation_id' => (string) Str::uuid(), 'token_hash' => hash('sha256', Str::random(40)),
            'platform' => 'android', 'app_version' => '1.1.31', 'locale' => 'en',
            'notifications_enabled' => true, 'push_opt_in' => true, 'analytics_consent' => false,
            'fcm_token' => Str::random(80), 'last_seen_at' => now(),
        ]);
    }

    private function due(): CarbonImmutable
    {
        return CarbonImmutable::parse(today()->toDateString().' 06:00:00', 'UTC');
    }

    private function payload(array $ids): array
    {
        return ['title' => 'Check delivery', 'body' => 'An isolated test', 'device_ids' => $ids];
    }
}
