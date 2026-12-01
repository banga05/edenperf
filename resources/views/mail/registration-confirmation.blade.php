<x-mail::message>
# Merci {{ \Illuminate\Support\Str::before($registration->name, ' ') }} !

@if ($registration->status === 'attente')
Nous avons bien reçu votre demande d'inscription à la formation **{{ $registration->training->title }}**. La session choisie est actuellement **complète** : vous êtes inscrit(e) sur la **liste d'attente** et nous vous prévenons dès qu'une place se libère ou qu'une nouvelle date est programmée.
@else
Nous avons bien reçu votre demande d'inscription à la formation **{{ $registration->training->title }}**.
@endif

@if ($registration->session)
- **Dates :** {{ $registration->session->datesLabel() }}
@if ($registration->session->schedule)
- **Horaires :** {{ $registration->session->schedule }}
@endif
- **Format :** {{ $registration->session->formatLabel() }}@if ($registration->session->location) — {{ $registration->session->location }}@endif

- **Tarif :** {{ $registration->session->priceLabel() }}
@endif
- **Participants :** {{ $registration->participants }}

Notre équipe vous contacte très vite par téléphone ou WhatsApp pour **confirmer votre place** et les modalités de paiement. Votre inscription n'est définitive qu'après cette confirmation.

<x-mail::button :url="'https://wa.me/'.$site['whatsapp']">
Nous écrire sur WhatsApp
</x-mail::button>

À très bientôt,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['phone'] }} · {{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
