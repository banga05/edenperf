@use('App\Support\Site')
@php
    $servicesActive = request()->routeIs('pole.show');
    $quoteUrl = request()->routeIs('pole.show') ? '#devis' : route('contact').'#devis';
    $navLink = fn (bool $active) => 'rounded-full px-4 py-2 text-sm font-medium transition '.($active ? 'text-brand-700 bg-brand-50' : 'text-slate-700 hover:text-brand-700');
@endphp

{{-- Barre d'informations --}}
<div class="hidden bg-brand-950 text-[13px] text-brand-100/80 md:block">
    <div class="container-page flex h-10 items-center justify-between">
        <div class="flex items-center gap-6">
            <a href="{{ Site::tel() }}" class="flex items-center gap-2 hover:text-white"><x-icon name="phone" class="size-4 text-accent-400" /> {{ $site['phone'] }}</a>
            <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2 hover:text-white"><x-icon name="mail" class="size-4 text-accent-400" /> {{ $site['email'] }}</a>
            <span class="hidden items-center gap-2 lg:flex"><x-icon name="map" class="size-4 text-accent-400" /> {{ $site['address'] }}, {{ $site['city'] }}</span>
        </div>
        <div class="flex items-center gap-4">
            <span class="hidden items-center gap-2 lg:flex"><x-icon name="clock" class="size-4 text-accent-400" /> {{ $site['opening_hours'] }}</span>
            <span class="hidden h-4 w-px bg-white/15 lg:block"></span>
            @if ($site['facebook'])<a href="{{ $site['facebook'] }}" target="_blank" rel="noopener" class="hover:text-white" aria-label="Facebook"><x-icon name="facebook" class="size-4" /></a>@endif
            @if ($site['instagram'])<a href="{{ $site['instagram'] }}" target="_blank" rel="noopener" class="hover:text-white" aria-label="Instagram"><x-icon name="instagram" class="size-4" /></a>@endif
            <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="hover:text-white" aria-label="WhatsApp"><x-icon name="whatsapp" class="size-4" /></a>
        </div>
    </div>
</div>

<header data-header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl transition-shadow">
    <div class="container-page flex h-[4.5rem] items-center justify-between gap-4 lg:h-20">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="{{ $site['company_name'] }} — accueil">
            <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" width="44" height="44" class="size-10 lg:size-11">
            <span class="leading-none">
                <span class="block font-display text-lg font-bold tracking-tight lg:text-xl"><span class="text-brand-700">Eden</span> <span class="text-accent-500">Performances</span></span>
                <span class="mt-1 hidden text-[11px] tracking-wide text-slate-500 sm:block">{{ $site['slogan'] }}</span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigation principale">
            <a href="{{ route('home') }}" class="{{ $navLink(request()->routeIs('home')) }}">Accueil</a>

            {{-- Menu Services (survol ou clavier) --}}
            <div class="group relative">
                <button type="button" class="{{ $navLink($servicesActive) }} inline-flex items-center gap-1" aria-haspopup="true">
                    Services <x-icon name="chevron-down" class="size-4 transition group-hover:rotate-180 group-focus-within:rotate-180" />
                </button>
                <div class="invisible absolute top-full left-1/2 w-[34rem] -translate-x-1/2 translate-y-2 pt-3 opacity-0 transition duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-brand-950/15">
                        <div class="grid gap-1 p-3">
                            @foreach ($navPoles as $key => $p)
                                <a href="{{ $p['url'] }}" class="group/item flex items-start gap-4 rounded-2xl p-3 transition hover:bg-brand-50/70">
                                    <span class="{{ $p['color'] === 'orange' ? 'icon-tile-accent' : 'icon-tile' }} !size-11"><x-icon :name="$p['icon']" class="size-5" /></span>
                                    <span>
                                        <span class="flex items-center gap-1.5 font-semibold text-ink group-hover/item:text-brand-700">{{ $p['name'] }} <x-icon name="arrow-right" class="size-3.5 opacity-0 transition group-hover/item:translate-x-0.5 group-hover/item:opacity-100" /></span>
                                        <span class="mt-0.5 block text-sm leading-snug text-slate-500">{{ $p['excerpt'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                        <div class="flex items-center justify-between gap-4 bg-slate-50 px-6 py-4 text-sm">
                            <a href="{{ route('trainings.index') }}" class="flex items-center gap-2 font-semibold text-ink hover:text-brand-700"><x-icon name="clock" class="size-4 text-accent-500" /> Calendrier des formations</a>
                            <a href="{{ route('contact') }}" class="font-semibold text-brand-700 hover:text-accent-600">Nous contacter →</a>
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('projects') }}" class="{{ $navLink(request()->routeIs('projects*')) }}">Réalisations</a>
            <a href="{{ route('blog.index') }}" class="{{ $navLink(request()->routeIs('blog.*')) }}">Publications</a>
            <a href="{{ route('contact') }}" class="{{ $navLink(request()->routeIs('contact')) }}">Contact</a>
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ Site::tel() }}" class="hidden items-center gap-3 pr-3 xl:flex">
                <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-icon name="phone" class="size-[1.1rem]" /></span>
                <span class="leading-tight"><span class="block text-[11px] text-slate-500">Appelez-nous</span><span class="block text-sm font-semibold text-ink">{{ $site['phone'] }}</span></span>
            </a>
            <a href="{{ $quoteUrl }}" class="btn-accent hidden sm:inline-flex">Devis gratuit <x-icon name="arrow-right" class="size-4" /></a>
            <button type="button" data-menu-toggle aria-controls="mobile-menu" aria-expanded="false"
                    class="inline-flex size-11 items-center justify-center rounded-full border border-slate-200 text-ink hover:bg-slate-50 lg:hidden">
                <span class="sr-only">Menu</span>
                <x-icon name="menu" class="size-6" data-icon-open />
                <x-icon name="x" class="size-6" data-icon-close hidden />
            </button>
        </div>
    </div>

    {{-- Menu mobile --}}
    <div id="mobile-menu" hidden class="h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-slate-200 bg-white lg:hidden">
        <nav class="container-page flex flex-col gap-1 py-5" aria-label="Navigation mobile">
            <a href="{{ route('home') }}" class="rounded-2xl px-4 py-3 text-base font-semibold text-ink hover:bg-slate-50">Accueil</a>
            <p class="mt-3 px-4 text-xs font-semibold tracking-[0.16em] text-slate-400 uppercase">Services</p>
            @foreach ($navPoles as $key => $p)
                <a href="{{ $p['url'] }}" @class(['flex items-center gap-3 rounded-2xl px-3 py-3', 'bg-brand-50' => request()->is($p['slug'])])>
                    <span class="{{ $p['color'] === 'orange' ? 'icon-tile-accent' : 'icon-tile' }} !size-10 !rounded-xl"><x-icon :name="$p['icon']" class="size-5" /></span>
                    <span class="font-semibold text-ink">{{ $p['name'] }}</span>
                </a>
            @endforeach
            <a href="{{ route('trainings.index') }}" class="flex items-center gap-3 rounded-2xl px-3 py-3"><span class="flex size-10 items-center justify-center rounded-xl bg-slate-100 text-brand-700"><x-icon name="clock" class="size-5" /></span><span class="font-semibold text-ink">Calendrier des formations</span></a>
            <span class="my-3 h-px bg-slate-100"></span>
            <a href="{{ route('projects') }}" class="rounded-2xl px-4 py-3 text-base font-semibold text-ink hover:bg-slate-50">Réalisations</a>
            <a href="{{ route('blog.index') }}" class="rounded-2xl px-4 py-3 text-base font-semibold text-ink hover:bg-slate-50">Publications</a>
            <a href="{{ route('contact') }}" class="rounded-2xl px-4 py-3 text-base font-semibold text-ink hover:bg-slate-50">Contact</a>
            <div class="mt-5 grid gap-3">
                <a href="{{ $quoteUrl }}" class="btn-accent !py-3.5">Demander un devis gratuit</a>
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn-whatsapp"><x-icon name="whatsapp" /> WhatsApp</a>
                    <a href="{{ Site::tel() }}" class="btn-outline"><x-icon name="phone" /> Appeler</a>
                </div>
            </div>
        </nav>
    </div>
</header>
