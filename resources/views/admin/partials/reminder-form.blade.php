<form method="POST" action="{{ $record->followUpRoute('remind') }}" class="space-y-3" data-once>
    @csrf
    @method('PUT')
    <label class="block"><span class="field-label">Motif (facultatif)</span>
        <input name="remind_note" class="field" maxlength="190" value="{{ old('remind_note', $record->remind_note) }}" placeholder="Ex. : rappeler pour savoir s'il a lu le devis"></label>
    <div>
        <span class="field-label">Quand ?</span>
        <div class="grid grid-cols-3 gap-2">
            @foreach (['demain' => 'Demain 9 h', '3j' => 'Dans 3 jours', '7j' => 'Dans 1 semaine'] as $value => $label)
                <button type="submit" name="preset" value="{{ $value }}" class="btn border border-slate-200 bg-white !px-2 text-sm text-slate-700 hover:border-brand-600 hover:text-brand-700">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <div class="flex flex-col gap-2 sm:flex-row">
        <label class="block flex-1"><span class="sr-only">Autre date et heure</span>
            <input type="datetime-local" name="remind_at" class="field" value="{{ old('remind_at') }}" min="{{ now('Africa/Dakar')->format('Y-m-d\TH:i') }}" aria-invalid="{{ $errors->has('remind_at') ? 'true' : 'false' }}"></label>
        <button type="submit" class="btn-primary">Autre date : programmer</button>
    </div>
    @error('remind_at') <p class="field-error">{{ $message }}</p> @enderror
    @error('remind_note') <p class="field-error">{{ $message }}</p> @enderror
</form>
