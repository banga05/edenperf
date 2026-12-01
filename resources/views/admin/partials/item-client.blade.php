{{-- Logo client (bandeau « Ils nous font confiance ») --}}
<input type="hidden" name="{{ $prefix }}[logo]" value="{{ $item['logo'] ?? '' }}">
<div class="flex items-center gap-4">
    @if (! empty($item['logo']))
        <img src="{{ \App\Support\Media::url($item['logo']) }}" alt="" class="size-14 shrink-0 rounded-full border border-slate-200 bg-white object-contain p-1">
    @else
        <span class="flex size-14 shrink-0 items-center justify-center rounded-full border border-dashed border-slate-300 text-xs text-slate-400">logo</span>
    @endif
    <div class="grid flex-1 gap-3 sm:grid-cols-2">
        <label class="block">
            <span class="field-label">Nom du client</span>
            <input name="{{ $prefix }}[name]" class="field" value="{{ $item['name'] ?? '' }}" maxlength="120">
        </label>
        <label class="block">
            <span class="field-label">{{ empty($item['logo']) ? 'Logo' : 'Remplacer le logo' }}</span>
            <input type="file" name="{{ $prefix }}[logo_file]" accept="image/jpeg,image/png,image/webp" class="block w-full pt-2 text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
        </label>
    </div>
</div>
