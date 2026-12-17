<x-mail::message>
# Bonjour {{ $first }},

Merci encore pour votre confiance. Que pensez-vous de {{ $subject }} ?

Votre avis nous aide à progresser, et il aide d'autres entreprises à nous choisir. Cela prend **une minute** : une note sur 5 et quelques mots.

<x-mail::button :url="$url" color="success">
Donner mon avis
</x-mail::button>

Un point à améliorer ? Dites-le-nous aussi : nous lisons chaque avis avec attention.

Merci et à bientôt,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['phone'] }} · {{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
