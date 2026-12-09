<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardedAdAttempt extends Model {
    protected $fillable = [
        'token_hash', 'ad_unit_id', 'platform', 'game',
        'transaction_id', 'verified_at', 'expires_at',
    ];

    protected function casts(): array {
        return [
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
