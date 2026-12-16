@props([
    'eyebrow' => null,
    'title',
    'lead' => null,
    'crumbs' => [],   // [['label' => 'Réalisations', 'url' => ...], ['label' => 'Page courante']]
])
{{-- En-tête sombre des pages intérieures : dégradé bleu nuit, quadrillage, halos aux couleurs de la marque --}}
<section class="relative isolate overflow-hidden bg-brand-950">
    <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
    <div class="absolute -top-40 -left-32 -z-10 size-[34rem] rounded-full bg-brand-600/40 blur-[120px]"></div>
    <div class="absolute -right-24 -bottom-48 -z-10 size-[30rem] rounded-full bg-accent-500/25 blur-[120px]"></div>

    <div class="container-page relative py-14 sm:py-20 {{ isset($aside) ? 'grid items-center gap-12 lg:grid-cols-[1.1fr_1fr] lg:py-24' : '' }}">
        <div>
            @if ($crumbs)
                <nav aria-label="Fil d'Ariane" class="flex flex-wrap items-center gap-2 text-sm text-brand-200/70">
                    <a href="{{ route('home') }}" class="hover:text-white">Accueil</a>
                    @foreach ($crumbs as $crumb)
                        <x-icon name="chevron-down" class="size-3.5 -rotate-90" />
                        @if (! empty($crumb['url']))
                            <a href="{{ $crumb['url'] }}" class="hover:text-white">{{ $crumb['label'] }}</a>
                        @else
                            <span class="text-white">{{ $crumb['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif
            @if ($eyebrow)
                <p class="eyebrow-pill mt-6"><span class="size-1.5 rounded-full bg-accent-400"></span> {{ $eyebrow }}</p>
            @endif
            @php
                // « Restaurant Chez Sarah : un système… » → titre + sous-titre sur sa propre ligne ;
                // les titres longs prennent une taille plus mesurée.
                [$main, $sub] = \App\Support\Site::splitTitle($title);
                $long = mb_strlen($main) > 48;
            @endphp
            <h1 @class([
                'mt-5 max-w-4xl font-semibold text-balance !text-white',
                'text-[2rem] leading-[1.12] sm:text-[2.6rem] lg:text-[2.9rem]' => $long,
                'text-4xl leading-[1.08] sm:text-5xl lg:text-[3.4rem]' => ! $long,
            ])>
                {{ $main }}
                @if ($sub)
                    <span class="mt-3 block text-[1.35rem] leading-snug font-medium tracking-normal text-pretty text-brand-100/90 sm:text-[1.7rem] lg:text-[2rem]"><span class="sr-only"> : </span>{{ $sub }}</span>
                @endif
            </h1>
            @if ($lead)
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-pretty text-brand-100/80">{{ \App\Support\Site::fr($lead) }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($aside)
            <div class="relative">{{ $aside }}</div>
        @endisset
    </div>
</section>
