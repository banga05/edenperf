@php
    $s = $r->session;
    $issued = ($r->certificate_issued_at ?? now())->timezone('Africa/Dakar');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Attestation {{ $r->certificate_number }}</title>
<style>
    @page { margin: 26px; }
    * { font-family: "DejaVu Sans", sans-serif; }
    body { margin: 0; color: #1e293b; text-align: center; }
    .frame { position: fixed; top: 0; left: 0; right: 0; bottom: 0; border: 3px solid #0b1b4d; }
    .frame2 { position: fixed; top: 9px; left: 9px; right: 9px; bottom: 9px; border: 1px solid #e0652a; }
    .band { position: fixed; top: 9px; left: 9px; right: 9px; height: 8px; background: #e0652a; }
    .content { padding: 46px 70px 0; }
    .eyebrow { font-size: 10px; letter-spacing: 4px; text-transform: uppercase; color: #e0652a; font-weight: bold; }
    h1 { font-size: 36px; letter-spacing: 3px; color: #0b1b4d; margin: 6px 0 0; }
    .lead { font-size: 13px; color: #64748b; margin-top: 26px; }
    .name { font-size: 34px; font-weight: bold; color: #0b1b4d; margin-top: 6px; }
    .line { width: 340px; height: 1px; background: #cbd5e1; margin: 8px auto 0; }
    .course { font-size: 20px; font-weight: bold; color: #e0652a; margin-top: 6px; }
    .meta { font-size: 12.5px; color: #334155; margin-top: 14px; line-height: 1.6; }
    .foot { position: fixed; left: 60px; right: 60px; bottom: 40px; }
    .foot table { width: 100%; border-collapse: collapse; }
    .foot td { vertical-align: bottom; font-size: 9.5px; color: #64748b; }
    .sign { border-top: 1px solid #94a3b8; padding-top: 6px; width: 210px; text-align: center; color: #334155; font-size: 10.5px; float: right; }
    .legal { position: fixed; left: 0; right: 0; bottom: 18px; font-size: 7.5px; color: #94a3b8; }
</style>
</head>
<body>
<div class="frame"></div>
<div class="frame2"></div>
<div class="band"></div>

<div class="foot">
    <table>
        <tr>
            <td style="text-align: left">
                Fait à {{ $site['city'] }}, le {{ $issued->translatedFormat('j F Y') }}<br>
                Attestation n° <strong style="color: #0b1b4d">{{ $r->certificate_number }}</strong><br>
                Vérification : {{ $verifyUrl }}
            </td>
            <td>
                <div class="sign">Pour {{ $site['company_name'] }}<br><strong>{{ \App\Support\Certificates::signatory() }}</strong></div>
            </td>
        </tr>
    </table>
</div>
<div class="legal">{{ $site['company_name'] }} SARL · {{ $site['address'] }}, {{ $site['city'] }} · RCCM {{ $site['rccm'] }} · NINEA {{ $site['ninea'] }}</div>

<div class="content">
    @if ($logo)<img src="{{ $logo }}" style="height: 80px" alt="{{ $site['company_name'] }}">@endif
    <div class="eyebrow" style="margin-top: 12px">Attestation</div>
    <h1>DE PARTICIPATION</h1>

    <div class="lead">{{ $site['company_name'] }} atteste que</div>
    <div class="name">{{ $r->name }}</div>
    <div class="line"></div>
    @if ($r->company)<div style="font-size: 11px; color: #64748b; margin-top: 6px">{{ $r->company }}</div>@endif

    <div class="lead">a suivi la formation</div>
    <div class="course">{{ $r->training->title }}</div>
    <div class="meta">
        @if ($s)Session {{ $s->datesLabel() }}@if ($s->location) · {{ $s->location }}@endif<br>@endif
        @if ($r->training->duration)Durée : {{ $r->training->duration }} · @endif{{ $s ? $s->formatLabel() : '' }}
    </div>
</div>
</body>
</html>