<x-layouts.auth title="Connexion">
    <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="field-label">E-mail</label>
            <input id="email" name="email" type="email" class="field" value="{{ old('email') }}" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Mot de passe</label>
                <a href="{{ route('admin.password.request') }}" class="mb-1.5 text-xs font-semibold text-brand-700 hover:underline">Mot de passe oublié ?</a>
            </div>
            <input id="password" name="password" type="password" class="field" required autocomplete="current-password">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2.5 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-brand-700"> Rester connecté sur cet appareil
        </label>
        <button type="submit" class="btn-primary w-full !py-3.5">Se connecter</button>
    </form>
</x-layouts.auth>
