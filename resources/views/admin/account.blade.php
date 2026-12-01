<x-layouts.admin title="Mon compte">
    <x-slot:header>
        <h1 class="text-2xl font-semibold sm:text-3xl">Mon compte</h1>
    </x-slot:header>

    <form method="POST" action="{{ route('admin.account.update') }}" class="max-w-2xl space-y-6" data-once>
        @csrf
        @method('PUT')
        <section class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Identité</h2>
            <div>
                <label for="name" class="field-label">Nom</label>
                <input id="name" name="name" class="field" value="{{ old('name', $user->name) }}" required autocomplete="name">
            </div>
            <div>
                <label for="email" class="field-label">E-mail de connexion</label>
                <input id="email" name="email" type="email" class="field" value="{{ old('email', $user->email) }}" required autocomplete="username">
            </div>
        </section>

        <section class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Changer le mot de passe</h2>
                <p class="mt-1 text-sm text-slate-500">Laissez vide pour garder le mot de passe actuel. 10 caractères minimum.</p>
            </div>
            <div>
                <label for="current_password" class="field-label">Mot de passe actuel</label>
                <input id="current_password" name="current_password" type="password" class="field" autocomplete="current-password">
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="field-label">Nouveau mot de passe</label>
                    <input id="password" name="password" type="password" class="field" autocomplete="new-password" minlength="10">
                </div>
                <div>
                    <label for="password_confirmation" class="field-label">Confirmation</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password">
                </div>
            </div>
        </section>

        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
