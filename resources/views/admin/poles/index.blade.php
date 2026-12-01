@php
    $online = $poles->where('is_published', true)->count();
    $totalQuotes = $poles->sum(fn ($p) => $counts[$p->key] ?? 0);
@endphp
<x-layouts.admin title="Pôles">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Pôles d'activité</h1>
            <p class="mt-1 text-sm text-slate-500">Chaque pôle a sa page, sa place dans le menu « Services » et son propre formulaire de devis.</p>
        </div>
        <a href="{{ route('admin.poles.create') }}" class="btn-accent">+ Nouveau pôle</a>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$online.' / '.$poles->count(), 'pôles en ligne', 'cube', 'brand'],
        [$poles->sum(fn ($p) => count($p->offers ?? [])), 'offres présentées', 'sparkles', 'accent'],
        [$poles->sum(fn ($p) => count($p->form ?? [])), 'questions de devis', 'chat', 'slate'],
        [$totalQuotes, 'demandes reçues', 'bell', 'green'],
    ]" />

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($poles as $pole)
            @php $orange = $pole->color === 'orange'; @endphp
            <article class="card flex flex-col overflow-hidden transition hover:shadow-lg">
                <a href="{{ route('admin.poles.edit', $pole) }}" class="relative block aspect-[16/7] overflow-hidden {{ $orange ? 'bg-gradient-to-br from-accent-600 to-accent-400' : 'bg-gradient-to-br from-brand-900 to-brand-700' }}">
                    @if ($pole->image)
                        <img src="{{ \App\Support\Media::url($pole->image) }}" alt="" class="size-full object-cover" loading="lazy">
                        <span class="absolute inset-0 bg-gradient-to-t from-brand-950/70 to-transparent"></span>
                    @else
                        <span class="bg-grid absolute inset-0 opacity-40"></span>
                    @endif
                    <span class="absolute bottom-3 left-4 flex items-center gap-3">
                        <span class="{{ $orange ? 'icon-tile-accent' : 'icon-tile' }} !size-11 shadow-lg ring-2 ring-white/70"><x-icon :name="$pole->icon" class="size-5" /></span>
                        <span class="rounded-full bg-black/40 px-2.5 py-1 font-mono text-xs text-white backdrop-blur">/{{ $pole->slug }}</span>
                    </span>
                    <span class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-700">Ordre {{ $pole->position }}</span>
                </a>
                <div class="flex flex-1 flex-col p-5">
                    <a href="{{ route('admin.poles.edit', $pole) }}" class="font-display text-lg leading-snug font-semibold text-ink hover:text-brand-700">{{ $pole->name }}</a>
                    <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $pole->excerpt }}</p>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                        @foreach ([[count($pole->offers ?? []), 'offres'], [count($pole->form ?? []), 'questions'], [$counts[$pole->key] ?? 0, 'demandes']] as [$n, $l])
                            <div class="rounded-xl bg-slate-50 py-2">
                                <dt class="sr-only">{{ $l }}</dt>
                                <dd class="font-display text-lg leading-none font-semibold text-ink">{{ $n }}</dd>
                                <span class="text-[11px] text-slate-500">{{ $l }}</span>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                    <x-admin.visibility type="poles" :record="$pole" />
                    <div class="flex gap-2">
                        @if ($pole->is_published)
                            <a href="{{ route('pole.show', $pole->slug) }}" target="_blank" class="flex size-9 items-center justify-center rounded-full text-slate-500 ring-1 ring-slate-200 hover:text-brand-700" title="Voir la page" aria-label="Voir la page {{ $pole->name }}"><x-icon name="external" class="size-4" /></a>
                        @endif
                        <a href="{{ route('admin.poles.edit', $pole) }}" class="btn-outline !px-4 !py-2 text-sm">Modifier</a>
                    </div>
                </div>
            </article>
        @empty
            <x-admin.empty icon="cube" title="Aucun pôle" text="Créez votre premier pôle d'activité : il aura sa page et son formulaire de devis." class="md:col-span-2 xl:col-span-3">
                <a href="{{ route('admin.poles.create') }}" class="btn-accent">+ Nouveau pôle</a>
            </x-admin.empty>
        @endforelse

        <a href="{{ route('admin.poles.create') }}" class="flex min-h-48 flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed border-slate-300 p-6 text-center text-slate-500 transition hover:border-brand-400 hover:bg-white hover:text-brand-700">
            <span class="flex size-12 items-center justify-center rounded-full bg-white text-2xl ring-1 ring-slate-200">+</span>
            <span class="font-semibold">Ajouter un pôle</span>
            <span class="text-xs">Ex. : maintenance informatique, livraison…</span>
        </a>
    </div>

    <p class="mt-6 flex items-start gap-2 text-sm text-slate-500"><x-icon name="sparkles" class="mt-0.5 size-4 shrink-0" /> L'ordre d'affichage (menu, accueil) se règle dans chaque pôle : le plus petit nombre apparaît en premier.</p>
</x-layouts.admin>
