@php
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $pwdErrors = $errors->hasAny(['current_password', 'password']);
    $logoutErrors = $errors->has('logout_password');
@endphp
<x-layouts.admin title="Mon compte">

    {{-- ═══ Carte de profil ═══ --}}
    <div class="relative isolate overflow-hidden rounded-3xl bg-brand-950 text-white">
        <div class="bg-grid absolute inset-0 -z-10 opacity-60"></div>
        <div class="absolute -top-24 right-10 -z-10 size-72 rounded-full bg-brand-600/50 blur-[90px]"></div>
        <div class="absolute -bottom-32 -left-10 -z-10 size-72 rounded-full bg-accent-500/30 blur-[90px]"></div>
        <div class="flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
            <span class="flex size-20 shrink-0 items-center justify-center rounded-3xl bg-gradient-to-br from-accent-400 to-accent-600 font-display text-3xl font-semibold shadow-xl shadow-black/30 ring-4 ring-white/10 sm:size-24">{{ $initials }}</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-brand-100/60">Mon compte</p>
                <h1 class="truncate text-2xl font-semibold !text-white sm:text-3xl">{{ $user->name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-brand-100/80">
                    <span class="flex items-center gap-1.5"><x-icon name="mail" class="size-4" /> {{ $user->email }}</span>
                    <span class="flex items-center gap-1.5"><x-icon name="shield" class="size-4" /> {{ $user->roleLabel() }}</span>
                    <span class="flex items-center gap-1.5"><x-icon name="clock" class="size-4" /> Membre depuis {{ $user->created_at->translatedFormat('F Y') }}</span>
                </p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:w-64">
                <div class="glass rounded-2xl p-3 text-center"><span class="block font-display text-2xl font-semibold">{{ $stats['quotes'] }}</span><span class="text-[11px] text-brand-100/70">devis suivis</span></div>
                <div class="glass rounded-2xl p-3 text-center"><span class="block font-display text-2xl font-semibold">{{ $stats['registrations'] }}</span><span class="text-[11px] text-brand-100/70">inscriptions confirmées</span></div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[14rem_1fr]">
        {{-- Sommaire --}}
        <nav class="flex gap-2 overflow-x-auto lg:sticky lg:top-20 lg:flex-col lg:self-start" aria-label="Sections du compte">
            @foreach (['profil' => ['users', 'Informations'], 'securite' => ['shield', 'Mot de passe'], 'connexions' => ['device', 'Connexions']] as $anchor => [$icon, $label])
                <a href="#{{ $anchor }}" class="flex shrink-0 items-center gap-3 rounded-xl bg-white px-4 py-3 text-sm font-medium text-slate-700 ring-1 ring-slate-200 transition hover:text-brand-700 hover:ring-brand-200">
                    <x-icon :name="$icon" class="size-4 text-brand-600" /> {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="space-y-6">
            {{-- ═══ Informations ═══ --}}
            <form id="profil" method="POST" action="{{ route('admin.account.update') }}" class="card scroll-mt-20" data-once>
                @csrf
                @method('PUT')
                <div class="border-b border-slate-100 px-5 py-4 sm:px-7">
                    <h2 class="text-lg font-semibold">Informations</h2>
                    <p class="text-sm text-slate-500">Votre nom apparaît dans le back-office ; l'e-mail sert à vous connecter.</p>
                </div>
                <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-7">
                    <label class="block"><span class="field-label">Nom complet</span>
                        <input name="name" class="field" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                        @error('name') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">E-mail de connexion</span>
                        <input name="email" type="email" class="field" value="{{ old('email', $user->email) }}" required maxlength="190" autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                        @error('email') <span class="field-error block">{{ $message }}</span> @enderror</label>
                </div>
                <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-7">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
            </form>

            {{-- ═══ Mot de passe ═══ --}}
            <form id="securite" method="POST" action="{{ route('admin.account.password') }}" class="card scroll-mt-20" data-once>
                @csrf
                @method('PUT')
                <div class="border-b border-slate-100 px-5 py-4 sm:px-7">
                    <h2 class="text-lg font-semibold">Mot de passe</h2>
                    <p class="text-sm text-slate-500">10 caractères minimum. Après le changement, vos autres appareils sont déconnectés.</p>
                </div>
                <div class="space-y-5 p-5 sm:p-7">
                    <label class="block sm:max-w-sm"><span class="field-label">Mot de passe actuel</span>
                        <span class="relative block">
                            <input name="current_password" type="password" class="field !pr-12" autocomplete="current-password" required aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}">
                            <button type="button" data-toggle-password class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-brand-700" aria-label="Afficher le mot de passe"><x-icon name="eye" class="size-[1.1rem]" /></button>
                        </span>
                        @error('current_password') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="block"><span class="field-label">Nouveau mot de passe</span>
                            <span class="relative block">
                                <input name="password" type="password" class="field !pr-12" autocomplete="new-password" minlength="10" required data-password-strength aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                                <button type="button" data-toggle-password class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-brand-700" aria-label="Afficher le mot de passe"><x-icon name="eye" class="size-[1.1rem]" /></button>
                            </span>
                            <span class="mt-2 flex gap-1" aria-hidden="true">
                                @for ($i = 0; $i < 4; $i++)<span data-strength-bar class="h-1.5 flex-1 rounded-full bg-slate-200 transition"></span>@endfor
                            </span>
                            <span data-strength-label class="mt-1 block text-xs text-slate-500">Utilisez des lettres, des chiffres et des symboles.</span>
                            @error('password') <span class="field-error block">{{ $message }}</span> @enderror</label>
                        <label class="block"><span class="field-label">Confirmer le nouveau mot de passe</span>
                            <input name="password_confirmation" type="password" class="field" autocomplete="new-password" required></label>
                    </div>
                </div>
                <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-7">
                    <button type="submit" class="btn-primary">Changer le mot de passe</button>
                </div>
            </form>

            {{-- ═══ Connexions ═══ --}}
            <section id="connexions" class="card scroll-mt-20">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-7">
                    <h2 class="text-lg font-semibold">Connexions</h2>
                    <p class="text-sm text-slate-500">Vérifiez que vous reconnaissez ces connexions.</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach (array_filter(['Connexion actuelle' => $current['at'] ? $current : null, 'Connexion précédente' => $previous]) as $label => $c)
                        <li class="flex items-center gap-4 px-5 py-4 sm:px-7">
                            <span @class(['flex size-11 shrink-0 items-center justify-center rounded-2xl', 'bg-green-50 text-green-600' => $loop->first, 'bg-slate-100 text-slate-500' => ! $loop->first])><x-icon name="device" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2 text-sm font-semibold text-ink">{{ $c['device'] ?? 'Appareil inconnu' }} @if ($loop->first)<span class="rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-700">Cet appareil</span>@endif</span>
                                <span class="block text-xs text-slate-500">{{ $label }} · {{ $c['at']->timezone('Africa/Dakar')->translatedFormat('j F Y à H:i') }}@if ($c['ip']) · IP {{ $c['ip'] }}@endif</span>
                            </span>
                        </li>
                    @endforeach
                    @if (! $current['at'])
                        <li class="px-5 py-4 text-sm text-slate-500 sm:px-7">L'historique s'affichera à partir de votre prochaine connexion.</li>
                    @endif
                </ul>
                <form method="POST" action="{{ route('admin.account.logout-others') }}" class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-end sm:px-7" data-once>
                    @csrf
                    <label class="block flex-1"><span class="field-label">Déconnecter tous mes autres appareils</span>
                        <input name="logout_password" type="password" class="field" placeholder="Votre mot de passe pour confirmer" autocomplete="current-password" aria-invalid="{{ $logoutErrors ? 'true' : 'false' }}">
                        @error('logout_password') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <button type="submit" class="btn-outline !border-red-200 !text-red-600 hover:!bg-red-50">Déconnecter les autres appareils</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
