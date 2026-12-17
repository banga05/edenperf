<div class="rounded-2xl border border-slate-200 p-3 sm:p-4" data-estimate-line>
    <div class="grid gap-3 sm:grid-cols-[1fr_5.5rem_9rem_auto] sm:items-end">
        <label class="block"><span class="field-label !text-xs">Prestation</span>
            <input name="lines[{{ $i }}][label]" class="field" maxlength="190" value="{{ $l['label'] ?? '' }}" placeholder="Ex. : Conception du site vitrine (5 pages)"></label>
        <div class="grid grid-cols-2 gap-3 sm:contents">
            <label class="block"><span class="field-label !text-xs">Qté</span>
                <input name="lines[{{ $i }}][qty]" class="field text-right" inputmode="decimal" value="{{ isset($l['qty']) ? \App\Models\Estimate::qtyLabel((float) str_replace(',', '.', (string) $l['qty'])) : 1 }}" data-qty></label>
            <label class="block"><span class="field-label !text-xs">Prix unitaire (F)</span>
                <input name="lines[{{ $i }}][price]" class="field text-right" inputmode="numeric" value="{{ $l['price'] ?? '' }}" placeholder="0" data-price></label>
        </div>
        <button type="button" class="flex h-11 items-center justify-center gap-1 rounded-xl px-3 text-sm text-slate-400 hover:bg-red-50 hover:text-red-600" data-estimate-remove title="Supprimer la ligne" aria-label="Supprimer la ligne"><x-icon name="trash" class="size-4" /><span class="sm:hidden">Supprimer</span></button>
    </div>
    <label class="mt-3 block"><span class="sr-only">Détail</span>
        <textarea name="lines[{{ $i }}][detail]" rows="1" class="field !min-h-0 text-sm" maxlength="1000" placeholder="Détail (facultatif) : ce qui est inclus, délai…">{{ $l['detail'] ?? '' }}</textarea></label>
    <p class="mt-2 text-right text-xs text-slate-500">Montant : <strong class="text-ink" data-line-total>0 F CFA</strong></p>
</div>
