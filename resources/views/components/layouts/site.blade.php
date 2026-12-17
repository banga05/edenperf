@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'noindex' => false,
    'schema' => [],
])
@use('App\Support\Site')
@php
    // Google coupe vers 60-65 caractères : la marque n'est ajoutée que si elle tient.
    $fullTitle = $title
        ? (mb_strlen($title.' | '.$site['company_name']) <= 65 ? $title.' | '.$site['company_name'] : $title)
        : $site['seo']['title'];
    // Google affiche ~155 caractères : description raccourcie au dernier mot entier.
    $description = \Illuminate\Support\Str::of(strip_tags($description ?? $site['seo']['description']))->squish();
    $description = (string) ($description->length() > 160 ? $description->limit(155, '')->beforeLast(' ')->rtrim(' ,;:–-').'…' : $description);
    $image ??= \App\Support\Media::url($site['seo']['og_image']);
    $canonical = url()->current();
    $schemas = array_merge([Site::organizationSchema()], $schema);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($noindex || ! app()->environment('production'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="{{ $site['company_name'] }}">
    <meta property="og:title" content="{{ $title ?? $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:card" content="summary_large_image">

    <meta name="theme-color" content="#03329c">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/logo/eden-mark-96.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">


    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach ($schemas as $s)
        <script type="application/ld+json">{!! json_encode(array_filter($s, fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
</head>
<body class="flex min-h-screen flex-col overflow-x-clip">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Aller au contenu</a>

    @include('partials.header')

    <main id="contenu" class="flex-1">
        {{ $slot }}
    </main>

    @include('partials.footer')

    {{-- Bouton WhatsApp flottant --}}
    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" data-floating-wa
       class="fixed right-4 bottom-4 z-40 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl shadow-black/20 transition duration-300 hover:scale-105 data-[hidden]:pointer-events-none data-[hidden]:scale-75 data-[hidden]:opacity-0 sm:right-6 sm:bottom-6"
       aria-label="Nous écrire sur WhatsApp">
        <x-icon name="whatsapp" class="size-7" />
    </a>
</body>
</html>
