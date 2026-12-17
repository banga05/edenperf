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
        'whatsapp' => ['Numéro WhatsApp', ['required', 'regex:/^[0-9]{8,15}$/']],
        'email' => ['E-mail de contact affiché', ['required', 'email', 'max:190']],
        'notification_email' => ['E-mail qui reçoit les alertes de demandes', ['required', 'email', 'max:190']],
        'address' => ['Adresse', ['required', 'string', 'max:190']],
        'city' => ['Ville', ['required', 'string', 'max:100']],
        'opening_hours' => ["Horaires d'ouverture", ['required', 'string', 'max:120']],
        'facebook' => ['Lien Facebook', ['nullable', 'url', 'max:255']],
        'instagram' => ['Lien Instagram', ['nullable', 'url', 'max:255']],
        'payment_wave' => ['Numéro Wave (paiements)', ['nullable', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/']],
        'training_deposit_percent' => ['Acompte pour réserver une formation (%)', ['nullable', 'integer', 'min:10', 'max:100']],
        'unpaid_reminder_hours' => ['Rappel de paiement automatique (heures)', ['nullable', 'integer', 'min:1', 'max:720']],
        'unpaid_cancel_days' => ['Annulation des impayés (jours)', ['nullable', 'integer', 'min:1', 'max:90']],
        'estimate_valid_days' => ['Validité des devis (jours)', ['nullable', 'integer', 'min:1', 'max:365']],
        'estimate_terms' => ['Conditions imprimées sur les devis', ['nullable', 'string', 'max:3000']],
        'invoice_due_days' => ['Délai de paiement des factures (jours)', ['nullable', 'integer', 'min:1', 'max:365']],
        'invoice_terms' => ['Conditions de paiement imprimées sur les factures', ['nullable', 'string', 'max:3000']],
        'certificate_signatory' => ['Signataire des attestations', ['nullable', 'string', 'max:80']],
        'rccm' => ['RCCM', ['nullable', 'string', 'max:40']],
        'ninea' => ['NINEA', ['nullable', 'string', 'max:40']],
        'payment_orange_money' => ['Numéro Orange Money (paiements)', ['nullable', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/']],
    ];

    public function edit(): View
    {
        return view('admin.settings', [
            'values' => Setting::values(),
            'fields' => self::FIELDS,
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
        $rules['message_templates'] = ['nullable', 'array', 'max:30'];
        $rules['message_templates.*.label'] = ['required', 'string', 'max:60'];
        $rules['message_templates.*.for'] = ['required', 'in:devis,inscription,tous'];
        $rules['message_templates.*.text'] = ['required', 'string', 'max:2000'];

        $data = $request->validate($rules, [
            'whatsapp.regex' => 'Le numéro WhatsApp doit contenir uniquement des chiffres, indicatif compris (ex. 221783839162).',
            'stats.*.value.required' => 'Chaque chiffre clé doit avoir une valeur.',
            'stats.*.label.required' => 'Chaque chiffre clé doit avoir un libellé.',
            'message_templates.*.label.required' => 'Chaque message tout prêt doit avoir un nom.',
            'message_templates.*.text.required' => 'Chaque message tout prêt doit avoir un texte.',
        ], $attributes);

        foreach (array_keys(self::FIELDS) as $key) {
            $value = $data[$key] ?? null;
            Setting::put($key, is_string($value) ? str_replace("\r\n", "\n", trim($value)) : $value);
        }

        Setting::put('stats', collect($data['stats'])->map(fn ($s) => [
            'value' => trim($s['value']),
            'suffix' => (string) ($s['suffix'] ?? ''),
            'label' => trim($s['label']),
        ])->values()->all());

        Setting::put('message_templates', collect($data['message_templates'] ?? [])->map(fn ($t) => [
            'for' => $t['for'],
            'label' => trim($t['label']),
            'text' => str_replace("\r\n", "\n", trim($t['text'])),
        ])->values()->all());

        return back()->with('success', 'Paramètres enregistrés. Le site est à jour.');
    }
}
