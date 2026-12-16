@props(['for' => 'body', 'label' => 'Image', 'compact' => false])
{{-- Bouton « Insérer une image » pour un texte Markdown : ouvre la médiathèque (choisir ou envoyer une image)
     et insère ![description](/storage/…) à l'endroit du curseur dans le <textarea name="{{ $for }}"> du même formulaire. --}}
<button type="button" data-media-open="{{ $for }}" title="Insérer une image de la médiathèque" aria-label="Insérer une image"
    {{ $attributes->class($compact
        ? 'flex h-9 items-center justify-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-slate-600 hover:bg-white hover:text-brand-700 hover:shadow-sm'
        : 'btn-outline !px-3 !py-1.5 text-xs') }}>
    <x-icon name="photo" class="size-4" /> {{ $label }}
</button>

@once
    {{-- Fenêtre unique pour la page. Aucun champ nommé : rien n'est envoyé avec le formulaire. --}}
    <dialog data-media-picker data-url="{{ route('admin.media.picker') }}" data-store-url="{{ route('admin.media.store') }}"
            class="m-auto w-[min(56rem,calc(100%-1.5rem))] rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-brand-950/60 backdrop:backdrop-blur-sm">
        <div class="flex max-h-[85vh] flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h2 class="font-display text-lg font-semibold text-ink">Insérer une image</h2>
                <button type="button" data-media-close class="flex size-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100" aria-label="Fermer"><x-icon name="x" class="size-5" /></button>
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4">
                <label class="mb-4 flex cursor-pointer items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 px-4 py-4 text-sm font-medium text-brand-700 hover:border-brand-400 hover:bg-brand-50/40">
                    <x-icon name="photo" class="size-5" /> Envoyer une nouvelle image depuis l'appareil
                    <input type="file" accept="image/jpeg,image/png,image/webp" data-media-upload class="sr-only">
                </label>
                <p data-media-status class="mb-3 text-sm text-slate-500" aria-live="polite"></p>
                <div data-media-grid class="grid grid-cols-3 gap-3 p-1 sm:grid-cols-4 lg:grid-cols-5"></div>
                <template data-media-card>
                    <button type="button" aria-pressed="false" class="group relative aspect-square overflow-hidden rounded-xl bg-slate-100 ring-2 ring-transparent ring-offset-2 transition hover:ring-brand-300 aria-pressed:ring-brand-600">
                        <img alt="" loading="lazy" class="size-full object-cover">
                        <span data-folder class="absolute bottom-1 left-1 max-w-[90%] truncate rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700"></span>
                    </button>
                </template>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-end">
                <label class="block flex-1"><span class="field-label">Description de l'image</span>
                    <input type="text" data-media-alt maxlength="150" class="field" placeholder="Ex. : Tableau de bord des ventes sous Excel">
                    <span class="mt-1 block text-xs text-slate-500">Lue par Google et par les personnes malvoyantes.</span></label>
                <button type="button" data-media-insert disabled class="btn-accent disabled:cursor-not-allowed disabled:opacity-50">Insérer l'image</button>
            </div>
        </div>
    </dialog>
@endonce
