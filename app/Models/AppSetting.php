<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn (self $setting) => Cache::forget("app_setting:{$setting->key}"));
        static::deleted(fn (self $setting) => Cache::forget("app_setting:{$setting->key}"));
    }

    public static function getCached(string $key, mixed $default = null): mixed
    {
        return Cache::remember(
            "app_setting:{$key}",
            300,
            fn () => static::where('key', $key)->value('value') ?? $default
        );
    }
}
