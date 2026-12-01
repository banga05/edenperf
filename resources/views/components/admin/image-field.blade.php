@props([
    'name',                 // champ fichier, ex. « cover_file »
    'current' => null,      // URL de l'image actuelle
    'remove' => null,       // case « retirer », ex. « remove_cover »
    'label' => 'Image',
    'help' => 'JPG, PNG ou WebP, 5 Mo maximum.',
    'aspect' => 'aspect-[16/9]',
    'fit' => 'object-cover',
])
{{-- Image : zone cliquable / glisser-déposer avec aperçu immédiat. --}}
@php $pid = 'img-'.\Illuminate\Support\Str::slug($name).'-'.\Illuminate\Support\Str::random(4); @endphp
<div {{ $attributes }}>
    <span class="field-label">{{ $label }}</span>
    <label data-dropzone class="group relative flex {{ $aspect }} w-full cursor-pointer items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 transition hover:border-brand-400 hover:bg-brand-50/40 data-[drag]:border-brand-600 data-[drag]:bg-brand-50">
        <img id="{{ $pid }}" src="{{ $current }}" alt="" @if (! $current) hidden @endif class="absolute inset-0 size-full {{ $fit }} {{ $fit === 'object-contain' ? 'bg-white p-3' : '' }}">
        <span data-placeholder @if ($current) hidden @endif class="flex flex-col items-center gap-2 px-4 text-center text-slate-500">
            <span class="flex size-11 items-center justify-center rounded-full bg-white text-brand-600 shadow-sm ring-1 ring-slate-200"><x-icon name="sparkles" class="size-5" /></span>
            <span class="text-sm font-medium text-ink">Choisir une image</span>
            <span class="text-xs">ou la glisser ici</span>
        </span>
        <span @if (! $current) hidden @endif data-change-hint class="absolute right-2 bottom-2 rounded-full bg-brand-950/80 px-3 py-1 text-xs font-semibold text-white opacity-90 backdrop-blur transition group-hover:opacity-100">Changer</span>
        <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" data-preview="{{ $pid }}" class="sr-only">
    </label>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500">{{ $help }}</p>
        @if ($current && $remove)
            <label class="flex items-center gap-2 text-xs font-medium text-red-600"><input type="checkbox" name="{{ $remove }}" value="1" class="size-4 accent-red-600"> Retirer l'image</label>
        @endif
    </div>
    @error($name) <p class="field-error">{{ $message }}</p> @enderror
</div>
