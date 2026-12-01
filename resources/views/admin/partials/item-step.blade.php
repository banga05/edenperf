{{-- Étape « titre + texte » (déroulé d'un pôle) --}}
<label class="block">
    <span class="field-label">Titre de l'étape</span>
    <input name="{{ $prefix }}[title]" class="field" value="{{ $item['title'] ?? '' }}" maxlength="120">
</label>
<label class="mt-3 block">
    <span class="field-label">Texte</span>
    <textarea name="{{ $prefix }}[text]" rows="2" class="field" maxlength="600">{{ $item['text'] ?? '' }}</textarea>
</label>
