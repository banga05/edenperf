<x-layouts.auth title="Mot de passe oublié" heading="Mot de passe oublié">
    <form method="POST" action="{{ route('admin.password.email') }}" class="space-y-5" data-once>
        @csrf
        <p class="text-sm text-slate-600">Indiquez l'e-mail de votre compte : nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>
        <div>
            <label for="email" class="field-label">E-mail</label>
            <input id="email" name="email" type="email" class="field" value="{{ old('email') }}" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full !py-3.5">Recevoir le lien</button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">← Retour à la connexion</a></p>
    </form>
</x-layouts.auth>
