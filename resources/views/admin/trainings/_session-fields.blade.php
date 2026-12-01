{{-- Champs d'une session (ajout et modification) --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
    <label class="block"><span class="field-label">Début *</span><input type="date" name="starts_on" class="field" required value="{{ $s->starts_on?->format('Y-m-d') }}"></label>
    <label class="block"><span class="field-label">Fin</span><input type="date" name="ends_on" class="field" value="{{ $s->ends_on?->format('Y-m-d') }}"></label>
    <label class="block"><span class="field-label">Places *</span><input type="number" name="seats" min="1" max="500" inputmode="numeric" class="field" required value="{{ $s->seats }}"></label>
    <label class="block"><span class="field-label">Format</span>
        <select name="format" class="field">@foreach (\App\Models\TrainingSession::FORMATS as $key => $label)<option value="{{ $key }}" @selected($s->format === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="col-span-2 block"><span class="field-label">Horaires</span><input name="schedule" class="field" maxlength="120" value="{{ $s->schedule }}" placeholder="Ex. : samedis, 9 h – 13 h"></label>
    <label class="col-span-2 block"><span class="field-label">Prix de cette session</span>
        <span class="flex items-center overflow-hidden rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
            <input name="price" inputmode="numeric" class="w-full min-w-0 border-0 bg-transparent px-4 py-3 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ $s->price }}" placeholder="Prix de la formation">
            <span class="border-l border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">FCFA</span>
        </span></label>
    <label class="col-span-2 block sm:col-span-4"><span class="field-label">Lieu</span><input name="location" class="field" maxlength="160" value="{{ $s->location }}"></label>
    <label class="col-span-2 block sm:col-span-4"><span class="field-label">Note interne <span class="font-normal text-slate-500">(non affichée sur le site)</span></span><input name="notes" class="field" maxlength="300" value="{{ $s->notes }}"></label>
</div>
<x-admin.toggle name="is_open" :checked="(bool) $s->is_open" label="Inscriptions ouvertes" help="Fermées : la session reste affichée mais on ne peut plus s'y inscrire." />
