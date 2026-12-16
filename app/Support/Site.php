<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Site
{
    /** Lien WhatsApp avec message pré-rempli. */
    public static function whatsapp(?string $text = null): string
    {
        $text ??= 'Bonjour Eden Performances, je souhaite avoir des informations.';

        return 'https://wa.me/'.Setting::get('whatsapp').'?text='.rawurlencode($text);
    }

    /**
     * Titre (échappé) dont un mot est mis en valeur par une couleur.
     * Exemple : highlight('Des outils qui font grandir…', 'grandir', 'text-gradient').
     */
    /**
     * Suffixe d'un chiffre clé : espace insécable avant un mot ou « % » (« 5 ans », « 98 % »),
     * collé pour « + » (« 30+ »). Les espaces saisis sont retirés à l'enregistrement.
     */
    public static function statSuffix(?string $suffix): string
    {
        $suffix = trim((string) $suffix);

        return preg_match('/^[\p{L}%]/u', $suffix) ? "\u{00A0}".$suffix : $suffix;
    }

    public static function highlight(?string $text, ?string $word, string $class = 'text-gradient'): HtmlString
    {
        $html = e((string) $text);
        $word = trim((string) $word);
        if ($word !== '' && str_contains($html, e($word))) {
            $html = preg_replace('/'.preg_quote(e($word), '/').'/u', '<span class="'.$class.'">'.e($word).'</span>', $html, 1);
        }

        return new HtmlString($html);
    }

    /**
     * Typographie française d'un texte brut : espace insécable avant « : » et « », fine avant « ; ! ? »
     * et dans les guillemets, pour qu'un signe ne parte jamais seul à la ligne.
     */
    public static function fr(?string $text): string
    {
        $text = preg_replace('/[ \x{00A0}\x{202F}]+([:»])/u', "\u{00A0}$1", (string) $text);
        $text = preg_replace('/[ \x{00A0}\x{202F}]+([;!?])/u', "\u{202F}$1", $text);

        return preg_replace('/«[ \x{00A0}\x{202F}]+/u', "«\u{00A0}", $text);
    }

    /** Même chose sur du HTML (Markdown rendu) : seulement le texte, jamais les balises ni le code. */
    public static function frHtml(?string $html): string
    {
        $parts = preg_split('/(<pre\b.*?<\/pre>|<code\b.*?<\/code>|<[^>]+>)/su', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        return implode('', array_map(fn ($part) => str_starts_with($part, '<') ? $part : self::fr($part), $parts));
    }

    /**
     * Titre de page découpé au premier « : » (« Restaurant Chez Sarah : un système… »)
     * → [titre, sous-titre avec majuscule] ; sous-titre null si pas de découpe utile.
     */
    public static function splitTitle(?string $title): array
    {
        $title = trim((string) $title);
        if (preg_match('/^(.{12,}?)\s+:\s+(.{3,})$/u', $title, $m)) {
            return [self::fr($m[1]), self::fr(Str::ucfirst($m[2]))];
        }

        return [self::fr($title), null];
    }

    /** Markdown d'une page (mentions légales…) avec remplacement des {variables} de l'entreprise. */
    public static function markdown(?string $markdown): HtmlString
    {
        $s = Setting::values();
        $text = strtr((string) $markdown, [
            '{raison_sociale}' => $s['legal_name'],
            '{adresse}' => $s['address'],
            '{ville}' => $s['city'],
            '{pays}' => $s['country'],
            '{rccm}' => $s['rccm'],
            '{ninea}' => $s['ninea'],
            '{telephone}' => $s['phone'],
            '{email}' => $s['email'],
        ]);

        return new HtmlString(self::frHtml(Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false])));
    }

    public static function tel(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) Setting::get('phone'));
    }

    /** Données structurées de l'entreprise (JSON-LD), présentes sur toutes les pages. */
    public static function organizationSchema(): array
    {
        $s = Setting::values();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            '@id' => url('/').'#organisation',
            'name' => $s['company_name'],
            'legalName' => $s['legal_name'],
            'slogan' => $s['slogan'],
            'url' => url('/'),
            'logo' => asset('images/logo/eden-performances-800.png'),
            'image' => Media::url($s['seo']['og_image'] ?? null),
            'telephone' => $s['phone'],
            'email' => $s['email'],
            'foundingDate' => (string) $s['founded_year'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $s['address'],
                'addressLocality' => $s['city'],
                'addressCountry' => 'SN',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $s['geo']['lat'], 'longitude' => $s['geo']['lng']],
            'areaServed' => ['@type' => 'Country', 'name' => 'Sénégal'],
            'sameAs' => array_values(array_filter([$s['facebook'], $s['instagram']])),
            'knowsAbout' => array_values(array_map(fn ($p) => $p['name'], Poles::published())),
        ];
    }
}
