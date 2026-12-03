<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MarketingMedia extends Model
{
    protected $table = 'marketing_media';
    protected $guarded = [];
    protected $casts = ['bytes' => 'integer'];
}
