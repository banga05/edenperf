@php
    // dompdf : police DejaVu (accents) ; espace fine insécable remplacée par une espace insécable classique
    $money = fn (int $v) => str_replace("\u{202F}", "\u{00A0}", \App\Models\QuoteRequest::money($v));
    $date = fn ($d) => $d?->translatedFormat('j F Y');
    $draft = $invoice->isDraft();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Facture {{ $invoice->label() }}</title>
<style>
    @page { margin: 34px 40px 70px; }
    * { font-family: "DejaVu Sans", sans-serif; }
    body { font-size: 10px; color: #1e293b; line-height: 1.45; }
    .brand { color: #0b1b4d; }
    .accent { color: #e0652a; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .title { font-size: 22px; font-weight: bold; color: #0b1b4d; letter-spacing: 1px; }
    .box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; }
    .label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: bold; }
    .lines th { background: #0b1b4d; color: #fff; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; padding: 7px 8px; text-align: left; }
    .lines td { padding: 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .lines tr:nth-child(even) td { background: #f8fafc; }
    .r, .lines th.r { text-align: right; white-space: nowrap; }
    .total td { padding: 6px 8px; font-size: 10.5px; }
    .total .big td { padding: 9px 8px; font-size: 12px; font-weight: bold; }
    .total .amount { background: #e0652a; color: #fff; }
    .terms { white-space: pre-line; }
    footer { position: fixed; bottom: -50px; left: 0; right: 0; text-align: center; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    .stamp { display: inline-block; border: 2px solid #16a34a; color: #16a34a; padding: 6px 12px; border-radius: 6px; font-weight: bold; font-size: 11px; }
    .stamp.grey { border-color: #94a3b8; color: #64748b; }
    .draft { position: fixed; top: 300px; left: 0; right: 0; text-align: center; font-size: 90px; font-weight: bold; color: #f1f5f9; letter-spacing: 8px; }
</style>
</head>
<body>
@if ($draft)<div class="draft">BROUILLON</div>@endif
<footer>
    {{ $site['company_name'] }} SARL · {{ $site['address'] }}, {{ $site['city'] }}, Sénégal · {{ $site['phone'] }} · {{ $site['email'] }}<br>
    RCCM : {{ $site['rccm'] }} · NINEA : {{ $site['ninea'] }}
</footer>

<table class="head">
    <tr>
        <td style="width: 55%">
            @if ($logo)<img src="{{ $logo }}" style="height: 66px" alt="{{ $site['company_name'] }}">@else<span class="title">{{ $site['company_name'] }}</span>@endif
            <p class="muted" style="margin-top: 8px">
                {{ $site['address'] }}, {{ $site['city'] }}<br>
                {{ $site['phone'] }} · {{ $site['email'] }}
            </p>
        </td>
        <td style="width: 45%; text-align: right">
            <div class="title">FACTURE</div>
            <div style="font-size: 12px; font-weight: bold" class="accent">{{ $draft ? 'Brouillon (numéro attribué à l\'envoi)' : $invoice->number }}</div>
            <p class="muted" style="margin-top: 6px">
                Date : {{ $date($invoice->issued_on ?? today('Africa/Dakar')) }}<br>
                @if ($invoice->due_on)À régler avant le : {{ $date($invoice->due_on) }}<br>@endif
                @if ($invoice->estimate)Selon devis {{ $invoice->estimate->number }}@endif
            </p>
        </td>
    </tr>
</table>

<table style="margin-top: 22px">
    <tr>
        <td style="width: 50%; padding-right: 8px; vertical-align: top">
            <div class="box">
                <div class="label">Objet</div>
                <div style="font-weight: bold; font-size: 11px; margin-top: 3px" class="brand">{{ $invoice->title }}</div>
            </div>
        </td>
        <td style="width: 50%; padding-left: 8px; vertical-align: top">
            <div class="box">
                <div class="label">Facturé à</div>
                <div style="font-weight: bold; font-size: 11px; margin-top: 3px">{{ $invoice->clientLabel() }}</div>
                <div class="muted">
                    @if ($invoice->client_company){{ $invoice->client_name }}<br>@endif
                    {{ $invoice->client_phone }}@if ($invoice->client_email) · {{ $invoice->client_email }}@endif
                </div>
            </div>
        </td>
    </tr>
</table>

@if ($invoice->intro)
    <p style="margin-top: 16px" class="terms">{{ $invoice->intro }}</p>
@endif

<table class="lines" style="margin-top: 16px">
    <thead>
        <tr><th style="width: 52%">Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire</th><th class="r">Montant</th></tr>
    </thead>
    <tbody>
        @foreach ($invoice->lines as $line)
            <tr>
                <td><strong>{{ $line['label'] }}</strong>@if ($line['detail'])<br><span class="muted terms">{{ $line['detail'] }}</span>@endif</td>
                <td class="r">{{ \App\Models\Estimate::qtyLabel($line['qty']) }}</td>
                <td class="r">{{ $money($line['price']) }}</td>
                <td class="r"><strong>{{ $money((int) round($line['qty'] * $line['price'])) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="total" style="margin-top: 6px">
    <tr class="big"><td style="width: 60%"></td><td class="r brand">{{ $invoice->paid_amount > 0 ? 'Total' : 'Total à payer' }}</td><td class="r amount" style="width: 26%">{{ $money($invoice->total) }}</td></tr>
    @if ($invoice->paid_amount > 0)
        <tr><td></td><td class="r muted">Déjà réglé</td><td class="r">− {{ $money($invoice->paid_amount) }}</td></tr>
        <tr><td></td><td class="r brand"><strong>Reste à payer</strong></td><td class="r"><strong>{{ $money($invoice->balance()) }}</strong></td></tr>
    @endif
</table>

@if ($invoice->payments->isNotEmpty())
    <div style="margin-top: 18px">
        <div class="label">Paiements reçus</div>
        <p style="margin-top: 4px">
            @foreach ($invoice->payments as $p)
                {{ $date($p->paid_on) }} · {{ $p->methodLabel() }} · {{ $money($p->amount) }}@if (! $loop->last)<br>@endif
            @endforeach
        </p>
    </div>
@endif

@if ($invoice->terms)
    <div style="margin-top: 18px">
        <div class="label">Conditions de paiement</div>
        <p class="terms" style="margin-top: 4px">{{ $invoice->terms }}</p>
    </div>
@endif

<table style="margin-top: 26px">
    <tr>
        <td style="width: 55%; vertical-align: top" class="muted">
            Merci d'indiquer le numéro de facture lors de votre paiement.
        </td>
        <td style="width: 45%; vertical-align: top; text-align: right">
            @if ($invoice->status === 'payee')
                <span class="stamp">PAYÉE{{ $invoice->paid_at ? ' le '.$date($invoice->payments->last()?->paid_on ?? $invoice->paid_at) : '' }}</span>
            @elseif ($invoice->status === 'annulee')
                <span class="stamp grey">ANNULÉE</span>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
