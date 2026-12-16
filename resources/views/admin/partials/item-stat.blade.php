{{-- Chiffre clé d'une réalisation : valeur + libellé --}}
<div class="grid gap-3 sm:grid-cols-[9rem_1fr]">
    <label class="block"><span class="field-label">Chiffre</span>
        <input name="{{ $prefix }}[value]" class="field font-display !text-lg font-semibold" maxlength="20" value="{{ $item['value'] ?? '' }}" placeholder="Ex. : 400"></label>
    <label class="block"><span class="field-label">Ce qu'il mesure</span>
        <input name="{{ $prefix }}[label]" class="field" maxlength="80" value="{{ $item['label'] ?? '' }}" placeholder="Ex. : commandes en ligne par mois"></label>
</div>
