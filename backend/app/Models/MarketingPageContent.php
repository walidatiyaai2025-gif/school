<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MarketingPageContent extends Model
{
    protected $guarded = [];
    protected $casts = [
        'published_at' => 'datetime',
        'draft_sections' => 'array',
        'published_sections' => 'array',
    ];
}
