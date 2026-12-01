{{-- Élément « icône + titre + texte » (offres d'un pôle, « Pourquoi nous », étapes de la méthode) --}}
<div class="grid gap-3 sm:grid-cols-[12rem_1fr]">
    <label class="block">
        <span class="field-label">Icône</span>
        <select name="{{ $prefix }}[icon]" class="field">
            @foreach (\App\Support\Icons::CHOICES as $value => $label)
                <option value="{{ $value }}" @selected(($item['icon'] ?? 'check') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="block">
        <span class="field-label">Titre</span>
        <input name="{{ $prefix }}[title]" class="field" value="{{ $item['title'] ?? '' }}" maxlength="120">
    </label>
</div>
<label class="mt-3 block">
    <span class="field-label">Texte</span>
    <textarea name="{{ $prefix }}[text]" rows="2" class="field" maxlength="600">{{ $item['text'] ?? '' }}</textarea>
</label>
