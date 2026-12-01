<x-mail::message>
# {{ $items->count() > 1 ? $items->count().' relances à faire' : 'Relance à faire' }}

@foreach ($items as $item)
**{{ $item['name'] }}** — {{ $item['type'] }} · {{ $item['subject'] }}
@if ($item['note'])
_{{ $item['note'] }}_
@endif
Prévue {{ $item['when'] }} · [Ouvrir la fiche]({{ $item['url'] }}) · [WhatsApp]({{ $item['whatsapp'] }})

@endforeach

<x-mail::button :url="route('admin.dashboard')">
Ouvrir le tableau de bord
</x-mail::button>

Une fois la relance faite, cliquez sur « Relance faite » dans la fiche.
</x-mail::message>
