<?php

namespace App\Support;

use App\Models\Pole;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Accès aux pôles d'activité (table poles, gérée au back-office), mis en cache.
 * Chaque pôle est un tableau (voir Pole::toViewArray), indexé par sa clé interne.
 */
class Poles
{
    private const CACHE_KEY = 'eden.poles';

    private static ?array $memo = null;

    /** Tous les pôles (publiés ou non), dans l'ordre d'affichage. */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            $rows = Cache::rememberForever(self::CACHE_KEY, fn () => Pole::query()
                ->orderBy('position')->orderBy('id')->get()->map->getAttributes()->all());
        } catch (Throwable) {
            return [];
        }

        $poles = [];
        foreach ($rows as $attributes) {
            $pole = (new Pole)->newFromBuilder($attributes);
            $poles[$pole->key] = $pole->toViewArray();
        }

        return self::$memo = $poles;
    }

    public static function find(?string $key): ?array
    {
        return $key ? (self::all()[$key] ?? null) : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        foreach (self::all() as $pole) {
            if ($pole['slug'] === $slug) {
                return $pole;
            }
        }

        return null;
    }

    public static function isPublished(?string $key): bool
    {
        return (bool) (self::find($key)['is_published'] ?? false);
    }

    /** @return array<int, string> */
    public static function publishedKeys(): array
    {
        return array_keys(self::published());
    }

    public static function published(): array
    {
        return array_filter(self::all(), fn ($p) => $p['is_published']);
    }

    /** [clé => nom] pour les listes déroulantes du back-office. */
    public static function options(string $label = 'name'): array
    {
        return array_map(fn ($p) => $p[$label], self::all());
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }
}
