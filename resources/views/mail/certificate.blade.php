<x-mail::message>
# Félicitations {{ $first }} !

Vous avez suivi la formation **{{ $r->training->title }}** {{ $r->session?->datesLabel() }}. Vous trouverez ci-joint votre **attestation de participation** (PDF), à conserver ou à joindre à votre CV.

<x-mail::panel>
Attestation n° **{{ $r->certificate_number }}**<br>
Authenticité vérifiable en ligne : {{ $verifyUrl }}
</x-mail::panel>

Pour aller plus loin, découvrez nos autres formations :

<x-mail::button :url="route('trainings.index')" color="success">
Voir le catalogue
</x-mail::button>

Merci pour votre confiance et à bientôt,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['phone'] }} · {{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
