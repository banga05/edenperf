@props(['name' => 'slug', 'prefix', 'value' => null, 'label' => 'Adresse de la page', 'help' => 'Laissez vide : elle est créée à partir du titre. La changer casse les liens déjà partagés.'])
<label class="block">
    <span class="field-label">{{ $label }}</span>
    <span class="flex items-center overflow-hidden rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
        <span class="max-w-[45%] shrink-0 truncate border-r border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">{{ $prefix }}</span>
        <input name="{{ $name }}" data-seo-slug class="w-full min-w-0 border-0 bg-transparent px-3 py-3 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ old($name, $value) }}" placeholder="automatique">
    </span>
    @if ($help)<span class="mt-1.5 block text-xs text-slate-500">{{ $help }}</span>@endif
    @error($name) <span class="field-error block">{{ $message }}</span> @enderror
</label>
