<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Support\Invoices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Factures des projets : liste, création (depuis un devis ou libre), envoi, paiements, annulation. */
class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('statut'), Invoice::FILTERS) ? $request->query('statut') : null;
        $search = trim((string) $request->query('q'));

        $invoices = Invoice::query()->with('quoteRequest')
            ->when($filter === 'a_payer', fn ($q) => $q->where('status', 'emise'))
            ->when($filter === 'en_retard', fn ($q) => $q->overdue())
            ->when($filter && ! in_array($filter, ['a_payer', 'en_retard'], true), fn ($q) => $q->where('status', $filter))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%")
                ->orWhere('client_name', 'like', "%{$search}%")->orWhere('client_company', 'like', "%{$search}%")
                ->orWhere('client_phone', 'like', "%{$search}%")))
            ->latest('id')->paginate(30)->withQueryString();

        $counts = Invoice::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'filters' => ['status' => $filter, 'search' => $search],
            'counts' => [
                'brouillon' => (int) ($counts['brouillon'] ?? 0),
                'a_payer' => (int) ($counts['emise'] ?? 0),
                'en_retard' => Invoice::overdue()->count(),
                'payee' => (int) ($counts['payee'] ?? 0),
                'annulee' => (int) ($counts['annulee'] ?? 0),
            ],
            'kpis' => [
                'due' => (int) Invoice::unpaid()->sum('total') - (int) Invoice::unpaid()->sum('paid_amount'),
                'overdue' => (int) Invoice::overdue()->sum('total') - (int) Invoice::overdue()->sum('paid_amount'),
                'month' => (int) InvoicePayment::where('paid_on', '>=', today('Africa/Dakar')->startOfMonth()->toDateString())->sum('amount'),
                'billed' => (int) Invoice::whereIn('status', ['emise', 'payee'])->where('issued_on', '>=', today('Africa/Dakar')->startOfYear()->toDateString())->sum('total'),
            ],
        ]);
    }

    /** Nouvelle facture : libre, ou depuis un devis (?devis=ID&part=tout|acompte|solde). */
    public function create(Request $request, QuoteRequest $quote): View
    {
        $estimate = $request->integer('devis') ? $quote->estimates()->whereKey($request->integer('devis'))->first() : null;
        $invoice = (new Invoice([
            'title' => $estimate?->title ?? $quote->poleLabel().($quote->company ? ' — '.$quote->company : ''),
            'lines' => [['label' => '', 'detail' => '', 'qty' => 1, 'price' => '']],
            'terms' => Setting::get('invoice_terms'),
        ]))->fillClientFrom($quote);
        $invoice->setRelation('quoteRequest', $quote);

        if ($estimate) {
            $invoice->estimate_id = $estimate->id;
            $percent = min(99, max(1, $request->integer('pourcentage') ?: 50));
            $invoice->lines = match ($request->query('part')) {
                'acompte' => [['label' => "Acompte de {$percent} % — devis {$estimate->number}", 'detail' => $estimate->title.' (total '.$estimate->totalLabel().')', 'qty' => 1, 'price' => (int) (round($estimate->total * $percent / 100 / 100) * 100)]],
                'solde' => [['label' => "Solde — devis {$estimate->number}", 'detail' => $estimate->title.' (total '.$estimate->totalLabel().', déjà facturé '.QuoteRequest::money($estimate->invoicedAmount()).')', 'qty' => 1, 'price' => max(0, $estimate->total - $estimate->invoicedAmount())]],
                default => $estimate->lines,
            };
        }

        return view('admin.invoices.form', ['invoice' => $invoice, 'quote' => $quote]);
    }

    public function store(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $this->validated($request);
        $estimateId = $request->integer('estimate_id') ?: null;
        $invoice = (new Invoice($data + [
            'user_id' => $request->user()->id,
            'estimate_id' => $estimateId && $quote->estimates()->whereKey($estimateId)->exists() ? $estimateId : null,
        ]))->fillClientFrom($quote);
        $quote->invoices()->save($invoice);
        $quote->log('note', 'Facture préparée ('.$invoice->totalLabel().') : '.$invoice->title.'.');

        return redirect()->route('admin.quotes.show', $quote)->withFragment('factures')
            ->with('success', 'Facture enregistrée en brouillon. Vérifiez l\'aperçu PDF : le numéro est attribué à l\'envoi.');
    }

    public function edit(Invoice $invoice): View
    {
        abort_unless($invoice->isDraft(), 403, 'Une facture émise ne se modifie plus : annulez-la et créez-en une nouvelle.');

        return view('admin.invoices.form', ['invoice' => $invoice, 'quote' => $invoice->quoteRequest]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isDraft(), 403);
        $invoice->fill($this->validated($request));
        if ($invoice->quoteRequest) {
            $invoice->fillClientFrom($invoice->quoteRequest);
        }
        $invoice->save();

        return $this->backTo($invoice)->with('success', 'Facture mise à jour.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isDraft(), 403, 'Une facture émise ne se supprime pas : annulez-la.');
        $invoice->quoteRequest?->log('note', 'Brouillon de facture supprimé ('.$invoice->totalLabel().').');
        $invoice->delete();

        return $this->backTo($invoice)->with('success', 'Brouillon supprimé.');
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        $pdf = $invoice->load('payments', 'estimate')->pdf();

        return $request->boolean('telecharger') ? $pdf->download($invoice->fileName()) : $pdf->stream($invoice->fileName());
    }

    /** Envoi (émet le brouillon) : e-mail PDF joint, WhatsApp (lien PDF), remise en main propre, ou rappel de paiement. */
    public function send(Request $request, Invoice $invoice): RedirectResponse
    {
        $channel = $request->validate(['channel' => ['required', 'in:email,whatsapp,manuel,relance']])['channel'];
        abort_if($invoice->status === 'annulee' || $invoice->total <= 0, 422);
        abort_if($channel === 'relance' && $invoice->status !== 'emise', 422);

        if (in_array($channel, ['email', 'relance'], true)) {
            $ok = Invoices::email($invoice, $channel === 'relance' ? 'relance' : 'envoi');

            return $ok
                ? back()->with('success', ($channel === 'relance' ? 'Rappel de paiement' : 'Facture '.$invoice->number).' envoyé(e) à '.$invoice->client_email.' (PDF joint).')
                : back()->with('error', $invoice->client_email ? "L'e-mail n'a pas pu partir : envoyez la facture par WhatsApp." : 'Pas d\'e-mail : envoyez la facture par WhatsApp.');
        }

        Invoices::markSent($invoice, $channel === 'whatsapp' ? 'envoyée par WhatsApp' : 'remise au client');
        if ($channel === 'whatsapp' && $invoice->whatsappUrl()) {
            $first = Str::before(trim($invoice->client_name), ' ');
            $balance = $invoice->status === 'payee' ? 'réglée, merci !' : 'reste à payer : '.QuoteRequest::money($invoice->balance()).($invoice->due_on ? ', avant le '.Invoice::dateLabel($invoice->due_on) : '').'.';
            $text = "Bonjour {$first},\n\nVoici notre facture {$invoice->number} ({$invoice->title}) : {$invoice->totalLabel()}, {$balance}\n"
                ."Vous pouvez la télécharger en PDF ici :\n{$invoice->pdfUrl()}\n\nMerci de rappeler le numéro de facture lors du paiement.";

            return redirect()->away($invoice->whatsappUrl().'?text='.rawurlencode($text));
        }

        return back()->with('success', 'Facture '.$invoice->number.' émise et notée comme remise.');
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === 'emise', 422);
        $data = $request->validate([
            'amount' => ['required', 'regex:/^[\d\s\x{202F}\x{00A0}.]+$/u'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(Invoice::METHODS))],
            'note' => ['nullable', 'string', 'max:300'],
        ], ['amount.regex' => 'Montant invalide : chiffres uniquement.', 'paid_on.before_or_equal' => 'La date ne peut pas être dans le futur.'], ['amount' => 'montant', 'paid_on' => 'date']);
        $data['amount'] = (int) preg_replace('/\D/', '', $data['amount']);
        if ($data['amount'] < 1 || $data['amount'] > $invoice->balance()) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être compris entre 1 et '.QuoteRequest::money($invoice->balance()).' (reste à payer).']);
        }

        Invoices::addPayment($invoice, $data, $request->user());

        return back()->with('success', $invoice->status === 'payee'
            ? 'Paiement enregistré : la facture '.$invoice->number.' est soldée.'.($invoice->client_email ? ' Vous pouvez envoyer la facture acquittée.' : '')
            : 'Paiement enregistré. Reste à payer : '.QuoteRequest::money($invoice->balance()).'.');
    }

    public function unpay(InvoicePayment $payment): RedirectResponse
    {
        abort_if($payment->invoice->status === 'annulee', 422);
        Invoices::removePayment($payment);

        return back()->with('success', 'Paiement retiré.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === 'emise' && $invoice->paid_amount === 0, 422);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;
        Invoices::cancel($invoice, $reason ? trim($reason) : null);

        return back()->with('success', 'Facture '.$invoice->number.' annulée. Son numéro reste dans la liste (numérotation continue).');
    }

    private function backTo(Invoice $invoice): RedirectResponse
    {
        return $invoice->quote_request_id
            ? redirect()->route('admin.quotes.show', $invoice->quote_request_id)->withFragment('factures')
            : redirect()->route('admin.invoices.index');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'due_on' => ['nullable', 'date', 'after_or_equal:today'],
            'lines' => ['required', 'array', 'min:1', 'max:40'],
            'lines.*.label' => ['nullable', 'string', 'max:190'],
            'lines.*.detail' => ['nullable', 'string', 'max:1000'],
            'lines.*.qty' => ['nullable', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'lines.*.price' => ['nullable', 'regex:/^[\d\s\x{202F}\x{00A0}.]*$/u'],
        ], [
            'lines.*.qty.regex' => 'Quantité invalide (ex. 1, 2 ou 1,5).',
            'lines.*.price.regex' => 'Prix invalide : chiffres uniquement (ex. 150000).',
            'due_on.after_or_equal' => 'L\'échéance ne peut pas être passée.',
        ], ['title' => 'objet', 'due_on' => 'échéance']);

        if (! Estimate::cleanLines($data['lines'])) {
            throw ValidationException::withMessages(['lines' => 'Ajoutez au moins une ligne (libellé et quantité).']);
        }

        return $data;
    }
}
