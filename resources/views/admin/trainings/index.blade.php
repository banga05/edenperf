<x-layouts.admin title="Formations">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Formations</h1>
            <p class="mt-1 text-sm text-slate-500">Catalogue affiché sur /formations et sur la page du pôle. Les dates se gèrent dans chaque formation.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('trainings.index') }}" target="_blank" class="btn-outline">Voir le catalogue <x-icon name="external" class="size-4" /></a>
            <a href="{{ route('admin.trainings.create') }}" class="btn-accent">+ Nouvelle formation</a>
        </div>
    </x-slot:header>

    <div class="space-y-3">
        @forelse ($trainings as $t)
            @php $next = $t->upcomingSessions->first(); @endphp
            <a href="{{ route('admin.trainings.edit', $t) }}" class="card card-hover flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                <span class="icon-tile-accent"><x-icon :name="$t->icon" class="size-6" /></span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-ink">{{ $t->title }}</span>
                        <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $t->is_published, 'bg-slate-100 text-slate-600' => ! $t->is_published])>{{ $t->is_published ? 'En ligne' : 'Masquée' }}</span>
                        @if ($t->new_registrations_count)<span class="rounded-full bg-accent-500 px-2.5 py-0.5 text-xs font-semibold text-white">{{ $t->new_registrations_count }} nouvelle(s) inscription(s)</span>@endif
                    </span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $t->duration ?: 'Durée à préciser' }} · {{ $t->priceLabel() }} · {{ $next ? 'prochaine session '.$next->datesLabel() : 'aucune session à venir' }}</span>
                </span>
                <span class="text-sm font-semibold text-brand-700">Modifier →</span>
            </a>
        @empty
            <div class="card p-10 text-center text-slate-500">Aucune formation.</div>
        @endforelse
    </div>
</x-layouts.admin>
