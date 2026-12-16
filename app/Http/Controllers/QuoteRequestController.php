<?php

namespace App\Http\Controllers;

use App\Mail\NewQuoteRequest;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Support\Notifier;
use App\Support\Origin;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class QuoteRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Anti-spam : champ piège invisible + délai minimum de remplissage
        if (filled($request->input('website')) || $this->tooFast($request)) {
            return redirect()->route('thanks');
        }

        $poles = array_merge(Poles::publishedKeys(), ['general']);
        $pole = $request->input('pole');
        $isContactForm = $request->input('form') === 'contact'; // formulaire court de la page Contact

        $rules = [
            'pole' => ['required', Rule::in($poles)],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:150'],
            'message' => [$isContactForm || $pole === 'general' ? 'required' : 'nullable', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ];

        $attributes = [
            'name' => 'nom', 'phone' => 'téléphone / WhatsApp', 'email' => 'e-mail',
            'company' => 'entreprise', 'message' => 'message', 'consent' => 'consentement',
        ];

        $fields = ! $isContactForm && in_array($pole, Poles::publishedKeys(), true) ? (Poles::find($pole)['form'] ?? []) : [];
        foreach ($fields as $field) {
            $key = 'details.'.$field['name'];
            $attributes[$key] = Str::lower($field['label']);
            $base = ($field['required'] ?? false) ? ['required'] : ['nullable'];

            $rules[$key] = match ($field['type']) {
                'select' => [...$base, Rule::in(array_keys($field['options']))],
                'checkboxes' => [...$base, 'array'],
                'number' => [...$base, 'integer', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 100000)],
                default => [...$base, 'string', 'max:150'],
            };
            if ($field['type'] === 'checkboxes') {
                $rules[$key.'.*'] = [Rule::in(array_keys($field['options']))];
            }
        }

        $data = $request->validate($rules, [
            'phone.regex' => 'Le numéro de téléphone ne semble pas valide.',
            'details.*.required' => 'Merci de faire un choix.',
            'consent.accepted' => 'Merci d\'accepter d\'être recontacté pour traiter votre demande.',
        ], $attributes);

        $quote = QuoteRequest::create([
            'pole' => $data['pole'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'company' => $data['company'] ?? null,
            'details' => array_filter($data['details'] ?? [], fn ($v) => filled($v)),
            'message' => $data['message'] ?? null,
            'status' => 'nouveau',
            'source_url' => Str::limit((string) $request->headers->get('referer'), 490, ''),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            ...Origin::attributes($request),
        ]);

        Notifier::send('quote.new', 'Nouvelle demande de '.$quote->name, $quote->poleLabel().' · '.$quote->phone, route('admin.quotes.show', $quote));

        try {
            Mail::to(Setting::get('notification_email'))->send(new NewQuoteRequest($quote));
        } catch (Throwable $e) {
            // La demande est enregistrée : on ne bloque pas le visiteur si l'e-mail échoue.
            Log::error('Alerte e-mail demande de devis impossible', ['id' => $quote->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('thanks')->with('quote_name', Str::before($quote->name, ' '));
    }

    private function tooFast(Request $request): bool
    {
        $started = (int) $request->input('_ts');

        return $started > 0 && (time() - $started) < 3;
    }
}
