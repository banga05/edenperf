<x-layouts.auth :title="$invited ? 'Activer mon compte' : 'Nouveau mot de passe'" :heading="$invited ? 'Bienvenue !' : 'Nouveau mot de passe'" :subheading="$invited ? 'Choisissez votre mot de passe pour activer votre accès' : 'Eden Performances'">
    <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-5" data-once>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="field-label">E-mail</label>
            <input id="email" name="email" type="email" class="field bg-slate-50" value="{{ old('email', $email) }}" required readonly autocomplete="username">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="block"><span class="field-label">Nouveau mot de passe</span>
            <span class="relative block">
                <input name="password" type="password" class="field !pr-12" required minlength="10" autocomplete="new-password" data-password-strength aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                <button type="button" data-toggle-password class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-brand-700" aria-label="Afficher le mot de passe"><x-icon name="eye" class="size-[1.1rem]" /></button>
            </span>
            <span class="mt-2 flex gap-1" aria-hidden="true">
                @for ($i = 0; $i < 4; $i++)<span data-strength-bar class="h-1.5 flex-1 rounded-full bg-slate-200 transition"></span>@endfor
            </span>
            <span data-strength-label class="mt-1 block text-xs text-slate-500">10 caractères minimum : lettres, chiffres et symboles.</span>
            @error('password') <span class="field-error block">{{ $message }}</span> @enderror</label>
        <label class="block"><span class="field-label">Confirmer le mot de passe</span>
            <input name="password_confirmation" type="password" class="field" required autocomplete="new-password"></label>
        <button type="submit" class="btn-primary w-full !py-3.5">{{ $invited ? 'Activer mon compte' : 'Enregistrer le mot de passe' }}</button>
    </form>
</x-layouts.auth>
