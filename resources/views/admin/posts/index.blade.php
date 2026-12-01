<x-layouts.admin title="Publications">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Publications</h1>
            <p class="mt-1 text-sm text-slate-500">Articles du blog : utiles à vos clients et à votre référencement sur Google.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.post-categories.index') }}" class="btn-outline">Catégories</a>
            <a href="{{ route('admin.posts.create') }}" class="btn-accent">+ Nouvel article</a>
        </div>
    </x-slot:header>

    <div class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (['' => 'Tous', 'publie' => 'En ligne', 'programme' => 'Programmés', 'brouillon' => 'Brouillons'] as $key => $label)
            <a href="{{ route('admin.posts.index', array_filter(['statut' => $key])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => (string) $status === (string) $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => (string) $status !== (string) $key])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse ($posts as $post)
            @php
                $badge = ['publie' => ['En ligne', 'bg-green-50 text-green-700'], 'programme' => ['Programmé', 'bg-violet-50 text-violet-700'], 'brouillon' => ['Brouillon', 'bg-slate-100 text-slate-600']][$post->status()];
            @endphp
            <a href="{{ route('admin.posts.edit', $post) }}" class="card card-hover flex items-center gap-4 p-3 pr-5 sm:gap-5">
                <span class="size-20 shrink-0 overflow-hidden rounded-2xl bg-slate-100 sm:h-20 sm:w-32">
                    @if ($post->cover)<img src="{{ $post->coverUrl() }}" alt="" class="size-full object-cover" loading="lazy">@endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                        @if ($post->is_featured)<span class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-accent-700">À la une</span>@endif
                        @if ($post->category)<span class="text-xs text-slate-500">{{ $post->category->name }}</span>@endif
                    </span>
                    <span class="mt-1 block truncate font-semibold text-ink">{{ $post->title }}</span>
                    <span class="block text-sm text-slate-500">
                        @if ($post->published_at){{ $post->status() === 'programme' ? 'Publication prévue le' : 'Publié le' }} {{ $post->published_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }}@else Modifié {{ $post->updated_at->diffForHumans() }}@endif
                    </span>
                </span>
            </a>
        @empty
            <div class="card p-10 text-center text-slate-500">Aucun article. Rédigez le premier !</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $posts->links() }}</div>
</x-layouts.admin>
