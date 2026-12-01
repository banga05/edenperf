@php
    $forLabels = ['devis' => 'Devis', 'inscription' => 'Inscriptions', 'tous' => 'Devis et inscriptions'];
    $for = $item['for'] ?? 'devis';
    $isNew = empty($item);
    $hasError = is_numeric($index) && ($errors->has("message_templates.$index.label") || $errors->has("message_templates.$index.text"));
@endphp
<details class="group/tpl" @if ($isNew || $hasError) open @endif data-template-item>
    <summary class="flex cursor-pointer list-none items-center gap-3 [&::-webkit-details-marker]:hidden">
        <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-ink" data-tpl-title>{{ $item['label'] ?? 'Nouveau modèle' }}</span>
                <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-brand-700 ring-1 ring-brand-100" data-tpl-for>{{ $forLabels[$for] }}</span>
            </span>
            <span class="mt-0.5 block truncate text-sm text-slate-500 group-open/tpl:hidden" data-tpl-excerpt>{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $item['text'] ?? ''), 110) }}</span>
        </span>
        <x-icon name="chevron-down" class="size-4 shrink-0 text-slate-400 transition group-open/tpl:rotate-180" />
    </summary>

    <div class="mt-4 space-y-3">
        <div class="grid gap-3 sm:grid-cols-[1fr_13rem]">
            <label class="block"><span class="field-label">Nom du modèle</span>
                <input name="{{ $prefix }}[label]" class="field" maxlength="60" value="{{ $item['label'] ?? '' }}" placeholder="Ex. : Relance du devis" required data-tpl-input="title"></label>
            <label class="block"><span class="field-label">Proposé sur les fiches</span>
                <select name="{{ $prefix }}[for]" class="field" data-tpl-input="for">
                    @foreach ($forLabels as $v => $l)
                        <option value="{{ $v }}" @selected($for === $v)>{{ $l }}</option>
                    @endforeach
                </select></label>
        </div>
        <label class="block"><span class="field-label">Texte du message</span>
            <textarea name="{{ $prefix }}[text]" rows="7" class="field text-sm leading-relaxed" maxlength="2000" required data-tpl-input="text" data-var-target>{{ $item['text'] ?? "Bonjour {prenom},\n\n\n\n{signature}" }}</textarea></label>
    </div>
</details>
