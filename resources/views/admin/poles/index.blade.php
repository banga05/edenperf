<x-layouts.admin title="Pôles">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Pôles d'activité</h1>
            <p class="mt-1 text-sm text-slate-500">Chaque pôle a sa page sur le site, sa place dans le menu « Services » et son formulaire de devis.</p>
        </div>
        <a href="{{ route('admin.poles.create') }}" class="btn-accent">+ Nouveau pôle</a>
    </x-slot:header>

    <div class="space-y-4">
        @forelse ($poles as $pole)
            <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div class="flex flex-1 items-center gap-4">
                    <span class="{{ $pole->color === 'orange' ? 'icon-tile-accent' : 'icon-tile' }}"><x-icon :name="$pole->icon" class="size-6" /></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.poles.edit', $pole) }}" class="font-display text-lg font-semibold text-ink hover:text-brand-700">{{ $pole->name }}</a>
                            <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $pole->is_published, 'bg-slate-100 text-slate-600' => ! $pole->is_published])>{{ $pole->is_published ? 'En ligne' : 'Masqué' }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-sm text-slate-500">/{{ $pole->slug }} · {{ count($pole->offers ?? []) }} offre(s) · {{ count($pole->form ?? []) }} question(s) au formulaire · {{ $counts[$pole->key] ?? 0 }} demande(s) reçue(s)</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    @if ($pole->is_published)
                        <a href="{{ route('pole.show', $pole->slug) }}" target="_blank" class="btn-outline !py-2.5">Voir <x-icon name="external" class="size-4" /></a>
                    @endif
                    <a href="{{ route('admin.poles.edit', $pole) }}" class="btn-primary !py-2.5">Modifier</a>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500">Aucun pôle. Créez le premier.</div>
        @endforelse
    </div>

    <p class="mt-6 text-sm text-slate-500">L'ordre d'affichage (menu, accueil) se règle avec le champ « Ordre » de chaque pôle : le plus petit nombre apparaît en premier.</p>
</x-layouts.admin>
