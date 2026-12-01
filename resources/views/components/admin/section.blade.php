@props(['id' => null, 'title', 'icon' => null, 'intro' => null, 'accent' => false, 'flush' => false])
{{-- Carte de formulaire : en-tête (icône, titre, explication) + contenu. --}}
<section @if ($id) id="{{ $id }}" data-section @endif {{ $attributes->class(['card scroll-mt-24 overflow-hidden lg:scroll-mt-20']) }}>
    <div class="flex items-start gap-4 border-b border-slate-100 px-5 py-4 sm:px-7 sm:py-5">
        @if ($icon)
            <span class="{{ $accent ? 'icon-tile-accent' : 'icon-tile' }} !size-10 shrink-0 !rounded-xl"><x-icon :name="$icon" class="size-5" /></span>
        @endif
        <div class="min-w-0 flex-1">
            <h2 class="text-lg font-semibold">{{ $title }}</h2>
            @if ($intro)<p class="text-sm text-slate-500">{{ $intro }}</p>@endif
        </div>
        @isset($aside){{ $aside }}@endisset
    </div>
    <div @class(['space-y-5 p-5 sm:p-7' => ! $flush])>{{ $slot }}</div>
</section>
