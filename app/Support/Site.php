<?php

namespace App\Support;

use App\Models\Setting;

class Site
{
    /** Lien WhatsApp avec message pré-rempli. */
    public static function whatsapp(?string $text = null): string
    {
        $text ??= 'Bonjour Eden Performances, je souhaite avoir des informations.';

        return 'https://wa.me/'.Setting::get('whatsapp').'?text='.rawurlencode($text);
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
            'image' => asset('images/og-eden-performances.jpg'),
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
