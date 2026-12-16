@use('App\Support\Site')
@use('App\Support\Media')
@php
    $h = $site['home'];
    $featured = $projects->firstWhere('is_featured', true) ?? $projects->first();
    $clientLogos = collect($site['clients'] ?? [])->filter(fn ($c) => ! empty($c['logo']));
    $faqSchema = $faqs->isEmpty() ? [] : [[
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->all(),
    ]];
    $statIcons = ['clock', 'briefcase', 'academic', 'sparkles'];
    $poleList = array_values($poles);
    $rest = count($poleList) - 2;
@endphp
<x-layouts.site :schema="$faqSchema">

    {{-- ═══════════ HÉROS (clair, avec photos) ═══════════ --}}
    <section class="relative isolate overflow-hidden bg-gradient-to-b from-brand-50/70 via-white to-white">
        <div class="bg-dots absolute inset-0 -z-10 opacity-60 [mask-image:radial-gradient(ellipse_at_top_right,black,transparent_70%)]"></div>
        <div class="absolute -top-40 -right-32 -z-10 size-[34rem] rounded-full bg-accent-200/40 blur-[120px]"></div>
        <div class="absolute top-40 -left-40 -z-10 size-[30rem] rounded-full bg-brand-200/50 blur-[120px]"></div>

        <div class="container-page grid items-center gap-12 pt-10 pb-16 sm:pt-16 lg:grid-cols-[1.02fr_1fr] lg:gap-10 lg:pt-20 lg:pb-24">
            <div>
                @if ($h['hero_badge'])
                    <p class="inline-flex items-center gap-2.5 rounded-full border border-brand-100 bg-white px-4 py-2 text-sm font-medium text-brand-800 shadow-sm">
                        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-accent-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-accent-500"></span></span>
                        {{ $h['hero_badge'] }}
                    </p>
                @endif
                <h1 class="mt-6 text-[2.5rem] leading-[1.06] font-semibold text-ink sm:text-[3.4rem] lg:text-[3.9rem]">{{ Site::highlight($h['hero_title'], $h['hero_highlight']) }}</h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600 sm:text-xl">{{ $h['hero_lead'] }}</p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('contact') }}#devis" class="btn-accent !px-7 !py-4 text-base">{{ $h['hero_cta'] }} <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ Site::whatsapp('Bonjour Eden Performances, je souhaite des informations.') }}" target="_blank" rel="noopener" class="btn-outline !px-7 !py-4 text-base"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> Discuter sur WhatsApp</a>
                </div>

                <div class="mt-10 flex flex-col gap-5 border-t border-slate-200 pt-7 sm:flex-row sm:items-center sm:gap-8">
                    @if ($clientLogos->isNotEmpty())
                        <div class="flex items-center gap-4">
                            <div class="flex -space-x-3">
                                @foreach ($clientLogos->take(5) as $c)
                                    <img src="{{ Media::url($c['logo']) }}" alt="{{ $c['name'] }}" title="{{ $c['name'] }}" width="44" height="44" class="size-11 rounded-full border-2 border-white bg-white object-contain p-1 shadow">
                                @endforeach
                            </div>
                            <p class="text-sm leading-snug text-slate-500"><span class="block font-semibold text-ink">{{ $h['clients_title'] }}</span>{{ $h['clients_text'] }}</p>
                        </div>
                    @endif
                    @if (! empty($h['hero_points']))
                        <ul class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                            @foreach ($h['hero_points'] as $point)
                                <li class="flex items-center gap-2"><span class="flex size-5 items-center justify-center rounded-full bg-green-100 text-green-700"><x-icon name="check" class="size-3" /></span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- Composition photo --}}
            <div class="relative mx-auto w-full max-w-xl pb-10 sm:pb-14 lg:max-w-none lg:pl-8">
                <div class="absolute top-6 -right-4 -z-10 h-[85%] w-[80%] rounded-[2.5rem] bg-gradient-to-br from-brand-600 to-brand-900 sm:-right-6"></div>
                <div class="absolute -bottom-2 left-0 -z-10 size-32 rounded-[2rem] bg-accent-200/70 sm:size-40"></div>
                <div class="overflow-hidden rounded-[2rem] shadow-[0_40px_80px_-30px_rgb(6_17_49/0.5)] ring-8 ring-white">
                    <img {{ Media::img($h['hero_image'] ?: config('eden.settings.home.hero_image'), '(min-width: 1024px) 540px, 100vw', ['alt' => 'Une cliente souriante en rendez-vous de travail', 'fetchpriority' => 'high']) }} class="aspect-[5/4] w-full object-cover sm:aspect-[4/3.2]">
                </div>
                @if ($h['hero_image_2'])
                    <div class="absolute -bottom-2 -left-2 hidden w-[42%] overflow-hidden rounded-3xl shadow-2xl ring-[6px] ring-white sm:left-0 sm:block lg:-left-6">
                        <img {{ Media::img($h['hero_image_2'], '(min-width: 1024px) 260px, 45vw', ['alt' => 'Entrepreneuse au téléphone devant son ordinateur', 'loading' => 'lazy']) }} class="aspect-[4/3] w-full object-cover">
                    </div>
                @endif

                {{-- Cartes flottantes --}}
                @php $sat = $site['stats'][3] ?? null; @endphp
                <div class="animate-float absolute top-6 -left-3 hidden items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-slate-100 sm:flex lg:-left-10">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#25D366] text-white"><x-icon name="whatsapp" class="size-5" /></span>
                    <span><span class="block text-sm font-semibold text-ink">Nouvelle demande de devis</span><span class="block text-xs text-slate-500">via le site · à l'instant</span></span>
                </div>
                @if ($sat)
                    <div class="animate-float-slow absolute right-3 bottom-0 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-slate-100 sm:-right-2 sm:bottom-4">
                        <span class="flex gap-0.5 text-accent-500">@for ($i = 0; $i < 5; $i++)<x-icon name="star" class="size-4" />@endfor</span>
                        <span><span class="block font-display text-lg leading-none font-semibold text-ink">{{ $sat['value'] }}{{ Site::statSuffix($sat['suffix'] ?? '') }}</span><span class="block text-xs text-slate-500">{{ $sat['label'] }}</span></span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Chiffres clés --}}
        <div class="container-page pb-16 sm:pb-20">
            <div class="grid grid-cols-2 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_30px_60px_-35px_rgb(6_17_49/0.35)] lg:grid-cols-4">
                @foreach ($site['stats'] as $i => $s)
                    <div class="reveal flex flex-col items-start gap-4 border-slate-100 p-6 sm:flex-row sm:items-center sm:p-8 [&:nth-child(odd)]:border-r lg:border-r lg:last:border-r-0 [&:nth-child(-n+2)]:border-b lg:[&:nth-child(-n+2)]:border-b-0" style="--delay: {{ $i * 80 }}ms">
                        <span class="{{ $i % 2 ? 'icon-tile-accent' : 'icon-tile' }}"><x-icon :name="$statIcons[$i] ?? 'check'" class="size-6" /></span>
                        <p class="flex flex-col">
                            <span class="font-display text-3xl font-semibold text-ink sm:text-4xl">{{ $s['value'] }}<span class="text-accent-600">{{ Site::statSuffix($s['suffix'] ?? '') }}</span></span>
                            <span class="order-first text-sm text-slate-500 sm:order-last">{{ $s['label'] }}</span>
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════ POUR QUI ? (profils, avec photos) ═══════════ --}}
    @if (! empty($h['audience_items']) && filled($h['audience_title']))
        <section class="section !pt-4 sm:!pt-6">
            <div class="container-page">
                <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
                    <div>
                        <span class="eyebrow">{{ $h['audience_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $h['audience_title'] }}</h2>
                    </div>
                    <p class="section-lead lg:mt-0 lg:pb-1">{{ $h['audience_lead'] }}</p>
                </div>
                <div class="-mx-4 mt-12 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-4">
                    @foreach ($h['audience_items'] as $i => $a)
                        @php $target = $poles[$a['pole'] ?? ''] ?? null; @endphp
                        <a href="{{ $target['url'] ?? route('contact') }}" class="reveal group relative isolate flex aspect-[4/5] w-[78%] shrink-0 snap-start flex-col justify-end overflow-hidden rounded-3xl p-6 text-white shadow-lg sm:w-auto" style="--delay: {{ $i * 80 }}ms">
                            <img {{ Media::img($a['image'] ?? null, '(min-width: 1024px) 300px, (min-width: 640px) 50vw, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="absolute inset-0 -z-20 size-full object-cover transition duration-700 group-hover:scale-105">
                            <span class="absolute inset-0 -z-10 bg-gradient-to-t from-brand-950/95 via-brand-950/45 to-transparent"></span>
                            <span class="mb-auto inline-flex self-start rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-brand-800 backdrop-blur">{{ $target['short'] ?? 'Contact' }}</span>
                            <h3 class="text-xl font-semibold !text-white">{{ $a['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-white/85">{{ $a['text'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-accent-300">Voir la solution <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ PÔLES (cartes avec photo) ═══════════ --}}
    @if (count($poleList))
        <section class="section relative bg-slate-50">
            <div class="bg-grid-light mask-radial absolute inset-0 -z-10 opacity-70"></div>
            <div class="container-page">
                <div class="mx-auto max-w-3xl text-center">
                    <span class="eyebrow justify-center">{{ $h['services_eyebrow'] }}</span>
                    <h2 class="section-title">{{ Site::highlight($h['services_title'], $h['services_highlight'], 'text-gradient-blue') }}</h2>
                    <p class="section-lead mx-auto">{{ $h['services_lead'] }}</p>
                </div>

                <div @class(['mt-14 grid gap-7 md:grid-cols-2', 'lg:grid-cols-3' => count($poleList) >= 3])>
                    @foreach ($poleList as $i => $p)
                        @php $orange = $p['color'] === 'orange'; @endphp
                        <article class="card reveal group flex flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-[0_30px_60px_-30px_rgb(6_17_49/0.4)]" style="--delay: {{ $i * 100 }}ms">
                            <a href="{{ $p['url'] }}" class="relative block aspect-[16/10] overflow-hidden {{ $orange ? 'bg-gradient-to-br from-accent-500 to-accent-700' : 'bg-gradient-to-br from-brand-700 to-brand-950' }}" tabindex="-1" aria-hidden="true">
                                @if ($p['image_url'])
                                    <img {{ Media::img($p['image'], '(min-width: 1024px) 380px, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="size-full object-cover transition duration-700 group-hover:scale-105">
                                @elseif ($p['illustration'])
                                    <x-illustration :name="$p['illustration']" :bg="false" class="size-full p-6" />
                                @endif
                                <span class="absolute inset-0 bg-gradient-to-t from-brand-950/40 to-transparent"></span>
                            </a>
                            <div class="relative flex flex-1 flex-col p-7 pt-10">
                                <span class="{{ $orange ? 'icon-tile-accent' : 'icon-tile' }} absolute -top-7 left-7 !size-14 shadow-lg ring-4 ring-white"><x-icon :name="$p['icon']" class="size-6" /></span>
                                <h3 class="text-xl font-semibold sm:text-2xl"><a href="{{ $p['url'] }}" class="hover:text-brand-700">{{ $p['name'] }}</a></h3>
                                <p class="mt-2 leading-relaxed">{{ $p['excerpt'] }}</p>
                                <ul class="mt-5 space-y-2.5">
                                    @foreach (array_slice($p['offers'], 0, 3) as $offer)
                                        <li class="flex items-start gap-2.5 text-[15px] text-slate-700"><span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full {{ $orange ? 'bg-accent-100 text-accent-600' : 'bg-brand-50 text-brand-700' }}"><x-icon name="check" class="size-3" /></span>{{ $offer['title'] }}</li>
                                    @endforeach
                                </ul>
                                <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-5 mt-7">
                                    <a href="{{ $p['url'] }}" class="inline-flex items-center gap-2 font-semibold {{ $orange ? 'text-accent-600' : 'text-brand-700' }}">Découvrir <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></a>
                                    <a href="{{ $p['url'] }}#devis" class="rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-brand-950 hover:text-white">Devis gratuit</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ RÉALISATION PHARE ═══════════ --}}
    @if ($featured)
        <section class="relative isolate overflow-hidden bg-white py-20 sm:py-28">
            <div class="container-page grid items-center gap-14 lg:grid-cols-[1fr_1.15fr]">
                <div class="reveal">
                    <span class="eyebrow">Étude de cas</span>
                    @php([$featMain, $featSub] = \App\Support\Site::splitTitle($featured->title))
                    <h2 class="section-title text-balance">
                        {{ $featMain }}
                        @if ($featSub)
                            <span class="mt-2 block text-[0.55em] leading-snug font-medium tracking-normal text-pretty text-slate-500"><span class="sr-only"> : </span>{{ $featSub }}</span>
                        @endif
                    </h2>
                    <p class="section-lead">{{ \App\Support\Site::fr($featured->summary) }}</p>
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
                        @if ($featured->cover)
                            <img {{ Media::img($featured->cover, '(min-width: 1024px) 560px, 100vw', ['alt' => 'Aperçu : '.$featured->title, 'loading' => 'lazy']) }} class="w-full">
                        @else
                            <x-illustration name="school" class="w-full" />
                        @endif
                    </x-browser-frame>
                    @if ($featured->cover_mobile)
                        <x-browser-frame class="absolute right-4 -bottom-2 w-[55%] shadow-[0_30px_60px_-20px_rgb(6_17_49/0.5)] sm:-right-6">
                            <img {{ Media::img($featured->cover_mobile, '(min-width: 1024px) 300px, 50vw', ['alt' => 'Autre écran : '.$featured->title, 'loading' => 'lazy']) }} class="w-full">
                        </x-browser-frame>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ POURQUOI NOUS ═══════════ --}}
    <section class="section overflow-hidden bg-slate-50">
        <div class="container-page grid items-center gap-16 lg:grid-cols-2 lg:gap-20">
            <div class="reveal relative order-2 lg:order-1">
                <div class="absolute -top-6 -left-6 -z-10 size-40 rounded-[2rem] bg-accent-100 sm:-top-8 sm:-left-8"></div>
                <div class="bg-dots absolute -right-6 -bottom-8 -z-10 size-48"></div>
                <div class="relative overflow-hidden rounded-[2rem] shadow-[0_40px_80px_-30px_rgb(6_17_49/0.45)]">
                    @if ($h['why_image'])
                        <img {{ Media::img($h['why_image'], '(min-width: 1024px) 560px, 100vw', ['alt' => "L'équipe Eden Performances au travail", 'loading' => 'lazy']) }} class="aspect-[4/3.4] w-full object-cover">
                    @else
                        <div class="aspect-[4/3.4] w-full bg-gradient-to-br from-brand-700 to-brand-950"></div>
                    @endif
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
                @if ($h['why_badge'])
                    <div class="absolute -top-5 -right-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-xl sm:-right-8">
                        <span class="icon-tile-accent !size-11"><x-icon name="map" class="size-5" /></span>
                        <span><span class="block font-display font-semibold text-ink">{{ $h['why_badge'] }}</span><span class="text-sm text-slate-500">{{ $site['address'] }}</span></span>
                    </div>
                @endif
            </div>
            <div class="order-1 lg:order-2">
                <span class="eyebrow">{{ $h['why_eyebrow'] }}</span>
                <h2 class="section-title">{{ $h['why_title'] }}</h2>
                <p class="section-lead">{{ $h['why_lead'] }}</p>
                <div class="mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2">
                    @foreach ($h['why_items'] as $i => $item)
                        <div class="reveal flex gap-4" style="--delay: {{ $i * 80 }}ms">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon :name="$item['icon'] ?? 'check'" class="size-6" /></span>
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

    {{-- ═══════════ MÉTHODE ═══════════ --}}
    @if (! empty($h['method_steps']))
        <section class="section relative isolate overflow-hidden bg-brand-950">
            <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
            <div class="absolute top-0 left-1/2 -z-10 size-[36rem] -translate-x-1/2 rounded-full bg-brand-600/30 blur-[140px]"></div>
            <div class="container-page">
                <div class="mx-auto max-w-2xl text-center">
                    <span class="eyebrow !text-accent-400">{{ $h['method_eyebrow'] }}</span>
                    <h2 class="section-title !text-white">{{ $h['method_title'] }}</h2>
                    <p class="mt-5 text-lg text-brand-100/70">{{ $h['method_lead'] }}</p>
                </div>
                <ol @class(['relative mt-16 grid gap-12 sm:grid-cols-2 lg:gap-6', 'lg:grid-cols-4' => count($h['method_steps']) >= 4, 'lg:grid-cols-3' => count($h['method_steps']) === 3])>
                    <li class="absolute top-7 right-[12%] left-[12%] hidden h-px bg-gradient-to-r from-accent-500/0 via-accent-500/60 to-accent-500/0 lg:block" aria-hidden="true"></li>
                    @foreach ($h['method_steps'] as $i => $step)
                        <li class="reveal relative text-center" style="--delay: {{ $i * 100 }}ms">
                            <span class="relative mx-auto flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400 to-accent-600 text-white shadow-lg shadow-accent-500/30 ring-8 ring-brand-950">
                                <x-icon :name="$step['icon'] ?? 'check'" class="size-6" />
                                <span class="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-white font-display text-xs font-bold text-brand-800">{{ $i + 1 }}</span>
                            </span>
                            <h3 class="mt-6 text-xl font-semibold !text-white">{{ $step['title'] }}</h3>
                            <p class="mx-auto mt-2 max-w-xs text-[15px] leading-relaxed text-brand-100/70">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- ═══════════ TÉMOIGNAGES ═══════════ --}}
    @if ($testimonials->isNotEmpty())
        <section class="section">
            <div class="container-page grid gap-12 lg:grid-cols-[1fr_2fr] lg:gap-16">
                <div>
                    <span class="eyebrow">{{ $h['testimonials_eyebrow'] }}</span>
                    <h2 class="section-title">{{ $h['testimonials_title'] }}</h2>
                    <p class="section-lead">{{ $h['testimonials_lead'] }}</p>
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

    {{-- ═══════════ DERNIÈRES PUBLICATIONS ═══════════ --}}
    @if ($posts->isNotEmpty())
        <section class="section">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">Publications</span>
                        <h2 class="section-title">{{ $site['blog_page']['home_title'] }}</h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="btn-outline">Toutes les publications <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-12 grid gap-x-8 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)
                        <x-post-card :post="$post" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════ FAQ ═══════════ --}}
    @if ($faqs->isNotEmpty())
        <section @class(['section', 'bg-slate-50' => $posts->isNotEmpty()])>
            <div class="container-page grid gap-12 lg:grid-cols-[1fr_1.5fr] lg:gap-16">
                <div>
                    <span class="eyebrow">Questions fréquentes</span>
                    <h2 class="section-title">{{ $h['faq_title'] }}</h2>
                    <p class="section-lead">{{ $h['faq_lead'] }}</p>
                    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn-whatsapp mt-8"><x-icon name="whatsapp" /> Poser ma question</a>
                </div>
                <x-faq :faqs="$faqs" />
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts.site>
