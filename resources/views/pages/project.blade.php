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
                    <img {{ \App\Support\Media::img($project->cover, '(min-width: 1280px) 1150px, 100vw', ['alt' => 'Aperçu : '.$project->title, 'fetchpriority' => 'high']) }} class="w-full">
                @else
                    <x-illustration name="school" class="w-full" />
                @endif
            </x-browser-frame>

            @if ($project->stats)
                <dl @class(['mx-auto mt-8 grid max-w-5xl gap-3 sm:gap-4', 'grid-cols-2' => count($project->stats) > 1, 'lg:grid-cols-4' => count($project->stats) === 4, 'lg:grid-cols-3' => count($project->stats) === 3])>
                    @foreach ($project->stats as $stat)
                        <div class="card flex flex-col items-center justify-center px-4 py-5 text-center sm:py-6">
                            <dt class="order-2 mt-1 text-sm leading-snug text-slate-500">{{ $stat['label'] }}</dt>
                            <dd class="order-1 font-display text-3xl font-bold text-brand-700 sm:text-4xl">{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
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
                    <img {{ \App\Support\Media::img($project->cover_mobile, '(min-width: 1024px) 420px, 100vw', ['alt' => 'Autre écran : '.$project->title, 'loading' => 'lazy']) }} class="w-full">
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

    @if ($project->gallery)
        @php
            $desktop = collect($project->gallery)->where('kind', '!=', 'telephone');
            $phones = collect($project->gallery)->where('kind', 'telephone');
        @endphp
        <section class="border-t border-slate-100 bg-gradient-to-b from-white to-slate-50 py-16 sm:py-24">
            <div class="container-page">
                <span class="eyebrow">En images</span>
                <h2 class="section-title">Le système en images</h2>
                @if ($desktop->isNotEmpty())
                    <div class="mt-10 grid gap-8 md:grid-cols-2">
                        @foreach ($desktop as $shot)
                            <figure>
                                <a href="{{ \App\Support\Media::url($shot['image']) }}" target="_blank" class="block transition hover:-translate-y-1">
                                    <x-browser-frame class="shadow-[0_30px_60px_-30px_rgb(6_17_49/0.45)]">
                                        <img {{ \App\Support\Media::img($shot['image'], '(min-width: 768px) 580px, 100vw', ['alt' => $shot['caption'] ?: 'Capture : '.$project->title, 'loading' => 'lazy']) }} class="w-full">
                                    </x-browser-frame>
                                </a>
                                @if ($shot['caption'])<figcaption class="mt-3 text-sm leading-relaxed text-slate-600">{{ $shot['caption'] }}</figcaption>@endif
                            </figure>
                        @endforeach
                    </div>
                @endif
                @if ($phones->isNotEmpty())
                    <div class="mt-12 flex flex-wrap justify-center gap-6 sm:gap-10">
                        @foreach ($phones as $shot)
                            <figure class="w-[calc(50%-0.75rem)] max-w-[15rem]">
                                <a href="{{ \App\Support\Media::url($shot['image']) }}" target="_blank" class="block overflow-hidden rounded-[2rem] border-[6px] border-brand-950 bg-brand-950 shadow-[0_30px_60px_-30px_rgb(6_17_49/0.55)] transition hover:-translate-y-1">
                                    <img {{ \App\Support\Media::img($shot['image'], '240px', ['alt' => $shot['caption'] ?: 'Capture téléphone : '.$project->title, 'loading' => 'lazy']) }} class="w-full rounded-[1.5rem]">
                                </a>
                                @if ($shot['caption'])<figcaption class="mt-3 text-center text-sm leading-relaxed text-slate-600">{{ $shot['caption'] }}</figcaption>@endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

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
