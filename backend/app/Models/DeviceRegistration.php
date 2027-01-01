<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class DeviceRegistration extends Model
{
    use Prunable;

    protected $fillable = [
        'installation_id', 'token_hash', 'platform', 'app_version', 'country_code', 'locale',
        'notifications_enabled', 'push_opt_in', 'analytics_consent', 'fcm_token', 'last_seen_at',
        'is_test_device', 'test_label', 'test_device_marked_at', 'push_token_invalid_at',
    ];

    protected $hidden = ['token_hash', 'fcm_token'];

    protected function casts(): array
    {
        return [
            'notifications_enabled' => 'boolean', 'push_opt_in' => 'boolean',
            'analytics_consent' => 'boolean', 'fcm_token' => 'encrypted', 'last_seen_at' => 'datetime',
            'is_test_device' => 'boolean', 'test_device_marked_at' => 'datetime', 'push_token_invalid_at' => 'datetime',
        ];
    }

    public function prunable()
    {
        return static::where('last_seen_at', '<', now()->subDays(90));
    }

    public function canReceivePush(): bool
    {
        try {
            return $this->push_opt_in && $this->notifications_enabled && !$this->push_token_invalid_at
                && filled($this->fcm_token);
        } catch (DecryptException) {
            return false;
        }
    }
}
