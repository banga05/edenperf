@props(['title' => 'Back-office', 'header' => null])
@php
    $newQuotes = \App\Models\QuoteRequest::query()->where('status', 'nouveau')->count();
    $newRegistrations = \App\Models\Registration::query()->where('status', 'nouveau')->count();
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    // Menu regroupé par catégories (un groupe = un ensemble d'écrans liés)
    $groups = [
        ['key' => 'clients', 'label' => 'Clients', 'icon' => 'chat', 'items' => [
            ['route' => 'admin.quotes.index', 'match' => 'admin.quotes.*', 'icon' => 'chat', 'label' => 'Demandes de devis', 'badge' => $newQuotes],
        ]],
        ['key' => 'formations', 'label' => 'Formations', 'icon' => 'academic', 'items' => [
            ['route' => 'admin.registrations.index', 'match' => 'admin.registrations.*', 'icon' => 'users', 'label' => 'Inscriptions', 'badge' => $newRegistrations],
            ['route' => 'admin.trainings.index', 'match' => 'admin.trainings.*', 'icon' => 'academic', 'label' => 'Catalogue et sessions'],
        ]],
        ['key' => 'site', 'label' => 'Contenu du site', 'icon' => 'layout', 'items' => [
            ['route' => 'admin.pages.index', 'match' => 'admin.pages.*', 'icon' => 'layout', 'label' => 'Pages du site'],
            ['route' => 'admin.poles.index', 'match' => 'admin.poles.*', 'icon' => 'cube', 'label' => 'Pôles'],
            ['route' => 'admin.posts.index', 'match' => ['admin.posts.*', 'admin.post-categories.*'], 'icon' => 'book', 'label' => 'Publications'],
            ['route' => 'admin.projects.index', 'match' => 'admin.projects.*', 'icon' => 'briefcase', 'label' => 'Réalisations'],
            ['route' => 'admin.testimonials.index', 'match' => 'admin.testimonials.*', 'icon' => 'star', 'label' => 'Témoignages'],
            ['route' => 'admin.faqs.index', 'match' => 'admin.faqs.*', 'icon' => 'search', 'label' => 'Questions fréquentes'],
        ]],
        ['key' => 'reglages', 'label' => 'Réglages', 'icon' => 'wrench', 'items' => [
            ['route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'icon' => 'wrench', 'label' => 'Paramètres'],
            ['route' => 'admin.account.edit', 'match' => 'admin.account.*', 'icon' => 'shield', 'label' => 'Mon compte'],
        ]],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Back-office Eden Performances</title>
    <meta name="theme-color" content="#061131">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|outfit:500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-100">
    {{-- Barre supérieure mobile --}}
    <div class="sticky top-0 z-40 flex h-16 items-center justify-between border-b border-white/10 bg-brand-950 px-4 lg:hidden">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" class="size-9 rounded-lg bg-white p-1">
            <span class="font-display font-semibold text-white">Back-office</span>
        </a>
        <button type="button" data-admin-menu class="relative inline-flex size-11 items-center justify-center rounded-xl text-white hover:bg-white/10" aria-controls="admin-sidebar" aria-expanded="false">
            <span class="sr-only">Menu</span>
            <x-icon name="menu" class="size-6" />
            @if ($newQuotes || $newRegistrations)<span class="absolute top-2 right-2 size-2.5 rounded-full bg-accent-500 ring-2 ring-brand-950"></span>@endif
        </button>
    </div>

    <div class="lg:flex">
        {{-- Menu latéral --}}
        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-brand-950 transition-transform duration-300 data-[open]:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex h-20 items-center justify-between gap-3 border-b border-white/10 px-6">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" class="size-10 rounded-xl bg-white p-1">
                    <span class="leading-tight">
                        <span class="block font-display font-semibold text-white">Eden <span class="text-accent-400">Performances</span></span>
                        <span class="block text-xs text-brand-100/60">Back-office</span>
                    </span>
                </a>
                <button type="button" data-admin-menu class="inline-flex size-10 items-center justify-center rounded-xl text-white hover:bg-white/10 lg:hidden"><x-icon name="x" class="size-5" /><span class="sr-only">Fermer</span></button>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Back-office">
                @php $dashActive = request()->routeIs('admin.dashboard'); @endphp
                <a href="{{ route('admin.dashboard') }}" @class([
                    'mb-3 flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition',
                    'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg shadow-black/20' => $dashActive,
                    'text-brand-100/80 hover:bg-white/5 hover:text-white' => ! $dashActive,
                ])>
                    <x-icon name="chart" @class(['size-5', 'text-accent-300' => $dashActive]) /> Tableau de bord
                </a>

                @foreach ($groups as $group)
                    @php
                        $groupActive = collect($group['items'])->contains(fn ($i) => request()->routeIs($i['match']));
                        $groupBadge = collect($group['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                    @endphp
                    <details data-nav-group="{{ $group['key'] }}" @if ($groupActive) data-active open @else open @endif class="group/nav">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg px-3.5 pt-4 pb-2 text-[11px] font-semibold tracking-[0.14em] text-brand-100/45 uppercase transition select-none hover:text-brand-100/80 [&::-webkit-details-marker]:hidden">
                            <span class="flex-1">{{ $group['label'] }}</span>
                            @if ($groupBadge)
                                <span class="rounded-full bg-accent-500 px-1.5 py-0.5 text-[10px] leading-none font-bold tracking-normal text-white group-open/nav:hidden">{{ $groupBadge }}</span>
                            @endif
                            <x-icon name="chevron-down" class="size-3.5 transition group-open/nav:rotate-180" />
                        </summary>
                        <div class="relative ml-5 space-y-0.5 border-l border-white/10 pl-2">
                            @foreach ($group['items'] as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a href="{{ route($item['route']) }}" @class([
                                    'relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                    'bg-white/10 text-white before:absolute before:top-1/2 before:-left-[9px] before:h-5 before:w-0.5 before:-translate-y-1/2 before:rounded-full before:bg-accent-400' => $active,
                                    'text-brand-100/70 hover:bg-white/5 hover:text-white' => ! $active,
                                ]) @if ($active) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" @class(['size-[1.15rem]', 'text-accent-400' => $active]) />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="rounded-full bg-accent-500 px-2 py-0.5 text-xs font-semibold text-white">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-3">
                <a href="{{ route('admin.account.edit') }}" class="flex items-center gap-3 rounded-2xl p-2.5 transition hover:bg-white/5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-accent-400 to-accent-600 font-display text-sm font-semibold text-white">{{ $initials }}</span>
                    <span class="min-w-0 flex-1 leading-tight">
                        <span class="block truncate text-sm font-semibold text-white">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-brand-100/50">{{ $user->email }}</span>
                    </span>
                </a>
                <div class="mt-1 grid grid-cols-2 gap-1">
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-medium text-brand-100/70 hover:bg-white/5 hover:text-white"><x-icon name="external" class="size-4" /> Voir le site</a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-medium text-brand-100/70 hover:bg-white/5 hover:text-white"><x-icon name="arrow-right" class="size-4" /> Déconnexion</button>
                    </form>
                </div>
            </div>
        </aside>
        <div data-admin-overlay hidden class="fixed inset-0 z-40 bg-brand-950/60 backdrop-blur-sm lg:hidden"></div>

        {{-- Contenu --}}
        <main class="min-w-0 flex-1">
            <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10 lg:px-10">
                @if ($header)
                    <div class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
                        {{ $header }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="mb-6 flex items-center gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status">
                        <x-icon name="check" class="size-5 shrink-0" /> {{ session('success') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Merci de corriger les points suivants :</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
