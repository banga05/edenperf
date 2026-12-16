@php $first = \Illuminate\Support\Str::before(trim($order->name), ' '); @endphp
<x-mail::message>
@if ($kind === 'equipe')
# {{ $order->isPaid() ? 'Paiement reçu' : 'Nouvelle commande' }}

**{{ $order->name }}** {{ $order->isPaid() ? 'a payé' : 'a commandé' }} le modèle **{{ $order->item_name }}** ({{ $order->amountLabel() }}).

- Référence : {{ $order->reference }}
- Téléphone / WhatsApp : {{ $order->phone }}
- E-mail : {{ $order->email }}
@if ($order->company)
- Entreprise : {{ $order->company }}
@endif
@if ($order->isPaid())
- Payé par : {{ $order->methodLabel() ?? '—' }} — le lien de téléchargement lui a été envoyé.
@else
- Statut : en attente de paiement. Dès réception de l'argent, confirmez le paiement au back-office : le fichier part automatiquement.
@endif

<x-mail::button :url="$adminUrl">
Voir la commande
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
