<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pôles d'activité : contenu dans config/eden.php, publication pilotée par
 * le paramètre "poles_published" (interrupteur du back-office).
 */
class Poles
{
    public static function all(): array
    {
        return config('eden.poles', []);
    }

    public static function find(string $key): ?array
    {
        $pole = self::all()[$key] ?? null;

        return $pole ? ['key' => $key] + $pole : null;
    }

    public static function isPublished(string $key): bool
    {
        return (bool) (Setting::get('poles_published', [])[$key] ?? false);
    }

    /** @return array<int, string> */
    public static function publishedKeys(): array
    {
        return array_values(array_filter(array_keys(self::all()), fn ($k) => self::isPublished($k)));
    }

    /** Pôles publiés, dans l'ordre de config/eden.php. */
    public static function published(): array
    {
        $out = [];
        foreach (self::publishedKeys() as $key) {
            $out[$key] = self::find($key);
        }

        return $out;
    }
}
