<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FirebaseCredential extends Model
{
    protected $fillable = ['project_id', 'service_account', 'last_verified_at', 'updated_by'];
    protected $hidden = ['service_account'];

    protected function casts(): array
    {
        return [
            'service_account' => 'encrypted',
            'last_verified_at' => 'datetime',
        ];
    }
}
