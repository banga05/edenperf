@props(['placeholder' => 'Rechercher…', 'filters' => [], 'current' => null, 'param' => 'filtre'])
{{-- Barre de liste : recherche instantanée (côté navigateur) + filtres en pastilles.
     $filters : [clé => [libellé, nombre]] ; les éléments filtrables portent data-search="…" et data-filter="clé1 clé2". --}}
<div class="mb-5 space-y-3" data-list-tools>
    <div class="relative">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
        <input type="search" data-list-search placeholder="{{ $placeholder }}" class="field !rounded-2xl !py-3.5 !pl-12" aria-label="{{ $placeholder }}">
    </div>
    @if ($filters)
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="Filtrer">
            @foreach ($filters as $key => [$label, $count])
                <button type="button" data-list-filter="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="shrink-0 rounded-full bg-white px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 ring-inset transition hover:bg-slate-50 aria-pressed:bg-brand-950 aria-pressed:text-white aria-pressed:ring-brand-950">
                    {{ $label }} <span class="opacity-60">{{ $count }}</span>
                </button>
            @endforeach
        </div>
    @endif
    {{ $slot }}
</div>
