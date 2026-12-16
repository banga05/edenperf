@props(['training'])
@php $next = $training->upcomingSessions->first(fn ($s) => $s->acceptsRegistrations()); @endphp
<a href="{{ route('trainings.show', $training) }}" {{ $attributes->class(['card card-hover reveal group flex flex-col overflow-hidden']) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-accent-50 to-brand-50">
        @if ($training->cover)
            <img {{ \App\Support\Media::img($training->cover, '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="size-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center"><span class="icon-tile-accent !size-16 !rounded-3xl"><x-icon :name="$training->icon" class="size-8" /></span></div>
        @endif
        @if ($training->levelLabel())
            <span class="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm">{{ $training->levelLabel() }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <h3 class="text-xl leading-snug font-semibold group-hover:text-brand-700">{{ \App\Support\Site::fr($training->title) }}</h3>
        <p class="mt-2 line-clamp-3 flex-1 text-[15px] leading-relaxed">{{ \App\Support\Site::fr($training->summary) }}</p>
        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm">
            <div><dt class="text-xs text-slate-500">Durée</dt><dd class="font-medium text-ink">{{ $training->duration ?: 'Selon le programme' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Tarif</dt><dd class="font-medium text-ink">{{ $training->priceLabel() }}</dd></div>
        </dl>
        <p @class(['mt-4 flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium', 'bg-green-50 text-green-800' => $next, 'bg-slate-50 text-slate-600' => ! $next])>
            <x-icon name="clock" class="size-4 shrink-0" />
            @if ($next)
                Prochaine session {{ $next->datesLabel() }}
            @else
                Prochaine date à venir — préinscription ouverte
            @endif
        </p>
    </div>
</a>
