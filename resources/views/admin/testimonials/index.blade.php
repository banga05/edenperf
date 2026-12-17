@php
    $online = $testimonials->where('is_published', true)->count();
    $toReview = $testimonials->filter(fn ($t) => $t->fromClient() && ! $t->is_published)->count();
    $rated = $testimonials->whereNotNull('rating');
    $filters = ['' => ['Tous', $testimonials->count()]] + ($toReview ? ['avalider' => ['À valider', $toReview]] : []) + ['clients' => ['Avis clients', $testimonials->filter->fromClient()->count()], 'enligne' => ['En ligne', $online], 'masque' => ['Masqués', $testimonials->count() - $online], 'general' => ['Accueil', $testimonials->whereNull('pole')->count()]]
        + collect(\App\Support\Poles::all())->map(fn ($p, $key) => [$p['short'], $testimonials->where('pole', $key)->count()])->filter(fn ($f) => $f[1] > 0)->all();
@endphp
<x-layouts.admin title="Témoignages">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Témoignages</h1>
            <p class="mt-1 text-sm text-slate-500">Les avis de vos clients, affichés sur l'accueil, les pages des pôles et des formations. Les avis laissés par les clients arrivent masqués : relisez-les puis mettez-les en ligne.</p>
        </div>
        <a href="{{ route('admin.testimonials.create') }}" class="btn-accent">+ Nouveau témoignage</a>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$online.' / '.$testimonials->count(), 'avis en ligne', 'star', 'accent'],
        [$rated->count() ? number_format($rated->avg('rating'), 1, ',', ' ').' / 5' : '—', 'note moyenne', 'chart', 'brand'],
        [$testimonials->whereNull('pole')->count(), 'sur l\'accueil', 'layout', 'slate'],
        [$testimonials->whereNotNull('pole')->count(), 'sur les pages des pôles', 'cube', 'green'],
    ]" />

    <div>
        <x-admin.toolbar placeholder="Rechercher un client ou un mot…" :filters="$filters" />

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($testimonials as $t)
                <article data-search="{{ $t->name }} {{ $t->role }} {{ $t->quote }}" data-filter="{{ $t->is_published ? 'enligne' : 'masque' }} {{ $t->pole ?: 'general' }} {{ $t->fromClient() ? 'clients' : '' }} {{ $t->fromClient() && ! $t->is_published ? 'avalider' : '' }}"
                         class="card flex flex-col transition hover:shadow-lg">
                    <a href="{{ route('admin.testimonials.edit', $t) }}" class="flex flex-1 flex-col p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex gap-0.5 text-accent-500" aria-label="{{ $t->rating ? $t->rating.' sur 5' : 'Sans note' }}">
                                @for ($i = 1; $i <= 5; $i++)<x-icon name="star" solid class="size-4 {{ $i <= (int) $t->rating ? '' : 'text-slate-200' }}" />@endfor
                            </span>
                            <span class="flex flex-wrap justify-end gap-1">
                                @if ($t->fromClient())<span @class(['rounded-full px-2.5 py-0.5 text-[11px] font-semibold', 'bg-amber-50 text-amber-800' => ! $t->is_published, 'bg-violet-50 text-violet-700' => $t->is_published])>{{ $t->is_published ? 'Avis client' : 'À valider' }}</span>@endif
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $t->pole ? (\App\Support\Poles::find($t->pole)['short'] ?? $t->pole) : 'Accueil' }}</span>
                            </span>
                        </div>
                        <p class="mt-4 line-clamp-4 flex-1 text-[15px] leading-relaxed text-slate-700">« {{ $t->quote }} »</p>
                        <div class="mt-5 flex items-center gap-3">
                            @if ($t->logo)
                                <img src="{{ \App\Support\Media::url($t->logo) }}" alt="" class="size-11 rounded-xl border border-slate-200 bg-white object-contain p-1">
                            @else
                                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-700 font-display font-semibold text-white">{{ $t->initials() }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink">{{ $t->name }}</span>
                                <span class="block truncate text-sm text-slate-500">{{ $t->role ?: '—' }}</span>
                            </span>
                        </div>
                    </a>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                        <x-admin.visibility type="temoignages" :record="$t" />
                        <a href="{{ route('admin.testimonials.edit', $t) }}" class="btn-outline !px-4 !py-2 text-sm">Modifier</a>
                    </div>
                </article>
            @empty
                <x-admin.empty icon="star" title="Aucun témoignage" text="Demandez un mot à vos meilleurs clients : c'est ce qui rassure le plus les nouveaux." class="md:col-span-2 xl:col-span-3">
                    <a href="{{ route('admin.testimonials.create') }}" class="btn-accent">+ Ajouter un témoignage</a>
                </x-admin.empty>
            @endforelse
        </div>
        <p data-list-empty hidden class="card mt-5 p-10 text-center text-sm text-slate-500">Aucun témoignage ne correspond.</p>
    </div>
</x-layouts.admin>
