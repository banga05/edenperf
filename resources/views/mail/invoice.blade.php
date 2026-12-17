<x-mail::message>
# Bonjour {{ $first }},

@if ($kind === 'relance')
Sauf erreur de notre part, la facture **{{ $invoice->number }}** ({{ $invoice->title }}) n'est pas encore entièrement réglée{{ $invoice->due_on ? ' : elle était à payer avant le '.\App\Models\Invoice::dateLabel($invoice->due_on) : '' }}.
@elseif ($invoice->status === 'payee')
Merci pour votre règlement. Vous trouverez ci-joint votre facture **{{ $invoice->number }}** acquittée : {{ $invoice->title }}.
@else
Vous trouverez ci-joint notre facture **{{ $invoice->number }}** : {{ $invoice->title }}.
@endif

<x-mail::panel>
**Montant : {{ $invoice->totalLabel() }}**@if ($invoice->paid_amount > 0 && $invoice->status !== 'payee')<br>Déjà réglé : {{ \App\Models\QuoteRequest::money($invoice->paid_amount) }}<br>**Reste à payer : {{ \App\Models\QuoteRequest::money($invoice->balance()) }}**@endif
@if ($invoice->status !== 'payee' && $invoice->due_on)<br>À régler avant le {{ \App\Models\Invoice::dateLabel($invoice->due_on) }}@endif
</x-mail::panel>

@if ($invoice->status !== 'payee')
@if ($site['payment_wave'] || $site['payment_orange_money'])
Vous pouvez régler par @if ($site['payment_wave'])Wave au **{{ $site['payment_wave'] }}**@endif{{ $site['payment_wave'] && $site['payment_orange_money'] ? ' ou ' : '' }}@if ($site['payment_orange_money'])Orange Money au **{{ $site['payment_orange_money'] }}**@endif, en indiquant le numéro de facture.
@endif

@if ($kind === 'relance')
Si le paiement est déjà parti, merci de ne pas tenir compte de ce message.
@endif
@endif

Une question ? Répondez simplement à cet e-mail ou écrivez-nous sur WhatsApp au {{ $site['phone'] }}.

Bien cordialement,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
