@php
    $online = $projects->where('is_published', true)->count();
    $filters = [
        '' => ['Toutes', $projects->count()],
        'enligne' => ['En ligne', $online],
        'brouillon' => ['Brouillons', $projects->count() - $online],
        'phare' => ['Phares', $projects->where('is_featured', true)->count()],
    ];
@endphp
<x-layouts.admin title="Réalisations">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Réalisations</h1>
            <p class="mt-1 text-sm text-slate-500">Vos études de cas : la meilleure preuve de votre savoir-faire.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects') }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Portfolio</a>
            <a href="{{ route('admin.projects.create') }}" class="btn-accent">+ Nouvelle réalisation</a>
        </div>
    </x-slot:header>

    <div>
        <x-admin.toolbar placeholder="Rechercher un projet ou un client…" :filters="$filters" />

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($projects as $project)
                @php $pole = $project->pole ? (\App\Support\Poles::find($project->pole)['short'] ?? null) : null; @endphp
                <article data-search="{{ $project->title }} {{ $project->client }} {{ implode(' ', $project->tags ?? []) }}"
                         data-filter="{{ $project->is_published ? 'enligne' : 'brouillon' }}{{ $project->is_featured ? ' phare' : '' }}"
                         class="card group flex flex-col overflow-hidden transition hover:shadow-lg">
                    <a href="{{ route('admin.projects.edit', $project) }}" class="relative block aspect-[16/9] overflow-hidden bg-slate-100">
                        @if ($project->cover)
                            <img src="{{ \App\Support\Media::url($project->cover) }}" alt="" class="size-full object-cover object-top transition duration-500 group-hover:scale-105" loading="lazy">
                        @else
                            <x-illustration name="school" class="size-full" />
                        @endif
                        @if ($project->is_featured)<span class="absolute top-3 left-3 rounded-full bg-accent-500 px-2.5 py-1 text-xs font-semibold text-white shadow">★ Phare</span>@endif
                    </a>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            @if ($pole)<span class="rounded-full bg-brand-50 px-2.5 py-1 font-semibold text-brand-700">{{ $pole }}</span>@endif
                            @if ($project->year)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $project->year }}</span>@endif
                        </div>
                        <a href="{{ route('admin.projects.edit', $project) }}" class="mt-2 font-display text-lg leading-snug font-semibold text-ink hover:text-brand-700">{{ $project->title }}</a>
                        <p class="mt-1 text-sm text-slate-500">{{ $project->client ?: 'Client non précisé' }}</p>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                        <x-admin.visibility type="realisations" :record="$project" off="Brouillon" />
                        <a href="{{ route('admin.projects.edit', $project) }}" class="btn-outline !px-4 !py-2 text-sm">Modifier</a>
                    </div>
                </article>
            @empty
                <x-admin.empty icon="briefcase" title="Aucune réalisation" text="Présentez un premier projet : une capture d'écran, quelques lignes, et c'est parti." class="sm:col-span-2 xl:col-span-3">
                    <a href="{{ route('admin.projects.create') }}" class="btn-accent">+ Nouvelle réalisation</a>
                </x-admin.empty>
            @endforelse
        </div>
        <p data-list-empty hidden class="card mt-5 p-10 text-center text-sm text-slate-500">Aucune réalisation ne correspond.</p>
    </div>
</x-layouts.admin>
