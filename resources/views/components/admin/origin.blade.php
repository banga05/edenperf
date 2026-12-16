@props(['record'])
{{-- Ligne « Origine » d'une demande ou d'une inscription (voir App\Support\Origin) --}}
@php use App\Support\Origin; @endphp
@if ($record->origin)
    <li class="flex items-center gap-3 py-2.5" @if (isset(Origin::HINTS[$record->origin])) title="{{ Origin::HINTS[$record->origin] }}" @endif>
        <x-icon name="external" class="size-4 shrink-0 text-slate-400" />
        <span class="min-w-0 flex-1">
            <span class="block text-xs text-slate-500">Venu par</span>
            <span class="block font-medium text-ink">{{ Origin::label($record->origin) }}@if ($record->origin_detail)<span class="font-normal text-slate-500"> · {{ $record->origin_detail }}</span>@endif</span>
            @if ($record->landing_url)<span class="block truncate text-xs text-slate-500">Arrivé sur {{ $record->landing_url === '/' ? "l'accueil" : $record->landing_url }}</span>@endif
        </span>
    </li>
@endif
