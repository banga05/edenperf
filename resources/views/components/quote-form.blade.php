@props([
    'pole' => null,          // tableau du pôle (Poles::find) ou null = formulaire de contact général
    'title' => null,
    'subtitle' => 'Gratuit et sans engagement. Réponse en général dans la journée.',
])
@php
    $isContact = $pole === null;
    $fields = $isContact ? [] : ($pole['form'] ?? []);
    $title ??= $isContact ? 'Écrivez-nous' : ($pole['form_title'] ?? 'Demander un devis');
    $hasErrors = $errors->any();
    $inputError = fn ($name) => $errors->has($name) ? 'true' : 'false';
@endphp
<form method="POST" action="{{ route('quote.store') }}" data-quote-form @if ($hasErrors) data-has-errors @endif
      {{ $attributes->merge(['class' => 'card relative overflow-hidden !rounded-[1.75rem] p-6 shadow-[0_40px_80px_-40px_rgb(6_17_49/0.35)] sm:p-9']) }} novalidate>
    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
    @csrf
    <input type="hidden" name="_ts" value="">
    <div class="hidden" aria-hidden="true">
        <label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="flex items-start gap-4">
        <span class="icon-tile-accent hidden sm:flex"><x-icon name="chat" class="size-6" /></span>
        <div>
            <h2 class="text-2xl font-semibold sm:text-[1.65rem]">{{ $title }}</h2>
            <p class="mt-1.5 text-sm text-slate-500">{{ $subtitle }}</p>
        </div>
    </div>

    @if ($hasErrors)
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            Merci de vérifier les champs indiqués ci-dessous.
        </div>
    @endif

    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        @if ($isContact)
            <div class="sm:col-span-2">
                <label for="q-pole" class="field-label">Votre demande concerne</label>
                <select id="q-pole" name="pole" class="field">
                    @foreach ($navPoles as $key => $p)
                        <option value="{{ $key }}" @selected(old('pole', request('service')) === $key)>{{ $p['name'] }}</option>
                    @endforeach
                    <option value="general" @selected(old('pole', request('service', 'general')) === 'general')>Autre demande</option>
                </select>
                <input type="hidden" name="form" value="contact">
            </div>
        @else
            <input type="hidden" name="pole" value="{{ $pole['key'] }}">
        @endif

        <div>
            <label for="q-name" class="field-label">Nom complet <span class="text-accent-600">*</span></label>
            <input id="q-name" name="name" type="text" class="field" required autocomplete="name" value="{{ old('name') }}" aria-invalid="{{ $inputError('name') }}">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="q-phone" class="field-label">Téléphone / WhatsApp <span class="text-accent-600">*</span></label>
            <input id="q-phone" name="phone" type="tel" class="field" required autocomplete="tel" inputmode="tel" placeholder="77 000 00 00" value="{{ old('phone') }}" aria-invalid="{{ $inputError('phone') }}">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="q-email" class="field-label">E-mail</label>
            <input id="q-email" name="email" type="email" class="field" autocomplete="email" value="{{ old('email') }}" aria-invalid="{{ $inputError('email') }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="q-company" class="field-label">Entreprise / structure</label>
            <input id="q-company" name="company" type="text" class="field" autocomplete="organization" value="{{ old('company') }}">
            @error('company') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @foreach ($fields as $field)
            @php
                $name = 'details['.$field['name'].']';
                $key = 'details.'.$field['name'];
                $id = 'q-'.$field['name'];
                $old = old($key);
            @endphp
            <div @class(['sm:col-span-2' => $field['type'] === 'checkboxes'])>
                @if ($field['type'] === 'checkboxes')
                    <fieldset>
                        <legend class="field-label">{{ $field['label'] }} @if ($field['required'] ?? false)<span class="text-accent-600">*</span>@endif</legend>
                        <div class="mt-1 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($field['options'] as $value => $label)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-ink transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                    <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" class="size-4 rounded accent-brand-700" @checked(in_array($value, (array) $old, true))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <label for="{{ $id }}" class="field-label">{{ $field['label'] }} @if ($field['required'] ?? false)<span class="text-accent-600">*</span>@endif</label>
                    @if ($field['type'] === 'select')
                        <select id="{{ $id }}" name="{{ $name }}" class="field" aria-invalid="{{ $inputError($key) }}" @required($field['required'] ?? false)>
                            <option value="">Choisir…</option>
                            @foreach ($field['options'] as $value => $label)
                                <option value="{{ $value }}" @selected($old === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="{{ $id }}" name="{{ $name }}" type="{{ $field['type'] }}" class="field" value="{{ $old }}"
                               @if (isset($field['min'])) min="{{ $field['min'] }}" @endif @if (isset($field['max'])) max="{{ $field['max'] }}" @endif
                               @if ($field['type'] === 'number') inputmode="numeric" @endif aria-invalid="{{ $inputError($key) }}">
                    @endif
                @endif
                @error($key) <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div class="sm:col-span-2">
            <label for="q-message" class="field-label">
                {{ $isContact ? 'Votre message' : 'Décrivez votre besoin' }}
                @if ($isContact)<span class="text-accent-600">*</span>@endif
            </label>
            <textarea id="q-message" name="message" rows="4" class="field" placeholder="Votre activité, vos objectifs, vos questions…" aria-invalid="{{ $inputError('message') }}" @required($isContact)>{{ old('message') }}</textarea>
            @error('message') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="flex items-start gap-3 text-sm text-slate-600">
                <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 shrink-0 rounded accent-brand-700" @checked(old('consent')) aria-invalid="{{ $inputError('consent') }}">
                <span>J'accepte qu'Eden Performances utilise ces informations pour me recontacter au sujet de ma demande. <a href="{{ route('privacy') }}" class="text-brand-700 underline underline-offset-2">En savoir plus</a></span>
            </label>
            @error('consent') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <button type="submit" class="btn-accent w-full !px-8 !py-4 text-base sm:w-auto">
        <span data-label>Envoyer ma demande</span>
        <x-icon name="arrow-right" class="size-4" />
    </button>
    <p class="flex items-center gap-2 text-xs text-slate-500"><x-icon name="shield" class="size-4 text-brand-600" /> Vos données restent confidentielles.</p>
    </div>
</form>
