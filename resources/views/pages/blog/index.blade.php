@php
    $page = $site['blog_page'];
    $title = $category ? $category->name.' — Publications' : 'Publications';
    $description = $category?->description ? $category->description.' Conseils pratiques et articles d\'Eden Performances, à Dakar.' : $page['lead'];
    $first = ! $category && $posts->onFirstPage() ? $posts->first() : null;
    $others = $first ? $posts->getCollection()->slice(1) : $posts->getCollection();
    $crumbs = $category
        ? [['label' => 'Publications', 'url' => route('blog.index')], ['label' => $category->name]]
        : [['label' => 'Publications']];
@endphp
<x-layouts.site :title="$title" :description="$description" :noindex="$posts->currentPage() > 1">
    <x-page-hero eyebrow="Publications" :title="$category ? $category->name : $page['title']" :lead="$category ? ($category->description ?: $page['lead']) : $page['lead']" :crumbs="$crumbs" />

    <section class="section">
        <div class="container-page">
            @if ($categories->isNotEmpty())
                <nav class="-mx-4 mb-12 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Catégories">
                    <a href="{{ route('blog.index') }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset transition', 'bg-brand-950 text-white ring-brand-950' => ! $category, 'bg-white text-slate-700 ring-slate-200 hover:ring-brand-300' => $category])>Tout</a>
                    @foreach ($categories as $c)
                        <a href="{{ route('blog.category', $c) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset transition', 'bg-brand-950 text-white ring-brand-950' => $category?->is($c), 'bg-white text-slate-700 ring-slate-200 hover:ring-brand-300' => ! $category?->is($c)])>{{ $c->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($posts->isEmpty())
                <div class="card p-12 text-center">
                    <x-icon name="book" class="mx-auto size-12 text-brand-200" />
                    <p class="mt-4 text-lg font-medium text-ink">Les premiers articles arrivent bientôt.</p>
                </div>
            @else
                <h2 class="sr-only">{{ $category ? 'Articles : '.$category->name : 'Tous les articles' }}</h2>
                @if ($first)
                    <x-post-card :post="$first" :large="true" class="mb-16 border-b border-slate-200 pb-16" />
                @endif
                <div class="grid gap-x-8 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $post)
                        <x-post-card :post="$post" />
                    @endforeach
                </div>
                <div class="mt-14">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>

    <x-cta-band />
</x-layouts.site>
