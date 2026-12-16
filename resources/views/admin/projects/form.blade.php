@php $editing = $project->exists; @endphp
<x-layouts.admin :title="$editing ? $project->title : 'Nouvelle réalisation'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.projects.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Réalisations</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $project->title : 'Nouvelle réalisation' }}</h1>
        </div>
        @if ($editing && $project->is_published)
            <a href="{{ route('projects.show', $project) }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Voir sur le site</a>
        @endif
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.projects.update', $project) : route('admin.projects.store') }}" class="grid gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Le projet" icon="briefcase" intro="Ce qui s'affiche sur la carte du portfolio.">
                <label class="block"><span class="field-label">Titre *</span>
                    <input name="title" class="field !text-lg font-semibold" value="{{ old('title', $project->title) }}" required maxlength="200" placeholder="Ex. : Restaurant Chez Sarah : un système complet de commande en ligne">
                    @error('title') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block"><span class="field-label">Client</span>
                        <input name="client" class="field" value="{{ old('client', $project->client) }}" placeholder="Ex. : Restaurant Chez Sarah"></label>
                    <label class="block"><span class="field-label">Site en ligne <span class="font-normal text-slate-500">(facultatif)</span></span>
                        <input name="url" type="url" class="field" value="{{ old('url', $project->url) }}" placeholder="https://…">
                        @error('url') <span class="field-error block">{{ $message }}</span> @enderror</label>
                </div>
                <label class="block"><span class="field-label">Résumé *</span>
                    <textarea name="summary" rows="3" class="field" maxlength="500" required data-count="200" placeholder="En 1 à 2 phrases : le besoin du client et ce que vous avez livré.">{{ old('summary', $project->summary) }}</textarea>
                    @error('summary') <span class="field-error block">{{ $message }}</span> @enderror</label>
            </x-admin.section>

            <x-admin.section title="L'étude de cas" icon="book" intro="Le récit complet, affiché sur la page du projet.">
                <textarea name="body" rows="14" class="field font-mono !text-sm !leading-relaxed" placeholder="## Le besoin&#10;…&#10;&#10;## La solution&#10;…&#10;&#10;## Les résultats&#10;…">{{ old('body', $project->body) }}</textarea>
                <div class="flex flex-wrap gap-x-5 gap-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    <span><code class="font-semibold">## Titre</code> partie</span>
                    <span><code class="font-semibold">- point</code> liste</span>
                    <span><code class="font-semibold">**gras**</code></span>
                    <span><code class="font-semibold">[texte](https://…)</code> lien</span>
                    <x-admin.media-insert class="ml-auto" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block"><span class="field-label">Fonctionnalités <span class="font-normal text-slate-500">(une par ligne)</span></span>
                        <textarea name="features_text" rows="6" class="field" placeholder="Commande en ligne&#10;Caisse&#10;Écran cuisine">{{ old('features_text', implode("\n", $project->features ?? [])) }}</textarea></label>
                    <label class="block"><span class="field-label">Étiquettes <span class="font-normal text-slate-500">(séparées par des virgules)</span></span>
                        <input name="tags_text" class="field" value="{{ old('tags_text', implode(', ', $project->tags ?? [])) }}" placeholder="Laravel, Commande en ligne">
                        <span class="mt-1.5 block text-xs text-slate-500">Petites pastilles affichées sous le titre.</span></label>
                </div>
            </x-admin.section>

            <x-admin.section title="Chiffres clés" icon="chart" intro="Jusqu'à 4 chiffres affichés en bandeau sous l'image principale. Uniquement des chiffres réels.">
                <x-admin.repeater name="stats" :items="old('stats', $project->stats ?? [])" view="admin.partials.item-stat" add-label="Ajouter un chiffre" compact />
            </x-admin.section>

            <x-admin.section title="Le système en images" icon="sparkles" intro="Captures d'écran avec une légende, affichées sous l'étude de cas (12 au maximum).">
                <x-admin.repeater name="gallery" :items="old('gallery', $project->gallery ?? [])" view="admin.partials.item-shot" add-label="Ajouter une capture" />
            </x-admin.section>

            <x-admin.seo :model="$project" :prefix="parse_url(url('/'), PHP_URL_HOST).'/realisations/'" title-source="title" desc-source="summary" />
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Publication" icon="eye">
                <x-admin.toggle name="is_published" :checked="(bool) old('is_published', $project->is_published)" label="Visible sur le site" />
                <x-admin.toggle name="is_featured" :checked="(bool) old('is_featured', $project->is_featured)" label="Réalisation phare" help="Mise en avant sur la page d'accueil." />
                <div class="grid grid-cols-2 gap-3">
                    <label class="col-span-2 block"><span class="field-label">Pôle</span>
                        <select name="pole" class="field">
                            <option value="">Général</option>
                            @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $project->pole) === $key)>{{ $p['name'] }}</option>@endforeach
                        </select></label>
                    <label class="block"><span class="field-label">Année</span>
                        <input name="year" type="number" inputmode="numeric" class="field" value="{{ old('year', $project->year) }}" placeholder="{{ date('Y') }}"></label>
                    <label class="block"><span class="field-label">Ordre</span>
                        <input name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $project->position ?? 0) }}"></label>
                </div>
                <x-admin.slug-field prefix="/realisations/" :value="$project->slug" help="Vide : créée à partir du titre." />
            </x-admin.section>

            <x-admin.section title="Images" icon="sparkles" accent>
                <x-admin.image-field name="cover_file" :current="\App\Support\Media::url($project->cover)" label="Image principale (capture d'écran)" fit="object-cover object-top" help="Paysage 16/9, 5 Mo max." />
                <x-admin.image-field name="cover_mobile_file" :current="\App\Support\Media::url($project->cover_mobile)" label="Image secondaire (facultatif)" fit="object-cover object-top" help="Ex. : version téléphone." />
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Créer la réalisation'" :back="route('admin.projects.index')" />
    </form>

    @if ($editing)
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer la réalisation</p>
                <p class="text-sm text-red-700/80">Pour la retirer du site sans la perdre, désactivez « Visible sur le site ».</p>
            </div>
            <x-admin.delete-button :action="route('admin.projects.destroy', $project)" label="Supprimer" />
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
