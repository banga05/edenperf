@php
    $editing = $pole->exists;
    $v = fn ($key, $default = null) => old($key, $pole->$key ?? $default);
    $sections = ['general' => 'Général', 'page' => 'Page', 'offres' => 'Offres', 'etapes' => 'Étapes', 'formulaire' => 'Formulaire', 'seo' => 'Google'];
@endphp
<x-layouts.admin :title="$editing ? $pole->name : 'Nouveau pôle'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.poles.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Pôles</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $pole->name : 'Nouveau pôle' }}</h1>
        </div>
        @if ($editing && $pole->is_published)
            <a href="{{ route('pole.show', $pole->slug) }}" target="_blank" class="btn-outline">Voir la page <x-icon name="external" class="size-4" /></a>
        @endif
    </x-slot:header>

    {{-- Sommaire --}}
    <nav class="sticky top-16 z-20 -mx-4 mb-6 flex gap-2 overflow-x-auto bg-slate-100/90 px-4 py-2 backdrop-blur lg:top-0 lg:mx-0 lg:rounded-2xl lg:px-2">
        @foreach ($sections as $anchor => $label)
            <a href="#{{ $anchor }}" class="shrink-0 rounded-full bg-white px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 hover:text-brand-700">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.poles.update', $pole) : route('admin.poles.store') }}" class="space-y-6" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- Général --}}
        <section id="general" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Général</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block"><span class="field-label">Nom du pôle *</span>
                    <input name="name" class="field" value="{{ $v('name') }}" required maxlength="120" placeholder="Ex. : Maintenance informatique"></label>
                <label class="block"><span class="field-label">Nom court * <span class="font-normal text-slate-500">(menu)</span></span>
                    <input name="short" class="field" value="{{ $v('short') }}" required maxlength="40" placeholder="Ex. : Maintenance"></label>
                <label class="block"><span class="field-label">Adresse de la page</span>
                    <span class="flex items-center rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
                        <span class="pl-4 text-sm text-slate-400">edenperf.com/</span>
                        <input name="slug" class="w-full rounded-r-xl border-0 bg-transparent py-3 pr-4 pl-0.5 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ $v('slug') }}" placeholder="auto">
                    </span>
                    <span class="mt-1 block text-xs text-slate-500">Laissez vide pour la créer à partir du nom. La changer casse les anciens liens.</span>
                </label>
                <div class="grid grid-cols-3 gap-3">
                    <label class="col-span-2 block"><span class="field-label">Icône</span>
                        <select name="icon" class="field">@foreach (\App\Support\Icons::CHOICES as $key => $label)<option value="{{ $key }}" @selected($v('icon') === $key)>{{ $label }}</option>@endforeach</select></label>
                    <label class="block"><span class="field-label">Couleur</span>
                        <select name="color" class="field">@foreach (\App\Models\Pole::COLORS as $key => $label)<option value="{{ $key }}" @selected($v('color') === $key)>{{ $label }}</option>@endforeach</select></label>
                </div>
            </div>
            <label class="block"><span class="field-label">Résumé * <span class="font-normal text-slate-500">(cartes de l'accueil et menu « Services »)</span></span>
                <textarea name="excerpt" rows="2" class="field" required maxlength="300">{{ $v('excerpt') }}</textarea></label>
            <div class="grid gap-4 sm:grid-cols-[1fr_10rem]">
                <x-admin.toggle name="is_published" :checked="(bool) $v('is_published')" label="Visible sur le site" help="Masqué : la page, le menu et le formulaire disparaissent du site." />
                <label class="block"><span class="field-label">Ordre</span>
                    <input name="position" type="number" inputmode="numeric" class="field" value="{{ $v('position', 0) }}"></label>
            </div>
        </section>

        {{-- Page --}}
        <section id="page" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">En-tête de la page</h2>
            <label class="block"><span class="field-label">Grand titre *</span>
                <input name="headline" class="field" value="{{ $v('headline') }}" required maxlength="160" placeholder="Ex. : Un parc informatique qui ne vous lâche jamais"></label>
            <label class="block"><span class="field-label">Texte d'introduction *</span>
                <textarea name="tagline" rows="3" class="field" required maxlength="600">{{ $v('tagline') }}</textarea></label>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <span class="field-label">Photo</span>
                    <img id="pole-image-preview" src="{{ \App\Support\Media::url($pole->image) }}" alt="" @if (! $pole->image) hidden @endif class="mb-3 aspect-[4/3] w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" data-preview="pole-image-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                    @if ($pole->image)<label class="mt-2 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" class="size-4 accent-red-600"> Retirer la photo</label>@endif
                    <p class="mt-1.5 text-xs text-slate-500">Paysage, 5 Mo maximum.</p>
                </div>
                <div class="space-y-5">
                    <label class="block"><span class="field-label">Description de la photo <span class="font-normal text-slate-500">(Google, accessibilité)</span></span>
                        <input name="image_alt" class="field" value="{{ $v('image_alt') }}" maxlength="200"></label>
                    <label class="block"><span class="field-label">Illustration complémentaire</span>
                        <select name="illustration" class="field">@foreach (\App\Models\Pole::ILLUSTRATIONS as $key => $label)<option value="{{ $key }}" @selected((string) $v('illustration') === (string) $key)>{{ $label }}</option>@endforeach</select></label>
                </div>
            </div>
        </section>

        {{-- Offres --}}
        <section id="offres" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Offres <span class="text-sm font-normal text-slate-500">(cartes « Ce que nous proposons »)</span></h2>
            <label class="block"><span class="field-label">Titre de la section</span>
                <input name="offers_title" class="field" value="{{ $v('offers_title') }}" maxlength="160"></label>
            <x-admin.repeater name="offers" :items="old('offers', $pole->offers ?? [])" view="admin.partials.item-card" add-label="Ajouter une offre" />
        </section>

        {{-- Étapes --}}
        <section id="etapes" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Comment ça se passe <span class="text-sm font-normal text-slate-500">(étapes numérotées)</span></h2>
            <x-admin.repeater name="process" :items="old('process', $pole->process ?? [])" view="admin.partials.item-step" add-label="Ajouter une étape" />
        </section>

        {{-- Formulaire --}}
        <section id="formulaire" class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Formulaire de devis</h2>
                <p class="mt-1 text-sm text-slate-500">Nom, téléphone, e-mail, entreprise et message sont toujours demandés. Ajoutez ici les questions propres à ce pôle.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block"><span class="field-label">Titre du formulaire</span>
                    <input name="form_title" class="field" value="{{ $v('form_title') }}" maxlength="160"></label>
                <label class="block"><span class="field-label">Texte du bouton principal</span>
                    <input name="cta_label" class="field" value="{{ $v('cta_label') }}" maxlength="60" placeholder="Demander un devis gratuit"></label>
            </div>
            <x-admin.repeater name="form" :items="old('form', $pole->form ?? [])" view="admin.partials.item-field" add-label="Ajouter une question" />
        </section>

        {{-- Référencement --}}
        <section id="seo" class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Référencement Google</h2>
                <p class="mt-1 text-sm text-slate-500">Ce qui s'affiche dans les résultats de recherche. Laissez vide pour reprendre le nom et le résumé.</p>
            </div>
            <label class="block"><span class="field-label">Titre pour Google <span class="font-normal text-slate-500">(60 caractères conseillés)</span></span>
                <input name="meta_title" class="field" value="{{ $v('meta_title') }}" maxlength="160"></label>
            <label class="block"><span class="field-label">Description pour Google <span class="font-normal text-slate-500">(155 caractères conseillés)</span></span>
                <textarea name="meta_description" rows="2" class="field" maxlength="300">{{ $v('meta_description') }}</textarea></label>
        </section>

        <div class="sticky bottom-4 z-10">
            <button type="submit" class="btn-primary w-full !py-4 shadow-2xl sm:w-auto sm:!px-10">{{ $editing ? 'Enregistrer le pôle' : 'Créer le pôle' }}</button>
        </div>
    </form>

    @if ($editing)
        <div class="mt-10 flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500">Supprimer un pôle retire sa page du site. Ses FAQ sont masquées, ses réalisations et témoignages deviennent « généraux ». Les demandes reçues sont conservées.</p>
            <x-admin.delete-button :action="route('admin.poles.destroy', $pole)" label="Supprimer le pôle" confirm="Supprimer définitivement ce pôle ?" />
        </div>
    @endif
</x-layouts.admin>
