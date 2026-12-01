<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** Champs texte simples modifiables (clé => [libellé, règles]). */
    public const FIELDS = [
        'phone' => ['Téléphone affiché', ['required', 'string', 'max:40']],
        'whatsapp' => ['Numéro WhatsApp (chiffres, avec 221)', ['required', 'regex:/^[0-9]{8,15}$/']],
        'email' => ['E-mail de contact affiché', ['required', 'email', 'max:190']],
        'notification_email' => ['E-mail qui reçoit les alertes de demandes', ['required', 'email', 'max:190']],
        'address' => ['Adresse', ['required', 'string', 'max:190']],
        'city' => ['Ville', ['required', 'string', 'max:100']],
        'opening_hours' => ["Horaires d'ouverture", ['required', 'string', 'max:120']],
        'facebook' => ['Lien Facebook', ['nullable', 'url', 'max:255']],
        'instagram' => ['Lien Instagram', ['nullable', 'url', 'max:255']],
    ];

    public function edit(): View
    {
        return view('admin.settings', [
            'values' => Setting::values(),
            'fields' => self::FIELDS,
            'poles' => config('eden.poles'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        $attributes = [];
        foreach (self::FIELDS as $key => [$label, $fieldRules]) {
            $rules[$key] = $fieldRules;
            $attributes[$key] = mb_strtolower($label);
        }
        $rules['stats'] = ['required', 'array', 'size:4'];
        $rules['stats.*.value'] = ['required', 'string', 'max:10'];
        $rules['stats.*.suffix'] = ['nullable', 'string', 'max:10'];
        $rules['stats.*.label'] = ['required', 'string', 'max:60'];

        $data = $request->validate($rules, [
            'whatsapp.regex' => 'Le numéro WhatsApp doit contenir uniquement des chiffres, indicatif compris (ex. 221783839162).',
            'stats.*.value.required' => 'Chaque chiffre clé doit avoir une valeur.',
            'stats.*.label.required' => 'Chaque chiffre clé doit avoir un libellé.',
        ], $attributes);

        foreach (array_keys(self::FIELDS) as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        Setting::put('stats', collect($data['stats'])->map(fn ($s) => [
            'value' => trim($s['value']),
            'suffix' => (string) ($s['suffix'] ?? ''),
            'label' => trim($s['label']),
        ])->values()->all());

        $published = [];
        foreach (array_keys(config('eden.poles')) as $key) {
            $published[$key] = $request->boolean("poles_published.$key");
        }
        Setting::put('poles_published', $published);

        return back()->with('success', 'Paramètres enregistrés. Le site est à jour.');
    }
}
