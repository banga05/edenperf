@php
    $badges = ['publie' => ['En ligne', 'bg-green-50 text-green-700', 'bg-green-500'], 'programme' => ['Programmé', 'bg-violet-50 text-violet-700', 'bg-violet-500'], 'brouillon' => ['Brouillon', 'bg-slate-100 text-slate-600', 'bg-slate-400']];
    $keep = fn ($extra) => array_filter(array_merge(['statut' => $status, 'q' => $search, 'categorie' => $category], $extra), fn ($v) => $v !== null && $v !== '');
@endphp
<x-layouts.admin title="Publications">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Publications</h1>
            <p class="mt-1 text-sm text-slate-500">Vos articles : utiles à vos clients et à votre place sur Google.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('publications-gerer')
                <a href="{{ route('admin.post-categories.index') }}" class="btn-outline"><x-icon name="layout" class="size-4" /> Catégories</a>
                <a href="{{ route('admin.posts.create') }}" class="btn-accent">+ Nouvel article</a>
            @endcan
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$counts['publie'], 'article(s) en ligne', 'book', 'green'],
        [$counts['programme'], 'programmé(s)', 'calendar', 'brand'],
        [$counts['brouillon'], 'brouillon(s)', 'pencil', 'slate'],
        [$categories->count(), 'catégorie(s)', 'layout', 'accent'],
    ]" />

    {{-- Recherche + catégorie --}}
    <form method="GET" class="mb-3 flex flex-col gap-3 sm:flex-row">
        @if ($status)<input type="hidden" name="statut" value="{{ $status }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher un article…" class="field !rounded-2xl !py-3.5 !pl-12">
        </div>
        <select name="categorie" class="field !rounded-2xl sm:!w-60" onchange="this.form.submit()" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($category === $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <button type="submit" class="btn-primary sm:hidden">Rechercher</button>
    </form>
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (['' => 'Tous', 'publie' => 'En ligne', 'programme' => 'Programmés', 'brouillon' => 'Brouillons'] as $key => $label)
            <a href="{{ route('admin.posts.index', $keep(['statut' => $key])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => (string) $status === (string) $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => (string) $status !== (string) $key])>{{ $label }} <span class="opacity-60">{{ $counts[$key] }}</span></a>
        @endforeach
        @if ($search || $category)
            <a href="{{ route('admin.posts.index', array_filter(['statut' => $status])) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">× Effacer la recherche</a>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($posts as $post)
            @php [$label, $tone, $dot] = $badges[$post->status()]; @endphp
            <a href="{{ route('admin.posts.edit', $post) }}" class="card card-hover group flex items-stretch gap-4 overflow-hidden p-0 sm:gap-5">
                <span class="relative w-24 shrink-0 overflow-hidden bg-gradient-to-br from-brand-900 to-brand-700 sm:w-40">
                    @if ($post->cover)
                        <img src="{{ $post->coverUrl() }}" alt="" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                    @else
                        <span class="absolute inset-0 flex items-center justify-center text-white/70"><x-icon name="book" class="size-8" /></span>
                    @endif
                </span>
                <span class="min-w-0 flex-1 py-4 pr-4 sm:py-5">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tone }}"><span class="size-1.5 rounded-full {{ $dot }}"></span>{{ $label }}</span>
                        @if ($post->is_featured)<span class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-accent-700">★ À la une</span>@endif
                        @if ($post->category)<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">{{ $post->category->name }}</span>@endif
                    </span>
                    <span class="mt-1.5 line-clamp-2 block font-semibold leading-snug text-ink group-hover:text-brand-700 sm:text-lg">{{ $post->title }}</span>
                    <span class="mt-1 hidden line-clamp-1 text-sm text-slate-500 sm:block">{{ $post->excerpt }}</span>
                    <span class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span class="flex items-center gap-1"><x-icon name="calendar" class="size-3.5" />
                            @if ($post->published_at){{ $post->status() === 'programme' ? 'Prévu le' : 'Publié le' }} {{ $post->published_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}@else Modifié {{ $post->updated_at->diffForHumans() }}@endif
                        </span>
                        <span class="flex items-center gap-1"><x-icon name="clock" class="size-3.5" /> {{ $post->readingTime() }} min de lecture</span>
                    </span>
                </span>
                <span class="hidden items-center pr-5 text-sm font-semibold text-brand-700 sm:flex">Modifier →</span>
            </a>
        @empty
            <x-admin.empty icon="book" :title="$search || $category || $status ? 'Aucun article ne correspond' : 'Aucun article'" text="Un article par mois suffit pour être mieux trouvé sur Google.">
                <a href="{{ route('admin.posts.create') }}" class="btn-accent">+ Rédiger un article</a>
            </x-admin.empty>
        @endforelse
    </div>

    <div class="mt-6">{{ $posts->links() }}</div>
</x-layouts.admin>
