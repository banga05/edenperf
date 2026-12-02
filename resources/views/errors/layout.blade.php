{{-- Pages d'erreur (site et back-office) --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Eden Performances</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|outfit:500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="relative isolate flex min-h-screen items-center justify-center overflow-hidden bg-slate-50 px-4 py-12">
    <div class="bg-dots absolute inset-0 -z-10 opacity-60"></div>
    <div class="absolute -top-40 -right-32 -z-10 size-[30rem] rounded-full bg-accent-200/40 blur-[120px]"></div>
    <div class="w-full max-w-lg text-center">
        <img src="{{ asset('images/logo/eden-mark.png') }}" alt="Eden Performances" width="64" height="64" class="mx-auto size-16 rounded-2xl bg-white p-2 shadow-lg">
        <p class="mt-8 font-display text-6xl font-semibold text-brand-700">@yield('code')</p>
        <h1 class="mt-3 text-2xl font-semibold text-ink sm:text-3xl">@yield('heading')</h1>
        <p class="mt-3 text-slate-600">@yield('message')</p>
        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">@yield('actions')</div>
    </div>
</body>
</html>
