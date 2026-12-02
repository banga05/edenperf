@props(['sections'])
{{-- Sommaire collant d'un long formulaire : [ancre => [libellé, icône]] — la section visible est mise en évidence. --}}
<nav data-settings-nav aria-label="Sections du formulaire"
     class="sticky top-16 z-20 -mx-4 mb-6 flex gap-1.5 overflow-x-auto border-b border-slate-200 bg-slate-100/90 px-4 py-2 backdrop-blur [scrollbar-width:none] lg:top-16 lg:mx-0 lg:rounded-2xl lg:border lg:bg-white/90 lg:px-2">
    @foreach ($sections as $anchor => [$label, $icon])
        <a href="#{{ $anchor }}" data-nav-link="{{ $anchor }}"
           class="flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-white hover:text-brand-700 data-[active]:bg-brand-950 data-[active]:text-white">
            <x-icon :name="$icon" class="size-4" /> {{ $label }}
        </a>
    @endforeach
</nav>
