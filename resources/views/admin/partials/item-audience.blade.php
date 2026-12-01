{{-- Carte « Pour qui ? » de l'accueil : photo + titre + texte + service lié --}}
<div class="grid gap-4 sm:grid-cols-[9rem_1fr]">
    <label class="group relative block aspect-[4/5] cursor-pointer overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-100 hover:border-brand-400" title="Changer la photo">
        <img data-item-preview src="{{ \App\Support\Media::url($item['image'] ?? null) }}" alt="" @if (empty($item['image'])) hidden @endif class="absolute inset-0 size-full object-cover">
        <span class="absolute inset-x-2 bottom-2 rounded-full bg-brand-950/80 px-2 py-1 text-center text-[11px] font-semibold text-white">{{ empty($item['image']) ? 'Choisir une photo' : 'Changer' }}</span>
        <input type="hidden" name="{{ $prefix }}[image]" value="{{ $item['image'] ?? '' }}">
        <input type="file" name="{{ $prefix }}[image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only" data-item-file>
    </label>
    <div class="space-y-3">
        <div class="grid gap-3 sm:grid-cols-[1fr_12rem]">
            <label class="block"><span class="field-label">Titre</span>
                <input name="{{ $prefix }}[title]" class="field" maxlength="80" value="{{ $item['title'] ?? '' }}" placeholder="Ex. : Commerçants & boutiques"></label>
            <label class="block"><span class="field-label">Lien vers</span>
                <select name="{{ $prefix }}[pole]" class="field">
                    <option value="">Page Contact</option>
                    @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(($item['pole'] ?? '') === $key)>{{ $p['short'] }}</option>@endforeach
                </select></label>
        </div>
        <label class="block"><span class="field-label">Texte</span>
            <textarea name="{{ $prefix }}[text]" rows="2" class="field" maxlength="300" placeholder="Une phrase : ce que vous leur apportez.">{{ $item['text'] ?? '' }}</textarea></label>
    </div>
</div>
