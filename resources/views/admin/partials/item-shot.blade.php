{{-- Capture d'écran de la galerie d'une réalisation : image + légende + type d'écran --}}
<div class="grid gap-4 sm:grid-cols-[11rem_1fr]">
    <label class="group relative block aspect-[4/3] cursor-pointer overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-100 hover:border-brand-400" title="Choisir la capture">
        <img data-item-preview src="{{ \App\Support\Media::url($item['image'] ?? null) }}" alt="" @if (empty($item['image'])) hidden @endif class="absolute inset-0 size-full object-cover object-top">
        <span class="absolute inset-x-2 bottom-2 rounded-full bg-brand-950/80 px-2 py-1 text-center text-[11px] font-semibold text-white">{{ empty($item['image']) ? 'Choisir une capture' : 'Changer' }}</span>
        <input type="hidden" name="{{ $prefix }}[image]" value="{{ $item['image'] ?? '' }}">
        <input type="file" name="{{ $prefix }}[image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only" data-item-file>
    </label>
    <div class="space-y-3">
        <label class="block"><span class="field-label">Légende</span>
            <input name="{{ $prefix }}[caption]" class="field" maxlength="160" value="{{ $item['caption'] ?? '' }}" placeholder="Ex. : L'écran cuisine affiche les commandes dans l'ordre de préparation"></label>
        <label class="block"><span class="field-label">Type d'écran</span>
            <select name="{{ $prefix }}[kind]" class="field">
                <option value="ordinateur" @selected(($item['kind'] ?? 'ordinateur') === 'ordinateur')>Ordinateur (cadre navigateur)</option>
                <option value="telephone" @selected(($item['kind'] ?? '') === 'telephone')>Téléphone (cadre étroit)</option>
            </select></label>
    </div>
</div>
