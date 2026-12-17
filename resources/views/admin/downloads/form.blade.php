@php $editing = $download->exists; @endphp
<x-layouts.admin :title="$editing ? $download->title : 'Nouveau modèle gratuit'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.downloads.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Modèles gratuits</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $download->title : 'Nouveau modèle gratuit' }}</h1>
        </div>
        @if ($editing)
            <div class="flex flex-wrap gap-2">
                @if ($download->leads_count)
                    <a href="{{ route('admin.quotes.index', ['modele' => $download->id]) }}" class="btn-outline"><x-icon name="users" class="size-4" /> {{ $download->leads_count }} {{ $download->leads_count > 1 ? 'prospects' : 'prospect' }}</a>
                @endif
                @if ($download->isVisible())
                    <a href="{{ route('downloads.show', $download) }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Voir sur le site</a>
                @endif
            </div>
        @endif
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.downloads.update', $download) : route('admin.downloads.store') }}" class="grid gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Le modèle" icon="download" intro="Ce que le visiteur voit avant de laisser ses coordonnées.">
                <label class="block"><span class="field-label">Titre *</span>
                    <input name="title" class="field !text-lg font-semibold" value="{{ old('title', $download->title) }}" required maxlength="200" placeholder="Ex. : Tableau de bord des ventes pour PME (Excel)">
                    @error('title') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Résumé *</span>
                    <textarea name="summary" rows="3" class="field" maxlength="500" required data-count="200" placeholder="En 1 à 2 phrases : à quoi sert ce modèle et pour qui.">{{ old('summary', $download->summary) }}</textarea>
                    @error('summary') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Ce que contient le modèle <span class="font-normal text-slate-500">(un point par ligne)</span></span>
                    <textarea name="features_text" rows="5" class="field" placeholder="Chiffre d'affaires par mois&#10;Top 10 des produits&#10;Graphiques mis à jour automatiquement">{{ old('features_text', implode("\n", $download->features ?? [])) }}</textarea></label>
            </x-admin.section>

            <x-admin.section title="Description détaillée" icon="book" intro="Facultatif : mode d'emploi, captures, conseils. Affiché sous le formulaire.">
                <textarea name="body" rows="10" class="field font-mono !text-sm !leading-relaxed" placeholder="## Comment l'utiliser&#10;1. Collez vos ventes dans l'onglet « Données »&#10;2. …">{{ old('body', $download->body) }}</textarea>
                <div class="flex flex-wrap gap-x-5 gap-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    <span><code class="font-semibold">## Titre</code> partie</span>
                    <span><code class="font-semibold">- point</code> liste</span>
                    <span><code class="font-semibold">**gras**</code></span>
                    <span><code class="font-semibold">[texte](https://…)</code> lien</span>
                    <x-admin.media-insert class="ml-auto" />
                </div>
            </x-admin.section>

            <x-admin.seo :model="$download" :prefix="parse_url(url('/'), PHP_URL_HOST).'/modeles-gratuits/'" title-source="title" desc-source="summary">
                <x-admin.slug-field :prefix="'/modeles-gratuits/'" :value="$download->slug" label="Adresse de la page" />
            </x-admin.seo>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Fichier à télécharger" icon="download" accent>
                @if ($download->file_path)
                    <div class="flex items-center gap-3 rounded-2xl border border-green-200 bg-green-50 p-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-green-700 ring-1 ring-green-200"><x-icon name="check" class="size-5" /></span>
                        <span class="min-w-0 text-sm">
                            <span class="block truncate font-semibold text-ink">{{ $download->file_name }}</span>
                            <span class="block text-slate-600">{{ $download->fileLabel() }} · {{ $download->downloads_count }} {{ $download->downloads_count > 1 ? 'téléchargements' : 'téléchargement' }}</span>
                        </span>
                    </div>
                    <a href="{{ route('admin.downloads.file', $download) }}" class="btn-outline w-full !py-2.5 text-sm" data-file-download><x-icon name="download" class="size-4" /> Télécharger le fichier</a>
                @endif
                <label class="block">
                    <span class="field-label">{{ $download->file_path ? 'Remplacer le fichier' : 'Fichier *' }}</span>
                    <input type="file" name="file" accept=".xlsx,.xlsm,.xls,.pdf,.zip,.docx,.pptx" class="block w-full rounded-xl border border-slate-300 bg-white text-sm file:mr-3 file:border-0 file:bg-brand-50 file:px-4 file:py-3 file:font-semibold file:text-brand-700">
                    <span class="mt-1.5 block text-xs text-slate-500">Excel, PDF, Word, PowerPoint ou ZIP · 20 Mo max. Jamais visible directement : le visiteur reçoit un lien personnel valable {{ \App\Models\Download::LINK_DAYS }} jours.</span>
                    @error('file') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
            </x-admin.section>

            <x-admin.section title="Prix" icon="banknotes" intro="Laissez vide pour un modèle gratuit (offert contre nom, WhatsApp et e-mail).">
                <label class="block">
                    <span class="field-label">Prix de vente</span>
                    <span class="relative block">
                        <input name="price" inputmode="numeric" class="field !pr-20" value="{{ old('price', $download->price) }}" placeholder="Gratuit" maxlength="12">
                        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-slate-500">F CFA</span>
                    </span>
                    <span class="mt-1.5 block text-xs text-slate-500">Avec un prix, le visiteur commande puis paie (Wave, Orange Money{{ \App\Support\PayTech::enabled() ? ', carte' : '' }}) ; le fichier part dès le paiement confirmé. Suivi dans Clients → Commandes.</span>
                    @error('price') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
            </x-admin.section>

            <x-admin.section title="Publication" icon="eye">
                <x-admin.toggle name="is_published" :checked="(bool) old('is_published', $download->is_published)" label="Visible sur le site" help="Il faut un fichier pour le mettre en ligne." />
                <div class="grid grid-cols-[1fr_6rem] gap-3">
                    <label class="block"><span class="field-label">Pôle</span>
                        <select name="pole" class="field">
                            <option value="">Général</option>
                            @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $download->pole) === $key)>{{ $p['name'] }}</option>@endforeach
                        </select>
                        <span class="mt-1.5 block text-xs text-slate-500">Le modèle est aussi présenté sur la page de ce pôle.</span></label>
                    <label class="block"><span class="field-label">Ordre</span>
                        <input name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $download->position ?? 0) }}"></label>
                </div>
            </x-admin.section>

            <x-admin.section title="Image" icon="sparkles">
                <x-admin.image-field name="image_file" :current="$download->imageUrl()" label="Aperçu du modèle (capture d'écran)" fit="object-cover object-top" help="Paysage 16/9, 5 Mo max. Facultatif mais conseillé." />
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Créer le modèle'" :back="route('admin.downloads.index')" />
    </form>

    @if ($editing)
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer le modèle</p>
                <p class="text-sm text-red-700/80">Le fichier est effacé ; les prospects restent dans les demandes. Pour le retirer sans le perdre, désactivez « Visible sur le site ».</p>
            </div>
            <x-admin.delete-button :action="route('admin.downloads.destroy', $download)" label="Supprimer" />
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
