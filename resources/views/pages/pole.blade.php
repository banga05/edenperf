@use('App\Support\Site')
@php
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $pole['name'],
        'description' => $pole['meta_description'],
        'provider' => ['@id' => url('/').'#organisation'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Sénégal'],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => $pole['name'],
            'itemListElement' => array_map(fn ($o) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $o['title'], 'description' => $o['text']]], $pole['offers']),
        ],
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $pole['name'], 'item' => url()->current()],
        ],
    ]];
    if ($faqs->isNotEmpty()) {
        $schema[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->all(),
        ];
    }
    $waText = 'Bonjour Eden Performances, je souhaite des informations sur : '.$pole['name'].'.';
@endphp
<x-layouts.site :title="$pole['meta_title']" :description="$pole['meta_description']" :schema="$schema">

    <x-page-hero :eyebrow="$pole['name']" :title="$pole['headline']" :lead="$pole['tagline']" :crumbs="[['label' => $pole['name']]]">
        <div class="mt-10 flex flex-col gap-3 sm:flex-row">
            <a href="#devis" class="btn-accent !px-7 !py-4 text-base">{{ $pole['cta_label'] }} <x-icon name="arrow-right" class="size-4" /></a>
            <a href="{{ Site::whatsapp($waText) }}" target="_blank" rel="noopener" class="btn-ghost-light !px-7 !py-4 text-base"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> WhatsApp</a>
        </div>
        <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-2 text-sm text-brand-100/80">
            @foreach (['Devis gratuit', 'Réponse sous 24 h', 'Accompagnement personnalisé'] as $point)
                <li class="flex items-center gap-2"><span class="flex size-5 items-center justify-center rounded-full bg-accent-500/20 text-accent-300"><x-icon name="check" class="size-3" /></span>{{ $point }}</li>
            @endforeach
        </ul>
        <x-slot:aside>
            <div class="absolute inset-10 -z-10 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="relative mx-auto max-w-xl lg:max-w-none">
                @if ($pole['image_url'])
                    <div class="overflow-hidden rounded-[2rem] border border-white/15 shadow-2xl shadow-black/40">
                        <img {{ \App\Support\Media::img($pole['image'], '(min-width: 1024px) 560px, 100vw', ['alt' => $pole['image_alt'], 'fetchpriority' => 'high']) }} class="aspect-[4/3] w-full object-cover">
                    </div>
                    @if ($pole['illustration'])
                        <div class="absolute -bottom-10 -left-4 hidden w-56 rounded-2xl bg-white p-2 shadow-2xl sm:block lg:-left-12 lg:w-64">
                            <x-illustration :name="$pole['illustration']" :bg="false" class="w-full" />
                        </div>
                    @endif
                @elseif ($pole['illustration'])
                    <x-illustration :name="$pole['illustration']" :bg="false" class="w-full drop-shadow-2xl" />
                @endif
                <div class="animate-float absolute -top-5 -right-3 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-2xl lg:-right-6">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-accent-500 text-white"><x-icon name="sparkles" class="size-5" /></span>
                    <span><span class="block text-sm font-semibold text-ink">Devis gratuit</span><span class="block text-xs text-slate-500">Réponse sous 24 h</span></span>
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    {{-- ═══ Offres ═══ --}}
    <section class="section relative">
        <div class="bg-dots absolute inset-x-0 top-0 -z-10 h-80 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
        <div class="container-page">
            <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
                <div>
                    <span class="eyebrow">Ce que nous proposons</span>
                    <h2 class="section-title">{{ $pole['offers_title'] }}</h2>
                </div>
                <p class="section-lead lg:mt-0">{{ $pole['excerpt'] }}</p>
            </div>
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pole['offers'] as $i => $offer)
                    <div class="card card-hover reveal group relative overflow-hidden p-7 sm:p-8" style="--delay: {{ ($i % 3) * 80 }}ms">
                        <span class="absolute -top-3 right-5 font-display text-7xl font-bold text-slate-100 transition group-hover:text-brand-50">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="relative {{ $i % 2 ? 'icon-tile-accent' : 'icon-tile' }}"><x-icon :name="$offer['icon'] ?? 'check'" class="size-6" /></span>
                        <h3 class="relative mt-6 text-xl font-semibold">{{ $offer['title'] }}</h3>
                        <p class="relative mt-3 leading-relaxed">{{ $offer['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══ Formations de ce pôle (catalogue) ═══ --}}
    @if ($trainings->isNotEmpty())
        <section class="section bg-slate-50">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">Catalogue</span>
                        <h2 class="section-title">Nos formations et prochaines sessions</h2>
                    </div>
                    <a href="{{ route('trainings.index') }}" class="btn-outline">Catalogue et calendrier <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($trainings as $training)
                        <x-training-card :training="$training" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ Modèles Excel de ce pôle (gratuits et/ou payants) ═══ --}}
    @if ($downloads->isNotEmpty())
        @php $allPaid = $downloads->every(fn ($d) => $d->isPaid()); $anyPaid = $downloads->contains(fn ($d) => $d->isPaid()); @endphp
        <section class="section !pt-0">
            <div class="container-page">
                <div class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-50 via-white to-accent-50 p-6 ring-1 ring-brand-100 sm:p-10">
                    @if ($downloads->count() === 1)
                        @php $d = $downloads->first(); @endphp
                        <div class="grid items-center gap-10 lg:grid-cols-[1fr_24rem]">
                            <div>
                                <span class="eyebrow">{{ $d->isPaid() ? 'Prêt à l’emploi' : 'Offert' }}</span>
                                <h2 class="section-title">{{ $d->isPaid() ? 'Un modèle Excel prêt à l’emploi' : 'Un modèle gratuit à télécharger' }}</h2>
                                <p class="section-lead">{{ $d->isPaid() ? 'Commencez tout de suite, sans attendre un développement sur mesure : '.$d->priceLabel().', payable par Wave ou Orange Money.' : 'Testez par vous-même avant de vous lancer : prêt à l’emploi, sans engagement.' }}</p>
                                @if ($d->features)
                                    <ul class="mt-6 grid gap-2 sm:grid-cols-2">
                                        @foreach (array_slice($d->features, 0, 4) as $feature)
                                            <li class="flex items-start gap-2 text-slate-700"><span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white"><x-icon name="check" class="size-3" /></span>{{ $feature }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if ($d->isPaid())
                                    <a href="{{ route('downloads.show', $d) }}" class="btn-accent mt-8"><x-icon name="cart" class="size-4" /> Découvrir le modèle · {{ $d->priceLabel() }}</a>
                                @else
                                    <a href="{{ route('downloads.show', $d) }}" class="btn-accent mt-8"><x-icon name="download" class="size-4" /> Télécharger gratuitement</a>
                                @endif
                            </div>
                            <x-download-card :download="$d" />
                        </div>
                    @else
                        <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                            <div>
                                <span class="eyebrow">{{ $anyPaid ? 'Prêts à l’emploi' : 'Offert' }}</span>
                                <h2 class="section-title">{{ $allPaid ? 'Nos modèles Excel prêts à l’emploi' : ($anyPaid ? 'Nos modèles Excel, dont des gratuits' : 'Nos modèles gratuits à télécharger') }}</h2>
                                <p class="section-lead">{{ $anyPaid ? 'Testez un modèle offert, ou passez directement à un modèle complet : prêts à l’emploi, sans engagement.' : 'Testez par vous-même avant de vous lancer : prêts à l’emploi, sans engagement.' }}</p>
                            </div>
                            <a href="{{ route('downloads.index') }}" class="btn-outline">Tous les modèles <x-icon name="arrow-right" class="size-4" /></a>
                        </div>
                        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($downloads as $download)
                                <x-download-card :download="$download" />
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ Étapes ═══ --}}
    <section class="section relative isolate overflow-hidden bg-brand-950">
        <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
        <div class="absolute -top-32 right-0 -z-10 size-[30rem] rounded-full bg-accent-500/20 blur-[130px]"></div>
        <div class="container-page">
            <div class="mx-auto max-w-2xl text-center">
                <span class="eyebrow !text-accent-400">Comment ça se passe</span>
                <h2 class="section-title !text-white">Un accompagnement clair, étape par étape</h2>
            </div>
            <ol class="relative mt-16 grid gap-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                <li class="absolute top-7 right-[12%] left-[12%] hidden h-px bg-gradient-to-r from-accent-500/0 via-accent-500/60 to-accent-500/0 lg:block" aria-hidden="true"></li>
                @foreach ($pole['process'] as $i => $step)
                    <li class="reveal relative text-center" style="--delay: {{ $i * 100 }}ms">
                        <span class="relative mx-auto flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400 to-accent-600 font-display text-xl font-bold text-white shadow-lg shadow-accent-500/30 ring-8 ring-brand-950">{{ $i + 1 }}</span>
                        <h3 class="mt-6 text-xl font-semibold !text-white">{{ $step['title'] }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-[15px] leading-relaxed text-brand-100/70">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ═══ Réalisations du pôle ═══ --}}
    @if ($projects->isNotEmpty())
        <section class="section">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">Réalisations</span>
                        <h2 class="section-title">Ils nous ont fait confiance</h2>
                    </div>
                    <a href="{{ route('projects') }}" class="btn-outline">Toutes les réalisations <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-12 grid gap-8 md:grid-cols-2">
                    @foreach ($projects as $project)
                        <x-project-card :project="$project" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ Témoignages ═══ --}}
    @if ($testimonials->isNotEmpty())
        <section @class(['section', '!pt-0' => $projects->isNotEmpty()])>
            <div class="container-page">
                @if ($projects->isEmpty())
                    <span class="eyebrow">Témoignages</span>
                    <h2 class="section-title mb-12">Ils en parlent mieux que nous</h2>
                @endif
                <x-testimonials :testimonials="$testimonials" :columns="2" />
            </div>
        </section>
    @endif

    {{-- ═══ FAQ + formulaire de devis ═══ --}}
    <section class="relative isolate overflow-hidden bg-slate-50 py-20 sm:py-28" id="devis">
        <div class="bg-grid-light mask-radial absolute inset-0 -z-10"></div>
        <div class="container-page grid gap-12 lg:grid-cols-[1fr_1.2fr] lg:gap-16">
            <div>
                <span class="eyebrow">Questions fréquentes</span>
                <h2 class="section-title">Tout ce qu'il faut savoir</h2>
                <x-faq :faqs="$faqs" class="mt-10" />
                <div class="relative isolate mt-8 overflow-hidden rounded-3xl bg-brand-950 p-7">
                    <div class="absolute -right-10 -bottom-16 -z-10 size-48 rounded-full bg-accent-500/40 blur-3xl"></div>
                    <p class="font-display text-lg font-semibold text-white">Vous préférez en parler de vive voix ?</p>
                    <p class="mt-1 text-sm text-brand-100/70">{{ $site['opening_hours'] }}</p>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row lg:flex-col xl:flex-row">
                        <a href="{{ Site::whatsapp($waText) }}" target="_blank" rel="noopener" class="btn-whatsapp"><x-icon name="whatsapp" /> WhatsApp</a>
                        <a href="{{ Site::tel() }}" class="btn-ghost-light"><x-icon name="phone" /> {{ $site['phone'] }}</a>
                    </div>
                </div>
            </div>
            <x-quote-form :pole="$pole" class="lg:sticky lg:top-28 lg:self-start" />
        </div>
    </section>

    {{-- ═══ Autres pôles ═══ --}}
    @if (count($otherPoles))
        <section class="container-page pt-20 sm:pt-28">
            <span class="eyebrow">Découvrez aussi</span>
            <div class="mt-6 grid gap-6 md:grid-cols-2">
                @foreach ($otherPoles as $key => $other)
                    <a href="{{ $other['url'] }}" class="card card-hover group flex items-center gap-5 p-6 sm:p-7">
                        <span class="{{ $other['color'] === 'orange' ? 'icon-tile-accent' : 'icon-tile' }} !size-14"><x-icon :name="$other['icon']" class="size-7" /></span>
                        <span class="flex-1">
                            <span class="block font-display text-xl font-semibold text-ink">{{ $other['name'] }}</span>
                            <span class="mt-1 block text-sm leading-relaxed">{{ $other['excerpt'] }}</span>
                        </span>
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full border border-slate-200 text-brand-700 transition group-hover:border-brand-700 group-hover:bg-brand-700 group-hover:text-white"><x-icon name="arrow-right" class="size-5" /></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-cta-band :href="'#devis'" />
</x-layouts.site>
