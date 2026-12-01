@php $editing = $project->exists; @endphp
<x-layouts.admin :title="$editing ? $project->title : 'Nouvelle réalisation'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.projects.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Réalisations</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier la réalisation' : 'Nouvelle réalisation' }}</h1>
        </div>
        @if ($editing && $project->is_published)
            <a href="{{ route('projects.show', $project) }}" target="_blank" class="btn-outline">Voir sur le site <x-icon name="external" class="size-4" /></a>
        @endif
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.projects.update', $project) : route('admin.projects.store') }}" class="grid gap-6 lg:grid-cols-[1.6fr_1fr]" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card space-y-5 p-5 sm:p-7">
                <div>
                    <label for="title" class="field-label">Titre *</label>
                    <input id="title" name="title" class="field" value="{{ old('title', $project->title) }}" required placeholder="Ex. : Restaurant Chez Sarah : un système complet de commande en ligne">
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="client" class="field-label">Client</label>
                        <input id="client" name="client" class="field" value="{{ old('client', $project->client) }}">
                    </div>
                    <div>
                        <label for="url" class="field-label">Adresse du site (facultatif)</label>
                        <input id="url" name="url" type="url" class="field" value="{{ old('url', $project->url) }}" placeholder="https://…">
                    </div>
                </div>
                <div>
                    <label for="summary" class="field-label">Résumé * <span class="font-normal text-slate-500">(1 à 2 phrases, affiché sur les cartes)</span></label>
                    <textarea id="summary" name="summary" rows="3" class="field" maxlength="500" required>{{ old('summary', $project->summary) }}</textarea>
                </div>
                <div>
                    <label for="body" class="field-label">Texte de l'étude de cas</label>
                    <textarea id="body" name="body" rows="16" class="field font-mono !text-sm">{{ old('body', $project->body) }}</textarea>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Mise en forme simple : <code>## Titre de partie</code> sur une ligne, <code>- élément</code> pour une liste, <code>**gras**</code>, <code>[texte du lien](https://…)</code>.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="features_text" class="field-label">Fonctionnalités <span class="font-normal text-slate-500">(une par ligne)</span></label>
                        <textarea id="features_text" name="features_text" rows="6" class="field">{{ old('features_text', implode("\n", $project->features ?? [])) }}</textarea>
                    </div>
                    <div>
                        <label for="tags_text" class="field-label">Étiquettes <span class="font-normal text-slate-500">(séparées par des virgules)</span></label>
                        <input id="tags_text" name="tags_text" class="field" value="{{ old('tags_text', implode(', ', $project->tags ?? [])) }}" placeholder="Laravel, Commande en ligne">
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="font-semibold">Publication</h2>
                <x-admin.toggle name="is_published" :checked="old('is_published', $project->is_published)" label="Visible sur le site" />
                <x-admin.toggle name="is_featured" :checked="old('is_featured', $project->is_featured)" label="Réalisation phare" help="Mise en avant sur la page d'accueil." />
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="pole" class="field-label">Pôle</label>
                        <select id="pole" name="pole" class="field">
                            <option value="">—</option>
                            @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $project->pole) === $key)>{{ $p['short'] }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="year" class="field-label">Année</label>
                        <input id="year" name="year" type="number" inputmode="numeric" class="field" value="{{ old('year', $project->year) }}" placeholder="{{ date('Y') }}">
                    </div>
                    <div>
                        <label for="position" class="field-label">Ordre</label>
                        <input id="position" name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $project->position ?? 0) }}">
                    </div>
                    <div>
                        <label for="slug" class="field-label">Adresse</label>
                        <input id="slug" name="slug" class="field" value="{{ old('slug', $project->slug) }}" placeholder="auto">
                    </div>
                </div>
            </section>

            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="font-semibold">Images</h2>
                @foreach (['cover' => 'Image principale (capture d\'écran)', 'cover_mobile' => 'Image secondaire (facultatif)'] as $field => $label)
                    <div>
                        <label for="{{ $field }}_file" class="field-label">{{ $label }}</label>
                        <img id="{{ $field }}-preview" src="{{ \App\Support\Media::url($project->$field) }}" alt="" @if (! $project->$field) hidden @endif class="mb-3 aspect-[16/9] w-full rounded-xl border border-slate-200 object-cover object-top">
                        <input id="{{ $field }}_file" name="{{ $field }}_file" type="file" accept="image/jpeg,image/png,image/webp" data-preview="{{ $field }}-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    </div>
                @endforeach
                <p class="text-xs text-slate-500">JPG, PNG ou WebP, 5 Mo maximum. Format conseillé : paysage 16/9.</p>
            </section>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <button type="submit" class="btn-primary !py-3.5 sm:!px-8">{{ $editing ? 'Enregistrer' : 'Créer la réalisation' }}</button>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="mt-8 flex justify-end border-t border-slate-200 pt-6">
            <x-admin.delete-button :action="route('admin.projects.destroy', $project)" label="Supprimer la réalisation" />
        </div>
    @endif
</x-layouts.admin>
