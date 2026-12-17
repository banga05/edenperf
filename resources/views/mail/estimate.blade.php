<x-mail::message>
@if ($kind === 'envoi')
# Bonjour {{ $first }},

Merci pour votre demande. Vous trouverez ci-joint notre devis **{{ $estimate->number }}** : {{ $estimate->title }}.

<x-mail::panel>
**Montant total : {{ $estimate->totalLabel() }}**@if ($estimate->valid_until)<br>Valable jusqu'au {{ $estimate->validUntilLabel() }}@endif
</x-mail::panel>

Vous pouvez le consulter et **l'accepter en ligne** en un clic :

<x-mail::button :url="$estimate->publicUrl()" color="success">
Voir et accepter le devis
</x-mail::button>

Une question, un ajustement ? Répondez simplement à cet e-mail ou écrivez-nous sur WhatsApp au {{ $site['phone'] }}.

Bien cordialement,<br>
L'équipe {{ $site['company_name'] }}<br>
{{ $site['address'] }}, {{ $site['city'] }}
@elseif ($kind === 'accepte')
# Devis accepté 🎉

**{{ $quote->name }}**{{ $quote->company ? ' ('.$quote->company.')' : '' }} a accepté le devis **{{ $estimate->number }}** en ligne, au nom de « {{ $estimate->accepted_name }} ».

- {{ $estimate->title }}
- Montant : **{{ $estimate->totalLabel() }}**
- Téléphone : {{ $quote->phone }}

La demande est passée en « Gagné ». Prochaine étape : contacter le client pour l'acompte et le démarrage.

<x-mail::button :url="route('admin.quotes.show', $quote)">
Ouvrir la demande
</x-mail::button>
@else
# Devis refusé

**{{ $quote->name }}** a refusé le devis **{{ $estimate->number }}** ({{ $estimate->totalLabel() }}).

@if ($estimate->refusal_reason)
<x-mail::panel>
« {{ $estimate->refusal_reason }} »
</x-mail::panel>
@endif

Un appel peut encore sauver l'affaire : proposez un ajustement ou un nouveau devis.

<x-mail::button :url="route('admin.quotes.show', $quote)">
Ouvrir la demande
</x-mail::button>
@endif
</x-mail::message>
