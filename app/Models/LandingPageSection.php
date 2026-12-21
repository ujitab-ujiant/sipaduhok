<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingPageSection extends Model
{
    use HasFactory;

    protected $fillable = ['landing_page_id', 'section_key', 'type', 'content', 'order', 'is_visible'];

    protected $casts = [
        'content' => 'array',
        'is_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        $clear = function (self $section): void {
            \Illuminate\Support\Facades\Cache::forget('landing_page:home_bundle');
            \Illuminate\Support\Facades\Cache::forget('landing_page:footer');
            $slug = $section->page?->slug;
            if ($slug) {
                \Illuminate\Support\Facades\Cache::forget("landing_page:{$slug}");
            }
        };

        static::saved($clear);
        static::deleted($clear);
    }

    public function page()
    {
        return $this->belongsTo(LandingPage::class, 'landing_page_id');
    }
}
