@props([
    'name',              // nom du champ tableau, ex. « offers »
    'items' => [],
    'view',              // vue partielle d'un élément (reçoit $prefix et $item)
    'addLabel' => 'Ajouter',
    'compact' => false,  // boutons ▲ ▼ × en ligne (éléments repliables, peu hauts)
])
{{-- Liste éditable : ajouter, retirer, monter, descendre. Les index sont renumérotés par resources/js/admin.js. --}}
@php
    $pad = $compact ? 'pr-32 sm:pr-32' : 'pr-14 sm:pr-16';
    $controls = '<div class="absolute top-3 right-3 flex '.($compact ? 'flex-row items-center' : 'flex-col').' gap-1">'
        .'<button type="button" data-up class="flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:text-brand-700" title="Monter" aria-label="Monter">▲</button>'
        .'<button type="button" data-down class="flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:text-brand-700" title="Descendre" aria-label="Descendre">▼</button>'
        .'<button type="button" data-remove class="flex size-8 items-center justify-center rounded-lg text-lg text-slate-400 hover:bg-red-50 hover:text-red-600" title="Retirer" aria-label="Retirer">×</button>'
        .'</div>';
@endphp
<div data-repeater="{{ $name }}" {{ $attributes->merge(['class' => 'space-y-3']) }}>
    <div data-items class="space-y-3">
        @foreach (array_values($items ?? []) as $i => $item)
            <div data-item class="relative rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5 {{ $pad }}">
                @include($view, ['prefix' => $name.'['.$i.']', 'item' => $item, 'index' => $i])
                {!! $controls !!}
            </div>
        @endforeach
    </div>
    <template data-template>
        <div data-item class="relative rounded-2xl border border-brand-200 bg-brand-50/40 p-4 sm:p-5 {{ $pad }}">
            @include($view, ['prefix' => $name.'[__INDEX__]', 'item' => [], 'index' => '__INDEX__'])
            {!! $controls !!}
        </div>
    </template>
    <button type="button" data-add class="btn w-full border border-dashed border-slate-300 bg-white text-slate-600 hover:border-brand-600 hover:text-brand-700">+ {{ $addLabel }}</button>
</div>
