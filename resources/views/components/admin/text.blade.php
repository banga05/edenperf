@props(['name', 'label', 'value' => null, 'max' => 160, 'rows' => null, 'help' => null, 'required' => false])
{{-- Champ texte (ou zone de texte si « rows ») avec libellé --}}
<label {{ $attributes->merge(['class' => 'block']) }}>
    <span class="field-label">{{ $label }}@if ($required) *@endif @if ($help)<span class="font-normal text-slate-500">({{ $help }})</span>@endif</span>
    @if ($rows)
        <textarea name="{{ $name }}" rows="{{ $rows }}" class="field" maxlength="{{ $max }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}">{{ old($name, $value) }}</textarea>
    @else
        <input name="{{ $name }}" class="field" value="{{ old($name, $value) }}" maxlength="{{ $max }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}">
    @endif
</label>
