@use('App\Support\Site')
@php
    $url = route('blog.show', $post);
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $post->meta_description ?: $post->excerpt,
        'image' => $post->coverUrl() ? [$post->coverUrl()] : null,
        'datePublished' => $post->published_at?->toAtomString(),
        'dateModified' => $post->updated_at?->toAtomString(),
        'author' => ['@type' => 'Organization', 'name' => $site['company_name'], 'url' => url('/')],
        'publisher' => ['@id' => url('/').'#organisation'],
        'mainEntityOfPage' => $url,
        'articleSection' => $post->category?->name,
        'inLanguage' => 'fr',
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_values(array_filter([
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Publications', 'item' => route('blog.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $url],
        ])),
    ]];
    $share = rawurlencode($post->title.' — '.$url);
@endphp
<x-layouts.site :title="$post->meta_title ?: $post->title" :description="$post->meta_description ?: $post->excerpt" :image="$post->coverUrl()" :schema="$schema">

    <x-page-hero :eyebrow="$post->category?->name ?? 'Publication'" :title="$post->title" :lead="$post->excerpt" :crumbs="[['label' => 'Publications', 'url' => route('blog.index')], ['label' => \Illuminate\Support\Str::limit($post->title, 40)]]">
        <p class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-brand-100/80">
            <span class="flex items-center gap-2"><img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" width="32" height="32" class="size-8 rounded-full bg-white p-0.5"> {{ $site['company_name'] }}</span>
            <span class="size-1 rounded-full bg-white/30"></span>
            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time>
            <span class="size-1 rounded-full bg-white/30"></span>
            {{ $post->readingTime() }} min de lecture
        </p>
        @if ($post->cover)<div class="pb-20 sm:pb-32"></div>@endif
    </x-page-hero>

    @if ($post->cover)
        <div class="container-page relative z-10 -mt-20 max-w-5xl sm:-mt-32">
            <img {{ \App\Support\Media::img($post->cover, '(min-width: 1024px) 960px, 100vw', ['alt' => $post->cover_alt ?: $post->title, 'fetchpriority' => 'high']) }} class="aspect-[16/9] w-full rounded-[2rem] object-cover shadow-[0_50px_100px_-40px_rgb(6_17_49/0.6)]">
        </div>
    @endif

    <section class="container-page grid gap-12 py-14 sm:py-20 lg:grid-cols-[1fr_17rem] lg:gap-16">
        <article class="mx-auto w-full max-w-3xl lg:mx-0">
            <div class="prose-eden prose-article">{!! $content['html'] !!}</div>

            {{-- Partage --}}
            <div class="mt-14 flex flex-col gap-4 border-t border-slate-200 pt-8 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-ink">Cet article vous a été utile ? Partagez-le :</p>
                <div class="flex gap-2">
                    <a href="https://wa.me/?text={{ $share }}" target="_blank" rel="noopener" class="flex size-11 items-center justify-center rounded-full bg-[#25D366] text-white hover:opacity-90" aria-label="Partager sur WhatsApp"><x-icon name="whatsapp" /></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener" class="flex size-11 items-center justify-center rounded-full bg-[#1877F2] text-white hover:opacity-90" aria-label="Partager sur Facebook"><x-icon name="facebook" /></a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($url) }}" target="_blank" rel="noopener" class="flex size-11 items-center justify-center rounded-full bg-[#0A66C2] font-bold text-white hover:opacity-90" aria-label="in : partager sur LinkedIn"><span aria-hidden="true">in</span></a>
                </div>
            </div>
        </article>

        <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
            @if (count($content['toc']) > 1)
                <nav class="card p-6" aria-label="Sommaire">
                    <p class="text-xs font-semibold tracking-[0.14em] text-slate-500 uppercase">Sommaire</p>
                    <ul class="mt-4 space-y-2.5 border-l-2 border-slate-100 text-sm">
                        @foreach ($content['toc'] as $item)
                            <li><a href="#{{ $item['id'] }}" class="-ml-0.5 block border-l-2 border-transparent pl-3.5 text-slate-700 transition hover:border-accent-500 hover:text-brand-700">{{ $item['title'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            <div class="relative isolate overflow-hidden rounded-3xl bg-brand-950 p-6 text-white">
                <div class="absolute -right-10 -bottom-16 -z-10 size-48 rounded-full bg-accent-500/40 blur-3xl"></div>
                @if ($pole)
                    <span class="{{ $pole['color'] === 'orange' ? 'icon-tile-accent' : 'icon-tile' }} !size-11"><x-icon :name="$pole['icon']" class="size-5" /></span>
                    <p class="mt-4 font-display text-lg font-semibold">{{ $pole['name'] }}</p>
                    <p class="mt-2 text-sm text-brand-100/70">{{ $pole['excerpt'] }}</p>
                    <a href="{{ $pole['url'] }}#devis" class="btn-accent mt-5 w-full">{{ $pole['cta_label'] }}</a>
                @else
                    <p class="font-display text-lg font-semibold">Besoin d'un coup de main ?</p>
                    <p class="mt-2 text-sm text-brand-100/70">Parlez-nous de votre projet : devis gratuit et sans engagement.</p>
                    <a href="{{ route('contact') }}#devis" class="btn-accent mt-5 w-full">Nous contacter</a>
                @endif
                <a href="{{ Site::whatsapp('Bonjour, je viens de lire votre article « '.$post->title.' ».') }}" target="_blank" rel="noopener" class="mt-3 flex items-center justify-center gap-2 text-sm text-brand-100/80 hover:text-white"><x-icon name="whatsapp" class="size-4" /> ou écrivez-nous sur WhatsApp</a>
            </div>
        </aside>
    </section>

    @if ($related->isNotEmpty())
        <section class="bg-slate-50 py-20 sm:py-24">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">À lire aussi</span>
                        <h2 class="section-title">Nos autres publications</h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="btn-outline">Toutes les publications <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-12 grid gap-x-8 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $r)
                        <x-post-card :post="$r" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts.site>
