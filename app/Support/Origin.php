<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Origine d'un visiteur (Google, Facebook, WhatsApp, campagne…), notée dans sa session à
 * l'arrivée sur le site, puis enregistrée avec sa demande de devis ou son inscription.
 * Aucun cookie ni traceur supplémentaire : seulement la session du site et l'adresse d'arrivée.
 */
class Origin
{
    public const SESSION_KEY = 'eden_origin';

    public const LABELS = [
        'google' => 'Google',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'whatsapp' => 'WhatsApp',
        'linkedin' => 'LinkedIn',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'x' => 'X (Twitter)',
        'moteur' => 'Autre moteur de recherche',
        'email' => 'E-mail',
        'campagne' => 'Campagne',
        'site' => 'Autre site',
        'direct' => 'Accès direct',
    ];

    /** Explication affichée au survol des origines qui prêtent à confusion. */
    public const HINTS = [
        'direct' => "Adresse tapée, favori, QR code, ou lien ouvert depuis une application qui ne dit pas d'où il vient (souvent WhatsApp).",
        'site' => 'Lien cliqué sur un autre site internet.',
        'campagne' => 'Lien de campagne (paramètres utm_…).',
    ];

    private const HOSTS = [
        'google' => ['google.'],
        'facebook' => ['facebook.com', 'fb.com', 'fb.me', 'messenger.com'],
        'instagram' => ['instagram.com'],
        'whatsapp' => ['whatsapp.com', 'wa.me'],
        'linkedin' => ['linkedin.com', 'lnkd.in'],
        'tiktok' => ['tiktok.com'],
        'youtube' => ['youtube.com', 'youtu.be'],
        'x' => ['t.co', 'x.com', 'twitter.com'],
        'moteur' => ['bing.com', 'yahoo.', 'duckduckgo.com', 'qwant.com', 'ecosia.org', 'yandex.', 'brave.com'],
        'email' => ['mail.google.com', 'outlook.live.com', 'mail.yahoo.', 'webmail'],
    ];

    public static function label(?string $key): string
    {
        return self::LABELS[$key] ?? ($key ? ucfirst($key) : 'Non connue');
    }

    /**
     * À chaque page publique : note l'origine si c'est la 1re visite de la session, ou si le
     * visiteur revient par une nouvelle source identifiée (lien externe, campagne).
     */
    public static function remember(Request $request): void
    {
        $origin = self::detect($request);
        $known = $request->session()->get(self::SESSION_KEY);

        if ($origin === null || ($known && $origin['origin'] === 'direct')) {
            return;
        }
        $request->session()->put(self::SESSION_KEY, $origin);
    }

    /** Colonnes à enregistrer avec une demande ou une inscription. */
    public static function attributes(Request $request): array
    {
        $o = $request->session()->get(self::SESSION_KEY) ?? ['origin' => null, 'origin_detail' => null, 'landing_url' => null];

        return [
            'origin' => $o['origin'],
            'origin_detail' => $o['origin_detail'] ? Str::limit($o['origin_detail'], 185, '') : null,
            'landing_url' => $o['landing_url'] ? Str::limit($o['landing_url'], 490, '') : null,
        ];
    }

    /** Origine de la requête, ou null si le visiteur vient d'une autre page du site. */
    public static function detect(Request $request): ?array
    {
        $landing = '/'.ltrim($request->path(), '/');
        $utm = array_filter([
            'source' => Str::lower(trim((string) $request->query('utm_source'))),
            'medium' => trim((string) $request->query('utm_medium')),
            'campaign' => trim((string) $request->query('utm_campaign')),
        ]);
        $make = fn (string $origin, ?string $detail) => ['origin' => $origin, 'origin_detail' => $detail, 'landing_url' => $landing];

        if ($utm) {
            $source = $utm['source'] ?? '';
            $origin = self::matchSource($source) ?? 'campagne';
            $detail = 'Campagne'.(isset($utm['campaign']) ? ' « '.$utm['campaign'].' »' : '')
                .' ('.implode(' / ', array_filter([$utm['source'] ?? null, $utm['medium'] ?? null])).')';

            return $make($origin, $detail);
        }
        if ($request->query('gclid')) {
            return $make('google', 'Annonce Google');
        }

        $referer = (string) $request->headers->get('referer');
        $host = Str::lower((string) parse_url($referer, PHP_URL_HOST));
        if ($host !== '' && self::isOwnHost($host, $request)) {
            return null;
        }
        if ($request->query('fbclid')) {
            return $make(str_contains($host, 'instagram') ? 'instagram' : 'facebook', 'Lien partagé sur '.(str_contains($host, 'instagram') ? 'Instagram' : 'Facebook'));
        }
        if ($host === '') {
            return $make('direct', null);
        }

        $origin = self::matchHost($host) ?? 'site';
        $detail = match ($origin) {
            'google' => 'Recherche Google',
            'site', 'moteur', 'email' => preg_replace('/^www\./', '', $host),
            default => null,
        };

        return $make($origin, $detail);
    }

    private static function isOwnHost(string $host, Request $request): bool
    {
        $own = array_filter([$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);
        $strip = fn ($h) => preg_replace('/^www\./', '', Str::lower((string) $h));

        return in_array($strip($host), array_map($strip, $own), true);
    }

    private static function matchHost(string $host): ?string
    {
        // Les webmails avant Google (mail.google.com)
        foreach (['email', ...array_diff(array_keys(self::HOSTS), ['email'])] as $origin) {
            foreach (self::HOSTS[$origin] as $needle) {
                if (str_starts_with($host, $needle) || str_contains($host, '.'.$needle) || ($needle !== rtrim($needle, '.') && str_contains($host, $needle))) {
                    return $origin;
                }
            }
        }

        return null;
    }

    private static function matchSource(string $source): ?string
    {
        return match (true) {
            $source === '' => null,
            in_array($source, ['fb', 'facebook', 'meta'], true) => 'facebook',
            in_array($source, ['ig', 'instagram'], true) => 'instagram',
            in_array($source, ['wa', 'whatsapp'], true) => 'whatsapp',
            in_array($source, ['google', 'adwords', 'gads'], true) => 'google',
            in_array($source, ['linkedin', 'li'], true) => 'linkedin',
            in_array($source, ['tiktok', 'tt'], true) => 'tiktok',
            in_array($source, ['youtube', 'yt'], true) => 'youtube',
            in_array($source, ['email', 'mail', 'newsletter'], true) => 'email',
            default => null,
        };
    }
}
