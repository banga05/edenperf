<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Paramètres du site. Valeurs par défaut dans config/eden.php (clé "settings"),
 * surchargées par la table settings (modifiable depuis le back-office).
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'json'];

    public const CACHE_KEY = 'eden.settings';

    public static function values(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                return static::query()->pluck('value', 'key')->all();
            } catch (Throwable) {
                return [];
            }
        });

        return array_replace(config('eden.settings', []), $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(static::values(), $key, $default);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
