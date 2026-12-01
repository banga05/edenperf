<x-layouts.admin title="Réalisations">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Réalisations</h1>
            <p class="mt-1 text-sm text-slate-500">Études de cas affichées dans le portfolio du site.</p>
        </div>
        <a href="{{ route('admin.projects.create') }}" class="btn-accent">+ Nouvelle réalisation</a>
    </x-slot:header>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($projects as $project)
            <a href="{{ route('admin.projects.edit', $project) }}" class="card card-hover group overflow-hidden">
                <div class="relative aspect-[16/9] bg-slate-100">
                    @if ($project->cover)
                        <img src="{{ \App\Support\Media::url($project->cover) }}" alt="" class="size-full object-cover object-top" loading="lazy">
                    @else
                        <x-illustration name="school" class="size-full" />
                    @endif
                    <div class="absolute top-3 left-3 flex gap-1.5">
                        @if ($project->is_featured)<span class="rounded-full bg-accent-500 px-2.5 py-1 text-xs font-semibold text-white">Phare</span>@endif
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-green-600 text-white' => $project->is_published, 'bg-slate-700 text-white' => ! $project->is_published])>{{ $project->is_published ? 'En ligne' : 'Brouillon' }}</span>
                    </div>
                </div>
                <div class="p-5">
                    <h2 class="font-semibold text-ink group-hover:text-brand-700">{{ $project->title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $project->client ?: '—' }}</p>
                </div>
            </a>
        @empty
            <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Aucune réalisation. Ajoutez votre premier projet.</div>
        @endforelse
    </div>
</x-layouts.admin>
