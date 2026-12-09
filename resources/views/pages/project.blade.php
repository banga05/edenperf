@php
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $project->title,
        'description' => $project->summary,
        'creator' => ['@id' => url('/').'#organisation'],
        'image' => $project->cover ? \App\Support\Media::url($project->cover) : null,
        'url' => url()->current(),
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Réalisations', 'item' => route('projects')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $project->title, 'item' => url()->current()],
        ],
    ]];
@endphp
<x-layouts.site :title="$project->meta_title ?: $project->title" :description="$project->meta_description ?: $project->summary" :image="$project->cover ? \App\Support\Media::url($project->cover) : null" :schema="$schema">
    <div class="relative">
        <x-page-hero eyebrow="Étude de cas" :title="$project->title" :lead="$project->summary" :crumbs="[['label' => 'Réalisations', 'url' => route('projects')], ['label' => $project->client ?? $project->title]]">
            <div class="mt-8 flex flex-wrap gap-2">
                @foreach ($project->tags ?? [] as $tag)
                    <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-brand-100">{{ $tag }}</span>
                @endforeach
            </div>
            <div class="pb-24 sm:pb-36"></div>
        </x-page-hero>

        <div class="container-page relative z-10 -mt-24 sm:-mt-36">
            <x-browser-frame :url="$project->url" class="shadow-[0_50px_100px_-40px_rgb(6_17_49/0.6)]">
                @if ($project->cover)
                    <img src="{{ \App\Support\Media::url($project->cover) }}" alt="Aperçu : {{ $project->title }}" width="1400" height="665" class="w-full">
                @else
                    <x-illustration name="school" class="w-full" />
                @endif
            </x-browser-frame>
        </div>
    </div>

    <section class="container-page grid gap-14 py-16 sm:py-24 lg:grid-cols-[1.6fr_1fr]">
        <article class="prose-eden">{!! $project->bodyHtml() !!}</article>
        <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
            <div class="card p-7">
                <dl class="space-y-4 text-sm">
                    @if ($project->client)<div><dt class="text-slate-500">Client</dt><dd class="mt-0.5 font-display text-lg font-semibold text-ink">{{ $project->client }}</dd></div>@endif
                    @if ($project->year)<div><dt class="text-slate-500">Année</dt><dd class="mt-0.5 font-semibold text-ink">{{ $project->year }}</dd></div>@endif
                    @if ($project->url)<div><dt class="text-slate-500">Site</dt><dd class="mt-0.5"><a href="{{ $project->url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-brand-700">{{ preg_replace('#^https?://#', '', $project->url) }} <x-icon name="external" class="size-4" /></a></dd></div>@endif
                </dl>
                @if ($project->features)
                    <h2 class="mt-7 border-t border-slate-100 pt-6 text-lg font-semibold">Fonctionnalités livrées</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($project->features as $feature)
                            <li class="flex gap-3"><span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white"><x-icon name="check" class="size-3" /></span><span class="text-slate-700">{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if ($project->cover_mobile)
                <x-browser-frame class="shadow-xl">
                    <img src="{{ \App\Support\Media::url($project->cover_mobile) }}" alt="Autre écran : {{ $project->title }}" loading="lazy" class="w-full">
                </x-browser-frame>
            @endif
            <div class="relative isolate overflow-hidden rounded-3xl bg-brand-950 p-7 text-white">
                <div class="absolute -right-10 -bottom-16 -z-10 size-48 rounded-full bg-accent-500/40 blur-3xl"></div>
                <p class="font-display text-xl font-semibold">Un projet similaire ?</p>
                <p class="mt-2 text-sm text-brand-100/70">Parlez-nous de votre activité : devis gratuit et sans engagement.</p>
                <a href="{{ (\App\Support\Poles::published()[$project->pole]['url'] ?? route('contact')).'#devis' }}" class="btn-accent mt-6 w-full">Demander un devis <x-icon name="arrow-right" class="size-4" /></a>
            </div>
        </aside>
    </section>

    @if ($others->isNotEmpty())
        <section class="bg-slate-50 py-20 sm:py-24">
            <div class="container-page">
                <span class="eyebrow">Portfolio</span>
                <h2 class="section-title">Autres réalisations</h2>
                <div class="mt-12 grid gap-8 md:grid-cols-2">
                    @foreach ($others as $other)
                        <x-project-card :project="$other" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts.site>
