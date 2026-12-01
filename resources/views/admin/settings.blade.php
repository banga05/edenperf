<x-layouts.admin title="Paramètres">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Paramètres du site</h1>
            <p class="mt-1 text-sm text-slate-500">Les modifications s'affichent immédiatement sur le site.</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6" data-once>
        @csrf
        @method('PUT')

        {{-- Coordonnées --}}
        <section class="card p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Coordonnées et réseaux</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                @foreach ($fields as $key => [$label])
                    <div>
                        <label for="s-{{ $key }}" class="field-label">{{ $label }}</label>
                        <input id="s-{{ $key }}" name="{{ $key }}" class="field" value="{{ old($key, $values[$key] ?? '') }}"
                               @if (in_array($key, ['email', 'notification_email'])) type="email" @elseif (in_array($key, ['facebook', 'instagram'])) type="url" @elseif ($key === 'whatsapp') inputmode="numeric" @endif
                               aria-invalid="{{ $errors->has($key) ? 'true' : 'false' }}">
                        @error($key) <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Chiffres clés --}}
        <section class="card p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Chiffres clés</h2>
            <p class="mt-1 text-sm text-slate-500">Affichés sous le bandeau de la page d'accueil. Exemple : valeur « 30 », suffixe « + », libellé « projets livrés ».</p>
            <div class="mt-5 space-y-3">
                @foreach (old('stats', $values['stats'] ?? []) as $i => $stat)
                    <div class="grid grid-cols-[5rem_4.5rem_1fr] gap-2 sm:grid-cols-[7rem_6rem_1fr] sm:gap-3">
                        <input name="stats[{{ $i }}][value]" class="field text-center font-semibold" value="{{ $stat['value'] ?? '' }}" aria-label="Valeur {{ $i + 1 }}" placeholder="30">
                        <input name="stats[{{ $i }}][suffix]" class="field text-center" value="{{ $stat['suffix'] ?? '' }}" aria-label="Suffixe {{ $i + 1 }}" placeholder="+">
                        <input name="stats[{{ $i }}][label]" class="field" value="{{ $stat['label'] ?? '' }}" aria-label="Libellé {{ $i + 1 }}" placeholder="projets livrés">
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Pôles --}}
        <section class="card p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Pôles affichés sur le site</h2>
            <p class="mt-1 text-sm text-slate-500">Un pôle désactivé disparaît du menu, de l'accueil et de Google (sa page n'est plus accessible).</p>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach ($poles as $key => $p)
                    <x-admin.toggle :name="'poles_published['.$key.']'" :checked="(bool) ($values['poles_published'][$key] ?? false)" :label="$p['name']" />
                @endforeach
            </div>
        </section>

        <div class="sticky bottom-4 z-10">
            <button type="submit" class="btn-primary w-full !py-4 shadow-2xl sm:w-auto sm:!px-10">Enregistrer les paramètres</button>
        </div>
    </form>
</x-layouts.admin>
