<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Support\Estimates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Devis PDF d'une demande : création, modification, aperçu, envoi. */
class EstimateController extends Controller
{
    public function create(QuoteRequest $quote): View
    {
        $estimate = new Estimate([
            'title' => $quote->poleLabel().($quote->company ? ' — '.$quote->company : ''),
            'lines' => [['label' => '', 'detail' => '', 'qty' => 1, 'price' => '']],
            'terms' => Setting::get('estimate_terms'),
            'valid_until' => Estimate::defaultValidUntil(),
        ]);
        $estimate->setRelation('quoteRequest', $quote);

        return view('admin.estimates.form', ['estimate' => $estimate, 'quote' => $quote]);
    }

    public function store(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $estimate = $quote->estimates()->create($this->validated($request) + ['user_id' => $request->user()->id]);
        $quote->log('note', 'Devis '.$estimate->number.' préparé ('.$estimate->totalLabel().').');

        return redirect()->route('admin.quotes.show', $quote)->withFragment('devis')
            ->with('success', 'Devis '.$estimate->number.' enregistré. Vérifiez l\'aperçu PDF puis envoyez-le.');
    }

    public function edit(Estimate $estimate): View
    {
        abort_if($estimate->status === 'accepte', 403, 'Un devis accepté ne se modifie plus : créez-en un nouveau.');

        return view('admin.estimates.form', ['estimate' => $estimate, 'quote' => $estimate->quoteRequest]);
    }

    public function update(Request $request, Estimate $estimate): RedirectResponse
    {
        abort_if($estimate->status === 'accepte', 403);
        $estimate->update($this->validated($request));

        return redirect()->route('admin.quotes.show', $estimate->quote_request_id)->withFragment('devis')
            ->with('success', 'Devis '.$estimate->number.' mis à jour'.($estimate->sent_at ? ' : pensez à le renvoyer au client.' : '.'));
    }

    public function destroy(Estimate $estimate): RedirectResponse
    {
        abort_if($estimate->status === 'accepte', 403);
        $estimate->quoteRequest->log('note', 'Devis '.$estimate->number.' supprimé.');
        $estimate->delete();

        return redirect()->route('admin.quotes.show', $estimate->quote_request_id)->withFragment('devis')->with('success', 'Devis supprimé.');
    }

    public function pdf(Request $request, Estimate $estimate): Response
    {
        $pdf = $estimate->load('quoteRequest')->pdf();

        return $request->boolean('telecharger') ? $pdf->download($estimate->fileName()) : $pdf->stream($estimate->fileName());
    }

    /** Envoi : par e-mail (PDF joint), ou noté comme envoyé par WhatsApp / à la main. */
    public function send(Request $request, Estimate $estimate): RedirectResponse
    {
        $channel = $request->validate(['channel' => ['required', 'in:email,whatsapp,manuel']])['channel'];
        abort_if($estimate->status === 'accepte' || $estimate->status === 'refuse', 422);
        $quote = $estimate->quoteRequest;

        if ($channel === 'email') {
            return Estimates::email($estimate)
                ? back()->with('success', 'Devis '.$estimate->number.' envoyé à '.$quote->email.' (PDF joint).')
                : back()->with('error', $quote->email ? "L'e-mail n'a pas pu partir : envoyez le devis par WhatsApp." : 'Pas d\'e-mail : envoyez le devis par WhatsApp.');
        }

        Estimates::markSent($estimate, $channel === 'whatsapp' ? 'envoyé par WhatsApp' : 'remis au client');
        if ($channel === 'whatsapp') {
            $first = Str::before(trim($quote->name), ' ');
            $text = "Bonjour {$first},\n\nVoici notre devis {$estimate->number} ({$estimate->title}) : {$estimate->totalLabel()}.\n"
                ."Vous pouvez le consulter, le télécharger en PDF et l'accepter en ligne ici :\n{$estimate->publicUrl()}\n\nN'hésitez pas si vous avez des questions.";

            return redirect()->away($quote->whatsappUrl().'?text='.rawurlencode($text));
        }

        return back()->with('success', 'Devis '.$estimate->number.' noté comme envoyé.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
            'lines' => ['required', 'array', 'min:1', 'max:40'],
            'lines.*.label' => ['nullable', 'string', 'max:190'],
            'lines.*.detail' => ['nullable', 'string', 'max:1000'],
            'lines.*.qty' => ['nullable', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'lines.*.price' => ['nullable', 'regex:/^[\d\s\x{202F}\x{00A0}.]*$/u'],
        ], [
            'lines.*.qty.regex' => 'Quantité invalide (ex. 1, 2 ou 1,5).',
            'lines.*.price.regex' => 'Prix invalide : chiffres uniquement (ex. 150000).',
            'valid_until.after_or_equal' => 'La date de validité ne peut pas être passée.',
        ], ['title' => 'objet', 'valid_until' => 'date de validité']);

        if (! Estimate::cleanLines($data['lines'])) {
            throw ValidationException::withMessages(['lines' => 'Ajoutez au moins une prestation (libellé et quantité).']);
        }

        return $data;
    }
}
