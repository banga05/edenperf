@use('App\Support\Site')
@php
    $featured = $projects->firstWhere('is_featured', true) ?? $projects->first();
    $clientLogos = collect($site['clients'] ?? []);
    $faqSchema = $faqs->isEmpty() ? [] : [[
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->all(),
    ]];
    $statIcons = ['clock', 'briefcase', 'academic', 'sparkles'];
@endphp
<x-layouts.site :schema="$faqSchema">

    {{-- ═══════════ HÉROS ═══════════ --}}
    <section class="relative isolate overflow-hidden bg-brand-950 pb-28 sm:pb-36">
        <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
        <div class="absolute -top-48 -left-40 -z-10 size-[38rem] rounded-full bg-brand-600/45 blur-[130px]"></div>
        <div class="absolute top-1/3 -right-40 -z-10 size-[32rem] rounded-full bg-accent-500/25 blur-[130px]"></div>

        <div class="container-page grid items-center gap-14 pt-14 sm:pt-20 lg:grid-cols-[1.05fr_1fr] lg:gap-8 lg:pt-24">
            <div>
                <p class="eyebrow-pill"><span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-accent-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-accent-400"></span></span> Agence digitale & centre de formation à Dakar</p>
                <h1 class="mt-7 text-[2.6rem] leading-[1.04] font-semibold !text-white sm:text-6xl lg:text-[4.1rem]">
                    Des outils numériques qui font <span class="text-gradient">grandir</span> votre entreprise.
                </h1>
                <p class="mt-7 max-w-xl text-lg leading-relaxed text-brand-100/80 sm:text-xl">
                    Sites et applications web sur mesure, formations informatiques et tableaux de bord Excel :
                    nous équipons les PME sénégalaises pour vendre plus, gérer mieux et décider vite.
                </p>
                <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('contact') }}#devis" class="btn-accent !px-7 !py-4 text-base">Demander un devis gratuit <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('projects') }}" class="btn-ghost-light !px-7 !py-4 text-base">Voir nos réalisations</a>
                </div>

                <div class="mt-12 flex flex-col gap-5 border-t border-white/10 pt-8 sm:flex-row sm:items-center sm:gap-8">
                    @if ($clientLogos->isNotEmpty())
                        <div class="flex items-center gap-4">
                            <div class="flex -space-x-3">
                                @foreach ($clientLogos as $c)
                                    <img src="{{ asset($c['logo']) }}" alt="{{ $c['name'] }}" title="{{ $c['name'] }}" width="44" height="44" class="size-11 rounded-full border-2 border-brand-950 bg-white object-contain p-1">
                                @endforeach
                            </div>
                            <p class="text-sm leading-snug text-brand-100/80"><span class="block font-semibold text-white">Ils nous font confiance</span>Entreprises, écoles, restaurants…</p>
                        </div>
                    @endif
                    <ul class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-100/80">
                        @foreach (['Devis gratuit', 'Réponse sous 24 h'] as $point)
                            <li class="flex items-center gap-2"><span class="flex size-5 items-center justify-center rounded-full bg-accent-500/20 text-accent-300"><x-icon name="check" class="size-3" /></span>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Composition visuelle --}}
            <div class="relative mx-auto w-full max-w-xl lg:max-w-none">
                <div class="absolute inset-8 -z-10 rounded-full bg-brand-500/30 blur-3xl"></div>
                <x-illustration name="hero" :bg="false" class="w-full drop-shadow-2xl" />

                <div class="glass animate-float absolute top-2 -left-2 hidden rounded-2xl px-4 py-3 sm:block lg:-left-10">
                    <p class="text-xs text-brand-100/70">Chiffre d'affaires</p>
                    <p class="mt-0.5 flex items-center gap-2 font-display text-xl font-semibold text-white">+18 % <svg viewBox="0 0 60 20" class="h-5 w-14" fill="none" aria-hidden="true"><path d="M1 17 L12 12 L22 14 L34 6 L46 8 L59 2" stroke="#fca271" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></p>
                </div>
                <div class="glass animate-float-slow absolute -right-2 bottom-24 hidden items-center gap-3 rounded-2xl px-4 py-3 sm:flex lg:-right-6">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#25D366] text-white"><x-icon name="whatsapp" class="size-5" /></span>
                    <span><span class="block text-sm font-semibold text-white">Commande reçue</span><span class="block text-xs text-brand-100/70">via WhatsApp · à l'instant</span></span>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════ CHIFFRES CLÉS (carte superposée) ═══════════ --}}
    <section class="relative z-10 -mt-20 sm:-mt-24">
        <div class="container-page">
            <dl class="grid grid-cols-2 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_30px_60px_-30px_rgb(6_17_49/0.35)] lg:grid-cols-4">
                @foreach ($site['stats'] as $i => $stat)
                    <div class="reveal flex flex-col items-start gap-4 border-slate-100 p-6 sm:flex-row sm:items-center sm:p-8 [&:nth-child(odd)]:border-r lg:border-r lg:last:border-r-0 [&:nth-child(-n+2)]:border-b lg:[&:nth-child(-n+2)]:border-b-0" style="--delay: {{ $i * 80 }}ms">
                        <span class="{{ $i % 2 ? 'icon-tile-accent' : 'icon-tile' }}"><x-icon :name="$statIcons[$i] ?? 'check'" class="size-6" /></span>
                        <span class="flex flex-col">
                            <dd class="font-display text-3xl font-semibold text-ink sm:text-4xl">{{ $stat['value'] }}<span class="text-accent-500">{{ $stat['suffix'] }}</span></dd>
                            <dt class="order-first text-sm text-slate-500 sm:order-last">{{ $stat['label'] }}</dt>
                        </span>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ═══════════ SERVICES (mosaïque) ═══════════ --}}
    <section class="section relative">
        <div class="bg-dots absolute inset-x-0 top-0 -z-10 h-96 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
        <div class="container-page">
            <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
                <div>
                    <span class="eyebrow">Nos expertises</span>
                    <h2 class="section-title">Trois pôles, un seul partenaire pour <span class="text-gradient-blue">digitaliser</span> votre activité</h2>
                </div>
                <p class="section-lead lg:mt-0 lg:pb-1">Nous vous équipons, nous formons vos équipes et nous vous aidons à piloter vos chiffres. Le tout avec un interlocuteur unique, à Dakar.</p>
            </div>

            <div class="mt-14 grid gap-6 lg:grid-cols-12">
                @isset($poles['web'])
                    @php $p = $poles['web']; @endphp
                    <a href="{{ route('pole.web') }}" class="card card-hover reveal group relative isolate flex flex-col overflow-hidden bg-gradient-to-br from-brand-50 via-white to-white p-8 sm:p-10 lg:col-span-7">
                        <span class="icon-tile"><x-icon :name="$p['icon']" class="size-6" /></span>
                        <h3 class="mt-6 text-2xl font-semibold sm:text-[1.75rem]">{{ $p['name'] }}</h3>
                        <p class="mt-3 max-w-md leading-relaxed">{{ $p['excerpt'] }}</p>
                        <ul class="mt-6 flex flex-wrap gap-2">
                            @foreach (array_slice($p['offers'], 0, 4) as $offer)
                                <li class="rounded-full border border-brand-100 bg-white px-3 py-1.5 text-xs font-medium text-brand-800">{{ $offer['title'] }}</li>
                            @endforeach
                        </ul>
                        <span class="mt-8 inline-flex items-center gap-2 font-semibold text-brand-700">Découvrir l'offre <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        @if ($featured?->cover)
                            <div class="pointer-events-none mt-8 -mr-10 -mb-12 ml-8 sm:ml-24">
                                <x-browser-frame :url="$featured->url" class="shadow-2xl shadow-brand-900/20 transition duration-500 group-hover:-translate-y-2">
                                    <img src="{{ \App\Support\Media::url($featured->cover) }}" alt="" loading="lazy" class="aspect-[16/8] w-full object-cover object-top">
                                </x-browser-frame>
                            </div>
                        @endif
                    </a>
                @endisset

                @isset($poles['formations'])
                    @php $p = $poles['formations']; @endphp
                    <a href="{{ route('pole.formations') }}" class="card card-hover reveal group relative isolate flex flex-col overflow-hidden bg-gradient-to-br from-accent-50 via-white to-white p-8 sm:p-10 lg:col-span-5" style="--delay: 100ms">
                        <span class="icon-tile-accent"><x-icon :name="$p['icon']" class="size-6" /></span>
                        <h3 class="mt-6 text-2xl font-semibold sm:text-[1.75rem]">{{ $p['name'] }}</h3>
                        <p class="mt-3 leading-relaxed">{{ $p['excerpt'] }}</p>
                        <span class="mt-8 inline-flex items-center gap-2 font-semibold text-accent-600">Voir les formations <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        <div class="relative mt-auto -mx-8 -mb-8 pt-8 sm:-mx-10 sm:-mb-10">
                            <img src="{{ asset('images/photos/formations.jpg') }}" alt="Formatrice accompagnant un apprenant" width="1400" height="933" loading="lazy" class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-105">
                            <div class="absolute inset-x-0 top-8 h-16 bg-gradient-to-b from-white/60 to-transparent"></div>
                        </div>
                    </a>
                @endisset

                @isset($poles['dashboards'])
                    @php $p = $poles['dashboards']; @endphp
                    <a href="{{ route('pole.dashboards') }}" class="card card-hover reveal group relative isolate grid items-center gap-8 overflow-hidden !border-brand-900 bg-brand-950 p-8 sm:p-10 lg:col-span-12 lg:grid-cols-2">
                        <div class="bg-grid absolute inset-0 -z-10 opacity-60"></div>
                        <div class="absolute -right-20 -bottom-32 -z-10 size-96 rounded-full bg-accent-500/25 blur-[100px]"></div>
                        <div>
                            <span class="flex size-12 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-white"><x-icon :name="$p['icon']" class="size-6" /></span>
                            <h3 class="mt-6 text-2xl font-semibold !text-white sm:text-[1.75rem]">{{ $p['name'] }}</h3>
                            <p class="mt-3 max-w-lg leading-relaxed text-brand-100/80">{{ $p['excerpt'] }}</p>
                            <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                                @foreach (array_slice($p['offers'], 0, 4) as $offer)
                                    <li class="flex items-center gap-2.5 text-sm text-white"><span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-accent-500"><x-icon name="check" class="size-3" /></span>{{ $offer['title'] }}</li>
                                @endforeach
                            </ul>
                            <span class="mt-8 inline-flex items-center gap-2 font-semibold text-accent-300">Demander mon tableau de bord <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        </div>
                        <x-illustration name="dashboards" :bg="false" class="w-full transition duration-500 group-hover:-translate-y-2 lg:-my-6" />
                    </a>
                @endisset
            </div>
        </div>
    </section>

    {{-- ═══════════ RÉALISATION PHARE ═══════════ --}}
    @if ($featured)
        <section class="relative isolate overflow-hidden bg-slate-50 py-20 sm:py-28">
            <div class="bg-grid-light mask-radial absolute inset-0 -z-10"></div>
            <div class="container-page grid items-center gap-14 lg:grid-cols-[1fr_1.15fr]">
                <div class="reveal">
                    <span class="eyebrow">Étude de cas</span>
                    <h2 class="section-title">{{ $featured->title }}</h2>
                    <p class="section-lead">{{ $featured->summary }}</p>
                    @if ($featured->features)
                        <ul class="mt-8 grid gap-x-6 gap-y-3.5 sm:grid-cols-2">
                            @foreach ($featured->features as $feature)
                                <li class="flex gap-3 text-[15px] text-slate-700"><span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white"><x-icon name="check" class="size-3" /></span>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('projects.show', $featured) }}" class="btn-primary !px-6 !py-3.5">Lire l'étude de cas <x-icon name="arrow-right" class="size-4" /></a>
                        @if ($featured->url)
                            <a href="{{ $featured->url }}" target="_blank" rel="noopener" class="btn-outline !px-6 !py-3.5">Voir le site en ligne <x-icon name="external" class="size-4" /></a>
                        @endif
                    </div>
                </div>
                <div class="reveal relative pb-10 sm:pb-16" style="--delay: 120ms">
                    <div class="absolute -inset-6 -z-10 rounded-[3rem] bg-gradient-to-tr from-brand-200/70 via-transparent to-accent-200/70 blur-2xl"></div>
                    <x-browser-frame :url="$featured->url" class="shadow-[0_40px_80px_-30px_rgb(6_17_49/0.45)]">
                        <img src="{{ \App\Support\Media::url($featured->cover) }}" alt="Page d'accueil du site {{ $featured->client }}" width="1400" height="665" loading="lazy" class="w-full">
                    </x-browser-frame>
                    @if ($featured->cover_mobile)
                        <x-browser-frame class="absolute right-4 -bottom-2 w-[55%] shadow-[0_30px_60px_-20px_rgb(6_17_49/0.5)] sm:-right-6">
                            <img src="{{ \App\Support\Media::url($featured->cover_mobile) }}" alt="Menu en ligne du site {{ $featured->client }}" loading="lazy" class="w-full">
                        </x-browser-frame>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ POURQUOI NOUS ═══════════ --}}
    <section class="section">
        <div class="container-page grid items-center gap-16 lg:grid-cols-2 lg:gap-20">
            <div class="reveal relative order-2 lg:order-1">
                <div class="absolute -top-6 -left-6 -z-10 size-40 rounded-[2rem] bg-accent-100 sm:-top-8 sm:-left-8"></div>
                <div class="bg-dots absolute -right-6 -bottom-8 -z-10 size-48"></div>
                <div class="relative overflow-hidden rounded-[2rem] shadow-[0_40px_80px_-30px_rgb(6_17_49/0.45)]">
                    <img src="{{ asset('images/photos/equipe.jpg') }}" alt="Équipe au travail autour d'un ordinateur portable" width="1400" height="933" loading="lazy" class="aspect-[4/3.4] w-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-brand-950/90 via-brand-950/50 to-transparent p-7 pt-24 sm:p-9 sm:pt-28">
                        <div class="flex items-center gap-4">
                            <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" width="48" height="48" class="size-12 rounded-xl bg-white p-1.5">
                            <div>
                                <p class="font-display text-xl font-semibold text-white">« {{ $site['slogan'] }} »</p>
                                <p class="text-sm text-brand-100/80">Notre engagement depuis {{ $site['founded_year'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -top-5 -right-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-xl sm:-right-8">
                    <span class="icon-tile-accent !size-11"><x-icon name="map" class="size-5" /></span>
                    <span><span class="block font-display font-semibold text-ink">Basés à Dakar</span><span class="text-sm text-slate-500">{{ $site['address'] }}</span></span>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <span class="eyebrow">Pourquoi Eden Performances</span>
                <h2 class="section-title">Un partenaire proche, exigeant et à votre écoute</h2>
                <p class="section-lead">À l'ère du numérique, digitaliser son activité est indispensable pour grandir. Nous proposons des solutions de qualité, accessibles et pensées pour la réalité des entreprises sénégalaises.</p>
                <div class="mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2">
                    @foreach ([
                        ['icon' => 'users', 'title' => 'Accessibilité', 'text' => 'Des services clairs, faciles à utiliser, et une réponse dans la journée.'],
                        ['icon' => 'shield', 'title' => 'Qualité', 'text' => 'Un vrai rapport qualité/prix et un travail soigné, testé avant livraison.'],
                        ['icon' => 'bolt', 'title' => 'Performance', 'text' => 'Des outils rapides et sécurisés, même sur un petit téléphone.'],
                        ['icon' => 'chat', 'title' => 'Accompagnement', 'text' => 'Formation, maintenance et réponses rapides sur WhatsApp.'],
                    ] as $i => $item)
                        <div class="reveal flex gap-4" style="--delay: {{ $i * 80 }}ms">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon :name="$item['icon']" class="size-6" /></span>
                            <div>
                                <h3 class="text-lg font-semibold">{{ $item['title'] }}</h3>
                                <p class="mt-1.5 text-[15px] leading-relaxed">{{ $item['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════ MÉTHODE (frise) ═══════════ --}}
    <section class="section relative isolate overflow-hidden bg-brand-950">
        <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
        <div class="absolute top-0 left-1/2 -z-10 size-[36rem] -translate-x-1/2 rounded-full bg-brand-600/30 blur-[140px]"></div>
        <div class="container-page">
            <div class="mx-auto max-w-2xl text-center">
                <span class="eyebrow !text-accent-400">Notre méthode</span>
                <h2 class="section-title !text-white">Simple, transparent, efficace</h2>
                <p class="mt-5 text-lg text-brand-100/70">De la première discussion au suivi après livraison, vous savez toujours où en est votre projet.</p>
            </div>
            <ol class="relative mt-16 grid gap-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                <li class="absolute top-7 right-[12%] left-[12%] hidden h-px bg-gradient-to-r from-accent-500/0 via-accent-500/60 to-accent-500/0 lg:block" aria-hidden="true"></li>
                @foreach ([
                    ['chat', 'Écoute', 'Un échange (sur place, par téléphone ou WhatsApp) pour comprendre votre activité et vos objectifs.'],
                    ['layout', 'Proposition', 'Un devis clair et détaillé, sans frais cachés. Vous décidez en toute liberté.'],
                    ['code', 'Réalisation', 'Nous avançons par étapes, avec vos retours à chaque livraison.'],
                    ['shield', 'Suivi', 'Formation, maintenance et évolutions : nous restons à vos côtés.'],
                ] as $i => [$icon, $title, $text])
                    <li class="reveal relative text-center" style="--delay: {{ $i * 100 }}ms">
                        <span class="relative mx-auto flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400 to-accent-600 text-white shadow-lg shadow-accent-500/30 ring-8 ring-brand-950">
                            <x-icon :name="$icon" class="size-6" />
                            <span class="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-white font-display text-xs font-bold text-brand-800">{{ $i + 1 }}</span>
                        </span>
                        <h3 class="mt-6 text-xl font-semibold !text-white">{{ $title }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-[15px] leading-relaxed text-brand-100/70">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ═══════════ TÉMOIGNAGES ═══════════ --}}
    @if ($testimonials->isNotEmpty())
        <section class="section">
            <div class="container-page grid gap-12 lg:grid-cols-[1fr_2fr] lg:gap-16">
                <div>
                    <span class="eyebrow">Témoignages</span>
                    <h2 class="section-title">Ce que disent nos clients</h2>
                    <p class="section-lead">Des entreprises, des écoles et des particuliers qui ont choisi Eden Performances.</p>
                    <a href="{{ route('projects') }}" class="btn-outline mt-8">Voir nos réalisations <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <x-testimonials :testimonials="$testimonials" :columns="2" />
            </div>
        </section>
    @endif

    {{-- ═══════════ AUTRES RÉALISATIONS ═══════════ --}}
    @if ($projects->count() > 1)
        <section class="section bg-slate-50">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">Portfolio</span>
                        <h2 class="section-title">Nos dernières réalisations</h2>
                    </div>
                    <a href="{{ route('projects') }}" class="btn-outline">Toutes les réalisations <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div @class(['mt-12 grid gap-8 md:grid-cols-2', 'lg:grid-cols-3' => $projects->count() >= 3])>
                    @foreach ($projects as $project)
                        <x-project-card :project="$project" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ FAQ ═══════════ --}}
    @if ($faqs->isNotEmpty())
        <section class="section">
            <div class="container-page grid gap-12 lg:grid-cols-[1fr_1.5fr] lg:gap-16">
                <div>
                    <span class="eyebrow">Questions fréquentes</span>
                    <h2 class="section-title">Vous avez des questions ?</h2>
                    <p class="section-lead">Et si la vôtre n'y est pas, écrivez-nous : nous répondons vite.</p>
                    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn-whatsapp mt-8"><x-icon name="whatsapp" /> Poser ma question</a>
                </div>
                <x-faq :faqs="$faqs" />
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts.site>
