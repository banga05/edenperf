@php
    $editing = $pole->exists;
    $v = fn ($key, $default = null) => old($key, $pole->$key ?? $default);
    $nav = ['general' => ['Général', 'cube'], 'page' => ['En-tête', 'layout'], 'offres' => ['Offres', 'sparkles'], 'etapes' => ['Étapes', 'check'], 'formulaire' => ['Formulaire', 'chat'], 'google' => ['Google', 'search']];
@endphp
<x-layouts.admin :title="$editing ? $pole->name : 'Nouveau pôle'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.poles.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Pôles</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $pole->name : 'Nouveau pôle' }}</h1>
            @if ($editing)
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                    <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $pole->is_published, 'bg-slate-100 text-slate-600' => ! $pole->is_published])>{{ $pole->is_published ? 'En ligne' : 'Masqué' }}</span>
                    <span class="font-mono text-xs">/{{ $pole->slug }}</span>
                </p>
            @endif
        </div>
        @if ($editing && $pole->is_published)
            <a href="{{ route('pole.show', $pole->slug) }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Voir la page</a>
        @endif
    </x-slot:header>

    <x-admin.form-nav :sections="$nav" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.poles.update', $pole) : route('admin.poles.store') }}" class="space-y-6" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- Général --}}
        <x-admin.section id="general" title="Général" icon="cube" intro="Nom, apparence et place dans le menu « Services ».">
            <div class="grid gap-5 sm:grid-cols-[1fr_14rem]">
                <label class="block"><span class="field-label">Nom du pôle *</span>
                    <input name="name" class="field !text-lg font-semibold" value="{{ $v('name') }}" required maxlength="120" placeholder="Ex. : Maintenance informatique">
                    @error('name') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Nom court * <span class="font-normal text-slate-500">(menu)</span></span>
                    <input name="short" class="field" value="{{ $v('short') }}" required maxlength="40" placeholder="Ex. : Maintenance">
                    @error('short') <span class="field-error block">{{ $message }}</span> @enderror</label>
            </div>
            <label class="block"><span class="field-label">Résumé *</span>
                <textarea name="excerpt" rows="2" class="field" required maxlength="300" data-count="160" placeholder="Une phrase : ce que vous proposez et pour qui.">{{ $v('excerpt') }}</textarea>
                <span class="block text-xs text-slate-500">Affiché sur les cartes de l'accueil et dans le menu « Services ».</span></label>

            <div class="grid gap-5 lg:grid-cols-2">
                {{-- Icône : choix visuel --}}
                <fieldset>
                    <legend class="field-label">Icône</legend>
                    <div class="grid grid-cols-6 gap-2 sm:grid-cols-8 lg:grid-cols-6">
                        @foreach (\App\Support\Icons::CHOICES as $key => $label)
                            <label class="cursor-pointer" title="{{ $label }}">
                                <input type="radio" name="icon" value="{{ $key }}" @checked($v('icon') === $key) class="peer sr-only">
                                <span class="flex aspect-square items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition peer-checked:border-brand-600 peer-checked:bg-brand-950 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100 hover:border-brand-300"><x-icon :name="$key" class="size-5" /></span>
                                <span class="sr-only">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="space-y-5">
                    <fieldset>
                        <legend class="field-label">Couleur</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Pole::COLORS as $key => $label)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:ring-4 has-[:checked]:ring-brand-100">
                                    <input type="radio" name="color" value="{{ $key }}" @checked($v('color') === $key) class="sr-only">
                                    <span class="size-6 rounded-lg {{ $key === 'orange' ? 'bg-accent-500' : 'bg-brand-700' }}"></span> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="grid grid-cols-[1fr_6rem] items-end gap-3">
                        <x-admin.toggle name="is_published" :checked="(bool) $v('is_published')" label="Visible sur le site" />
                        <label class="block"><span class="field-label">Ordre</span>
                            <input name="position" type="number" inputmode="numeric" class="field text-center" value="{{ $v('position', 0) }}"></label>
                    </div>
                    <p class="text-xs text-slate-500">Masqué : la page, l'entrée du menu et le formulaire disparaissent du site.</p>
                </div>
            </div>
        </x-admin.section>

        {{-- En-tête de page --}}
        <x-admin.section id="page" title="En-tête de la page" icon="layout" intro="Le haut de la page du pôle : grand titre, introduction et photo.">
            <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
                <div class="space-y-5">
                    <label class="block"><span class="field-label">Grand titre *</span>
                        <input name="headline" class="field" value="{{ $v('headline') }}" required maxlength="160" placeholder="Ex. : Un parc informatique qui ne vous lâche jamais">
                        @error('headline') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">Texte d'introduction *</span>
                        <textarea name="tagline" rows="4" class="field" required maxlength="600">{{ $v('tagline') }}</textarea></label>
                    <label class="block"><span class="field-label">Illustration complémentaire</span>
                        <select name="illustration" class="field">@foreach (\App\Models\Pole::ILLUSTRATIONS as $key => $label)<option value="{{ $key }}" @selected((string) $v('illustration') === (string) $key)>{{ $label }}</option>@endforeach</select></label>
                </div>
                <div class="space-y-4">
                    <x-admin.image-field name="image_file" :current="\App\Support\Media::url($pole->image)" remove="remove_image" label="Photo" aspect="aspect-[4/3]" help="Paysage, 5 Mo maximum." />
                    <label class="block"><span class="field-label">Description de la photo</span>
                        <input name="image_alt" class="field" value="{{ $v('image_alt') }}" maxlength="200" placeholder="Pour Google et l'accessibilité"></label>
                </div>
            </div>
        </x-admin.section>

        {{-- Offres --}}
        <x-admin.section id="offres" title="Offres" icon="sparkles" accent intro="Les cartes « Ce que nous proposons ». Utilisez ▲ ▼ pour changer l'ordre.">
            <label class="block"><span class="field-label">Titre de la section</span>
                <input name="offers_title" class="field" value="{{ $v('offers_title') }}" maxlength="160" placeholder="Ce que nous proposons"></label>
            <x-admin.repeater name="offers" :items="old('offers', $pole->offers ?? [])" view="admin.partials.item-card" add-label="Ajouter une offre" />
        </x-admin.section>

        {{-- Étapes --}}
        <x-admin.section id="etapes" title="Comment ça se passe" icon="check" intro="Les étapes numérotées, de la prise de contact à la livraison.">
            <x-admin.repeater name="process" :items="old('process', $pole->process ?? [])" view="admin.partials.item-step" add-label="Ajouter une étape" />
        </x-admin.section>

        {{-- Formulaire de devis --}}
        <x-admin.section id="formulaire" title="Formulaire de devis" icon="chat" accent intro="Nom, téléphone, e-mail, entreprise et message sont toujours demandés. Ajoutez les questions propres à ce pôle.">
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block"><span class="field-label">Titre du formulaire</span>
                    <input name="form_title" class="field" value="{{ $v('form_title') }}" maxlength="160"></label>
                <label class="block"><span class="field-label">Texte du bouton principal</span>
                    <input name="cta_label" class="field" value="{{ $v('cta_label') }}" maxlength="60" placeholder="Demander un devis gratuit"></label>
            </div>
            <x-admin.repeater name="form" :items="old('form', $pole->form ?? [])" view="admin.partials.item-field" add-label="Ajouter une question" />
        </x-admin.section>

        {{-- Référencement --}}
        <x-admin.seo :model="$pole" :prefix="parse_url(url('/'), PHP_URL_HOST).'/'" title-source="name" desc-source="excerpt">
            <x-admin.slug-field prefix="edenperf.com/" :value="$pole->slug" help="Laissez vide : elle est créée à partir du nom. La changer casse les liens déjà partagés." />
        </x-admin.seo>

        <x-admin.save-bar :label="$editing ? 'Enregistrer le pôle' : 'Créer le pôle'" :back="route('admin.poles.index')" />
    </form>

    @if ($editing)
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer le pôle</p>
                <p class="text-sm text-red-700/80">Sa page disparaît. Ses FAQ sont masquées, ses réalisations et témoignages deviennent « généraux ». Les demandes reçues sont conservées.</p>
            </div>
            <x-admin.delete-button :action="route('admin.poles.destroy', $pole)" label="Supprimer le pôle" confirm="Supprimer définitivement ce pôle ?" />
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
