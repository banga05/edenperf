{{-- Champ du formulaire de devis d'un pôle --}}
<input type="hidden" name="{{ $prefix }}[name]" value="{{ $item['name'] ?? '' }}">
<div class="grid gap-3 sm:grid-cols-[1fr_14rem]">
    <label class="block">
        <span class="field-label">Question posée au visiteur</span>
        <input name="{{ $prefix }}[label]" class="field" value="{{ $item['label'] ?? '' }}" maxlength="120" placeholder="Ex. : Type de projet">
    </label>
    <label class="block">
        <span class="field-label">Type de réponse</span>
        <select name="{{ $prefix }}[type]" class="field">
            @foreach (\App\Models\Pole::FIELD_TYPES as $value => $label)
                <option value="{{ $value }}" @selected(($item['type'] ?? 'select') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
</div>
<label class="mt-3 block">
    <span class="field-label">Choix proposés <span class="font-normal text-slate-500">(un par ligne — pour les listes et cases à cocher)</span></span>
    <textarea name="{{ $prefix }}[options_text]" rows="3" class="field">{{ implode("\n", array_values(\App\Models\Pole::optionsMap($item['options'] ?? []))) }}</textarea>
</label>
<label class="mt-3 flex items-center gap-2.5 text-sm text-slate-700">
    <input type="hidden" name="{{ $prefix }}[required]" value="0">
    <input type="checkbox" name="{{ $prefix }}[required]" value="1" class="size-4 rounded accent-brand-700" @checked($item['required'] ?? false)> Réponse obligatoire
</label>
