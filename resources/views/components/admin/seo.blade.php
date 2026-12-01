@props([
    'model',
    'prefix',                 // ex. « edenperf.com/formations/ »
    'titleSource' => 'title', // champ dont on reprend le titre par défaut
    'descSource' => 'excerpt',
    'slug' => true,
])
{{-- Référencement Google : champs + aperçu du résultat de recherche, mis à jour pendant la saisie. --}}
<x-admin.section id="google" title="Référencement Google" icon="search" intro="Ce qui s'affiche dans les résultats de recherche. Facultatif : par défaut, le titre et le résumé sont repris.">
    <div class="rounded-2xl border border-slate-200 bg-white p-4" data-seo-preview data-title-source="{{ $titleSource }}" data-desc-source="{{ $descSource }}">
        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Aperçu Google</p>
        <p class="mt-2 truncate text-xs text-slate-600">{{ $prefix }}<span data-seo-url>{{ $model->slug }}</span></p>
        <p class="mt-0.5 truncate text-lg leading-snug text-[#1a0dab]" data-seo-title>{{ $model->meta_title ?: $model->{$titleSource} }}</p>
        <p class="mt-0.5 line-clamp-2 text-sm text-slate-600" data-seo-desc>{{ $model->meta_description ?: $model->{$descSource} }}</p>
    </div>
    <label class="block"><span class="field-label">Titre pour Google</span>
        <input name="meta_title" class="field" value="{{ old('meta_title', $model->meta_title) }}" maxlength="160" data-count="60" data-seo-input="title" placeholder="Repris du titre si vide">
        @error('meta_title') <span class="field-error block">{{ $message }}</span> @enderror</label>
    <label class="block"><span class="field-label">Description pour Google</span>
        <textarea name="meta_description" rows="2" class="field" maxlength="300" data-count="155" data-seo-input="desc" placeholder="Reprise du résumé si vide">{{ old('meta_description', $model->meta_description) }}</textarea>
        @error('meta_description') <span class="field-error block">{{ $message }}</span> @enderror</label>
    {{ $slot }}
</x-admin.section>
