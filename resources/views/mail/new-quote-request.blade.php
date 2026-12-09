<x-mail::message>
@if ($quote->download_id)
# Nouveau prospect : modèle gratuit
@else
# Nouvelle demande : {{ $quote->poleLabel() }}
@endif

**{{ $quote->name }}**@if ($quote->company) — {{ $quote->company }}@endif

- Téléphone / WhatsApp : {{ $quote->phone }}
@if ($quote->email)
- E-mail : {{ $quote->email }}
@endif
@foreach ($quote->readableDetails() as $label => $value)
- {{ $label }} : {{ $value }}
@endforeach

@if ($quote->message)
**Message :**

{{ $quote->message }}
@endif

<x-mail::button :url="$quote->whatsappUrl()" color="success">
Répondre sur WhatsApp
</x-mail::button>

Reçue le {{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }} (demande n° {{ $quote->id }}).
</x-mail::message>
