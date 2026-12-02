@php
    $online = $trainings->where('is_published', true)->count();
    $upcoming = $trainings->flatMap->upcomingSessions;
    $seatsLeft = $upcoming->sum(fn ($s) => max(0, $s->seats - $s->takenSeats()));
    $newRegs = $trainings->sum('new_registrations_count');
    $filters = [
        '' => ['Toutes', $trainings->count()],
        'enligne' => ['En ligne', $online],
        'masque' => ['Masquées', $trainings->count() - $online],
        'sessions' => ['Avec dates', $trainings->filter(fn ($t) => $t->upcomingSessions->isNotEmpty())->count()],
        'sansdate' => ['Sans date', $trainings->filter(fn ($t) => $t->upcomingSessions->isEmpty())->count()],
    ];
@endphp
<x-layouts.admin title="Formations">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Formations</h1>
            <p class="mt-1 text-sm text-slate-500">Votre catalogue, ses dates et ses inscriptions.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('trainings.index') }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Catalogue</a>
            @can('formations-gerer')<a href="{{ route('admin.trainings.create') }}" class="btn-accent">+ Nouvelle formation</a>@endcan
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$online.' / '.$trainings->count(), 'formations en ligne', 'academic', 'brand'],
        [$upcoming->count(), 'session(s) à venir', 'calendar', 'accent'],
        [$seatsLeft, 'places encore libres', 'users', 'green'],
        [$newRegs, 'nouvelle(s) inscription(s)', 'bell', $newRegs ? 'accent' : 'slate'],
    ]" />

    <div>
        <x-admin.toolbar placeholder="Rechercher une formation…" :filters="$filters" />

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($trainings as $t)
                @php
                    $next = $t->upcomingSessions->first();
                    $left = $next ? max(0, $next->seats - $next->takenSeats()) : null;
                    $tags = trim(($t->is_published ? 'enligne' : 'masque').' '.($next ? 'sessions' : 'sansdate'));
                @endphp
                <article data-search="{{ $t->title }} {{ $t->summary }}" data-filter="{{ $tags }}" class="card flex flex-col overflow-hidden transition hover:shadow-lg">
                    <a href="{{ route('admin.trainings.edit', $t) }}" class="relative block aspect-[16/7] overflow-hidden bg-gradient-to-br from-brand-900 to-brand-700">
                        @if ($t->cover)
                            <img src="{{ $t->coverUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <span class="bg-grid absolute inset-0 opacity-40"></span>
                            <span class="absolute inset-0 flex items-center justify-center text-white/90"><x-icon :name="$t->icon" class="size-12" /></span>
                        @endif
                        <span class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                            @if ($t->is_featured)<span class="rounded-full bg-accent-500 px-2.5 py-1 text-xs font-semibold text-white shadow">★ Mise en avant</span>@endif
                            @if ($t->new_registrations_count)<span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-accent-600 shadow">{{ $t->new_registrations_count }} nouvelle(s) inscription(s)</span>@endif
                        </span>
                    </a>
                    <div class="flex flex-1 flex-col p-5">
                        <a href="{{ route('admin.trainings.edit', $t) }}" class="font-display text-lg leading-snug font-semibold text-ink hover:text-brand-700">{{ $t->title }}</a>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $t->duration ?: 'Durée à préciser' }}</span>
                            @if ($t->levelLabel())<span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $t->levelLabel() }}</span>@endif
                            <span class="rounded-full bg-brand-50 px-2.5 py-1 font-semibold text-brand-700">{{ $t->priceLabel() }}</span>
                        </div>
                        <div class="mt-4 flex-1">
                            @if ($next)
                                <a href="{{ route('admin.trainings.edit', $t) }}#sessions" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 hover:bg-brand-50">
                                    <span class="flex w-11 shrink-0 flex-col items-center rounded-xl bg-brand-950 py-1 text-white">
                                        <span class="font-display text-base leading-none font-semibold">{{ $next->starts_on->format('d') }}</span>
                                        <span class="text-[10px] uppercase">{{ $next->starts_on->translatedFormat('M') }}</span>
                                    </span>
                                    <span class="min-w-0 text-sm">
                                        <span class="block truncate font-medium text-ink">Prochaine session {{ $next->starts_on->translatedFormat('j F') }}</span>
                                        <span @class(['block text-xs', 'font-semibold text-accent-600' => $left === 0, 'text-slate-500' => $left > 0])>{{ $left === 0 ? 'Complète' : $left.' place(s) libre(s) sur '.$next->seats }}@if ($t->upcomingSessions->count() > 1) · +{{ $t->upcomingSessions->count() - 1 }} autre(s)@endif</span>
                                    </span>
                                </a>
                            @else
                                <a href="{{ route('admin.trainings.edit', $t) }}#sessions" class="flex items-center gap-3 rounded-2xl border border-dashed border-slate-300 p-3 text-sm text-slate-500 hover:border-brand-400 hover:text-brand-700">
                                    <x-icon name="calendar" class="size-5" /> Aucune date : <span class="font-semibold">ajouter une session</span>
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                        <x-admin.visibility type="formations" :record="$t" off="Masquée" />
                        <a href="{{ route('admin.trainings.edit', $t) }}" class="btn-outline !px-4 !py-2 text-sm">Modifier</a>
                    </div>
                </article>
            @empty
                <x-admin.empty icon="academic" title="Aucune formation" text="Ajoutez votre première formation : elle apparaîtra dans le catalogue du site." class="sm:col-span-2 xl:col-span-3">
                    <a href="{{ route('admin.trainings.create') }}" class="btn-accent">+ Nouvelle formation</a>
                </x-admin.empty>
            @endforelse
        </div>
        <p data-list-empty hidden class="card p-10 text-center text-sm text-slate-500">Aucune formation ne correspond à votre recherche.</p>
    </div>
</x-layouts.admin>
