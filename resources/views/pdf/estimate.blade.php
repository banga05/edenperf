@php
    // dompdf : police DejaVu (accents) ; espace fine insécable remplacée par une espace insécable classique
    $money = fn (int $v) => str_replace("\u{202F}", "\u{00A0}", \App\Models\QuoteRequest::money($v));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Devis {{ $estimate->number }}</title>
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
    .total td { padding: 9px 8px; font-size: 12px; font-weight: bold; }
    .total .amount { background: #e0652a; color: #fff; }
    .terms { white-space: pre-line; }
    footer { position: fixed; bottom: -50px; left: 0; right: 0; text-align: center; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    .stamp { border: 2px solid #16a34a; color: #16a34a; padding: 6px 10px; border-radius: 6px; font-weight: bold; font-size: 10px; }
</style>
</head>
<body>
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
            <div class="title">DEVIS</div>
            <div style="font-size: 12px; font-weight: bold" class="accent">{{ $estimate->number }}</div>
            <p class="muted" style="margin-top: 6px">
                Date : {{ ($estimate->sent_at ?? $estimate->created_at)->timezone('Africa/Dakar')->translatedFormat('j F Y') }}<br>
                @if ($estimate->valid_until)Valable jusqu'au : {{ $estimate->validUntilLabel() }}@endif
            </p>
        </td>
    </tr>
</table>

<table style="margin-top: 22px">
    <tr>
        <td style="width: 50%; padding-right: 8px; vertical-align: top">
            <div class="box">
                <div class="label">Objet</div>
                <div style="font-weight: bold; font-size: 11px; margin-top: 3px" class="brand">{{ $estimate->title }}</div>
            </div>
        </td>
        <td style="width: 50%; padding-left: 8px; vertical-align: top">
            <div class="box">
                <div class="label">Client</div>
                <div style="font-weight: bold; font-size: 11px; margin-top: 3px">{{ $quote->company ?: $quote->name }}</div>
                <div class="muted">
                    @if ($quote->company){{ $quote->name }}<br>@endif
                    {{ $quote->phone }}@if ($quote->email) · {{ $quote->email }}@endif
                </div>
            </div>
        </td>
    </tr>
</table>

@if ($estimate->intro)
    <p style="margin-top: 16px" class="terms">{{ $estimate->intro }}</p>
@endif

<table class="lines" style="margin-top: 16px">
    <thead>
        <tr><th style="width: 52%">Prestation</th><th class="r">Qté</th><th class="r">Prix unitaire</th><th class="r">Montant</th></tr>
    </thead>
    <tbody>
        @foreach ($estimate->lines as $line)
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
    <tr><td style="width: 60%"></td><td class="r brand">Total</td><td class="r amount" style="width: 26%">{{ $money($estimate->total) }}</td></tr>
</table>

@if ($estimate->terms)
    <div style="margin-top: 22px">
        <div class="label">Conditions</div>
        <p class="terms" style="margin-top: 4px">{{ $estimate->terms }}</p>
    </div>
@endif

<table style="margin-top: 26px">
    <tr>
        <td style="width: 55%; vertical-align: top" class="muted">
            Pour accepter ce devis : bouton « Accepter » sur le lien reçu,<br>ou retour de ce document signé avec la mention « Bon pour accord ».
        </td>
        <td style="width: 45%; vertical-align: top; text-align: right">
            @if ($estimate->status === 'accepte')
                <span class="stamp">ACCEPTÉ le {{ $estimate->accepted_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }}<br>par {{ $estimate->accepted_name }}</span>
            @else
                <div class="box" style="height: 54px; text-align: left"><span class="label">Bon pour accord — date et signature</span></div>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
