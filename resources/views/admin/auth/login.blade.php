<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion · Back-office Eden Performances</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|outfit:500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="relative isolate flex min-h-screen items-center justify-center overflow-hidden bg-brand-950 px-4 py-10">
    <div class="bg-grid mask-radial absolute inset-0 -z-10"></div>
    <div class="absolute -top-40 -left-32 -z-10 size-[34rem] rounded-full bg-brand-600/40 blur-[120px]"></div>
    <div class="absolute -right-24 -bottom-48 -z-10 size-[30rem] rounded-full bg-accent-500/25 blur-[120px]"></div>

    <div class="w-full max-w-md">
        <div class="text-center">
            <img src="{{ asset('images/logo/eden-mark.png') }}" alt="" width="72" height="72" class="mx-auto size-18 rounded-2xl bg-white p-2 shadow-xl">
            <h1 class="mt-6 text-2xl font-semibold !text-white">Back-office</h1>
            <p class="mt-1 text-sm text-brand-100/70">Eden Performances</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="card mt-8 space-y-5 p-7 sm:p-8">
            @csrf
            @if (session('status'))
                <p class="rounded-xl bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            <div>
                <label for="email" class="field-label">E-mail</label>
                <input id="email" name="email" type="email" class="field" value="{{ old('email') }}" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="field-label">Mot de passe</label>
                <input id="password" name="password" type="password" class="field" required autocomplete="current-password">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2.5 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-brand-700"> Rester connecté sur cet appareil
            </label>
            <button type="submit" class="btn-primary w-full !py-3.5">Se connecter</button>
        </form>

        <p class="mt-6 text-center text-sm"><a href="{{ route('home') }}" class="text-brand-100/70 hover:text-white">← Retour au site</a></p>
    </div>
</body>
</html>
