{{-- Champs d'une session (ajout et modification) --}}
<div class="grid gap-4 sm:grid-cols-3">
    <label class="block"><span class="field-label">Début *</span><input type="date" name="starts_on" class="field" required value="{{ $s->starts_on?->format('Y-m-d') }}"></label>
    <label class="block"><span class="field-label">Fin</span><input type="date" name="ends_on" class="field" value="{{ $s->ends_on?->format('Y-m-d') }}"></label>
    <label class="block"><span class="field-label">Places *</span><input type="number" name="seats" min="1" max="500" class="field" required value="{{ $s->seats }}"></label>
    <label class="block sm:col-span-2"><span class="field-label">Horaires</span><input name="schedule" class="field" maxlength="120" value="{{ $s->schedule }}" placeholder="Ex. : Samedis, 9 h – 13 h"></label>
    <label class="block"><span class="field-label">Format</span>
        <select name="format" class="field">@foreach (\App\Models\TrainingSession::FORMATS as $key => $label)<option value="{{ $key }}" @selected($s->format === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="block sm:col-span-2"><span class="field-label">Lieu</span><input name="location" class="field" maxlength="160" value="{{ $s->location }}"></label>
    <label class="block"><span class="field-label">Prix (FCFA) <span class="font-normal text-slate-500">(vide = prix de la formation)</span></span><input name="price" inputmode="numeric" class="field" value="{{ $s->price }}"></label>
    <label class="block sm:col-span-3"><span class="field-label">Note interne</span><input name="notes" class="field" maxlength="300" value="{{ $s->notes }}"></label>
</div>
<label class="flex items-center gap-2.5 text-sm text-slate-700">
    <input type="hidden" name="is_open" value="0">
    <input type="checkbox" name="is_open" value="1" class="size-4 rounded accent-brand-700" @checked($s->is_open)> Inscriptions ouvertes
</label>
