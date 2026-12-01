{{-- Élément d'une simple ligne de texte --}}
<input name="{{ $prefix }}" class="field" value="{{ is_string($item) ? $item : '' }}" maxlength="80" aria-label="Texte">
