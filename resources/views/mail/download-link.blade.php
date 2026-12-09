<x-mail::message>
# Merci {{ \Illuminate\Support\Str::before(trim($lead->name), ' ') }} !

Voici votre modèle gratuit : **{{ $download->title }}**.

<x-mail::button :url="$url" color="success">
Télécharger le modèle
</x-mail::button>

Ce lien personnel reste valable {{ $days }} jours.

Besoin d'un tableau de bord **adapté à vos propres fichiers** (ventes, stocks, trésorerie, clients…) ou d'une **formation** pour le prendre en main ? Répondez simplement à cet e-mail ou écrivez-nous sur WhatsApp : le devis est gratuit.

<x-mail::button :url="'https://wa.me/'.$site['whatsapp']">
Nous écrire sur WhatsApp
</x-mail::button>

À très bientôt,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['phone'] }} · {{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
