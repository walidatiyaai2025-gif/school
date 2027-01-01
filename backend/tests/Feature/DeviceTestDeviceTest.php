<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

class DeviceTestDeviceTest extends TestCase
{
    use InteractsWithNotificationLog;

    public function test_mark_and_unmark_manage_label_timestamp_and_masked_id(): void
    {
        $this->mockFcm(0);
        $device = $this->device();
        $url = '/admin/notifications/test-devices';
        $this->post($url, ['device_id' => $device->id, 'action' => 'mark', 'test_label' => 'QA phone'])
            ->assertRedirect()->assertSessionHas('ok', fn ($message) => str_contains($message, substr($device->installation_id, 0, 8))
                && !str_contains($message, $device->installation_id));
        $this->assertTrue($device->refresh()->is_test_device);
        $this->assertNotNull($device->test_device_marked_at);
        $this->assertSame('QA phone', $device->test_label);
        $this->post($url, ['device_id' => $device->id, 'action' => 'unmark'])->assertRedirect();
        $this->assertFalse($device->refresh()->is_test_device);
        $this->assertNull($device->test_device_marked_at);
        $this->assertNull($device->test_label);
    }

    public function test_all_notification_routes_require_an_active_super_admin(): void
    {
        $this->mockFcm(0);
        $this->admin->update(['role' => 'admin']);
        $this->get('/admin/notifications')->assertForbidden();
        $this->get('/admin/notifications/1')->assertForbidden();
        foreach (['test-send', 'test-devices', '1/retry'] as $path) {
            $this->post('/admin/notifications/'.$path)->assertForbidden();
        }
        $this->admin->update(['role' => 'super_admin', 'is_active' => false]);
        $this->get('/admin/notifications')->assertForbidden();
    }

    public function test_heartbeat_requires_a_presented_token_to_clear_invalidation(): void
    {
        $this->mockFcm(0);
        $key = Str::random(40);
        $device = $this->device(['token_hash' => hash('sha256', $key), 'push_token_invalid_at' => now()]);
        $this->withHeaders(['X-SchoolPDF-Install-ID' => $device->installation_id, 'X-SchoolPDF-Device-Key' => $key]);
        $this->postJson('/api/v1/device/heartbeat', ['locale' => 'ar'])->assertOk();
        $this->assertNotNull($device->fresh()->push_token_invalid_at);
        $this->postJson('/api/v1/device/heartbeat', ['fcm_token' => Str::random(70)])->assertOk();
        $this->assertNull($device->fresh()->push_token_invalid_at);
    }
}
