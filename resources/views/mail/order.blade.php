@php $first = \Illuminate\Support\Str::before(trim($order->name), ' '); @endphp
<x-mail::message>
@if ($kind === 'equipe')
# {{ $order->isPaid() ? 'Paiement reçu' : 'Nouvelle commande' }}

@if ($order->isTraining())
**{{ $order->name }}** a réglé {{ $order->is_deposit ? "l'acompte de son inscription" : 'son inscription' }} : **{{ $order->item_name }}** ({{ $order->amountLabel() }}).
@else
**{{ $order->name }}** {{ $order->isPaid() ? 'a payé' : 'a commandé' }} le modèle **{{ $order->item_name }}** ({{ $order->amountLabel() }}).
@endif

- Référence : {{ $order->reference }}
- Téléphone / WhatsApp : {{ $order->phone }}
- E-mail : {{ $order->email }}
@if ($order->company)
- Entreprise : {{ $order->company }}
@endif
@if ($order->isPaid())
- Payé par : {{ $order->methodLabel() ?? '—' }} — {{ $order->isTraining() ? "l'inscription est mise à jour automatiquement." : 'le lien de téléchargement lui a été envoyé.' }}
@else
- Statut : en attente de paiement. Dès réception de l'argent, confirmez le paiement au back-office : le fichier part automatiquement.
@endif

<x-mail::button :url="$adminUrl">
{{ $order->isTraining() ? "Voir l'inscription" : 'Voir la commande' }}
</x-mail::button>
@elseif ($kind === 'rappel')
# Bonjour {{ $first }},

@if ($order->isTraining())
Votre inscription à la formation **{{ $order->registration?->training?->title }}** est bien enregistrée, mais nous n'avons pas encore reçu {{ $order->is_deposit ? "l'acompte" : 'le règlement' }} de **{{ $order->amountLabel() }}** qui réserve votre place.
@else
Votre commande **{{ $order->reference }}** (modèle **{{ $order->item_name }}**, {{ $order->amountLabel() }}) attend toujours son paiement.
@endif

@if ($site['payment_wave'] || $site['payment_orange_money'])
Vous pouvez régler par {{ collect(['Wave au **'.$site['payment_wave'].'**' => $site['payment_wave'], 'Orange Money au **'.$site['payment_orange_money'].'**' => $site['payment_orange_money']])->filter()->keys()->implode(' ou par ') }}, en indiquant la référence **{{ $order->reference }}**.
@endif

<x-mail::button :url="$orderUrl" color="success">
{{ $online ? 'Payer maintenant' : 'Voir comment payer' }}
</x-mail::button>

@if ($order->expiresAt())
Sans paiement d'ici le **{{ $order->expiresAt()->timezone('Africa/Dakar')->translatedFormat('j F') }}**, {{ $order->isTraining() ? 'votre place ne sera plus garantie' : 'la commande sera annulée' }}.
@endif

Un souci pour payer, ou vous avez changé d'avis ? Répondez simplement à cet e-mail ou écrivez-nous sur WhatsApp.
@elseif ($kind === 'payee' && $order->isTraining())
# Merci {{ $first }} !

Nous avons bien reçu votre {{ $order->is_deposit ? 'acompte' : 'paiement' }} de **{{ $order->amountLabel() }}** pour la formation **{{ $order->registration?->training?->title }}**. **Votre place est confirmée.**

- Référence : **{{ $order->reference }}**
@if ($order->registration?->session)
- Dates : {{ $order->registration->session->datesLabel() }}{{ $order->registration->session->schedule ? ', '.$order->registration->session->schedule : '' }}
@if ($order->registration->session->location)
- Lieu : {{ $order->registration->session->location }}
@endif
@endif
- Payé par : {{ $order->methodLabel() ?? '—' }}, le {{ $order->paid_at?->timezone('Africa/Dakar')->translatedFormat('j F Y') }}
@if ($order->is_deposit && $order->total_amount)
- Reste à régler : **{{ \App\Models\QuoteRequest::money($order->total_amount - $order->amount) }}**, au plus tard le premier jour de la formation.
@endif

Cet e-mail vaut reçu. Gardez-le précieusement.

<x-mail::button :url="$orderUrl">
Voir ma commande
</x-mail::button>
@elseif ($kind === 'payee')
# Merci {{ $first }} !

Votre paiement de **{{ $order->amountLabel() }}** est bien reçu. Voici votre modèle : **{{ $order->item_name }}**.

@if ($fileUrl)
<x-mail::button :url="$fileUrl" color="success">
Télécharger le modèle
</x-mail::button>

Ce lien reste valable {{ \App\Models\Download::LINK_DAYS }} jours. Ensuite, retrouvez-le à tout moment sur [la page de votre commande]({{ $orderUrl }}).
@endif

Référence de commande : **{{ $order->reference }}**.

Une question sur l'utilisation du modèle, ou besoin de l'adapter à vos fichiers ? Répondez à cet e-mail ou écrivez-nous sur WhatsApp.
@else
# Merci {{ $first }} !

Nous avons bien reçu votre commande **{{ $order->reference }}** : modèle **{{ $order->item_name }}**, {{ $order->amountLabel() }}.

@if ($site['payment_wave'] || $site['payment_orange_money'])
Pour la régler, envoyez **{{ $order->amountLabel() }}** :
@if ($site['payment_wave'])
- par **Wave** au **{{ $site['payment_wave'] }}**
@endif
@if ($site['payment_orange_money'])
- par **Orange Money** au **{{ $site['payment_orange_money'] }}**
@endif

en indiquant la référence **{{ $order->reference }}**. Dès réception, vous recevez le fichier par e-mail.
@else
Nous vous contactons très vite sur WhatsApp pour le paiement. Dès réception, vous recevez le fichier par e-mail.
@endif

<x-mail::button :url="$orderUrl">
Suivre ma commande
</x-mail::button>
@endif

À très bientôt,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['phone'] }} · {{ $site['address'] }}, {{ $site['city'] }}
</x-mail::message>
