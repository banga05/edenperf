@props(['name', 'checked' => false, 'label', 'help' => null])
<label class="flex cursor-pointer items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition has-[:checked]:border-brand-200 has-[:checked]:bg-brand-50/50">
    <span>
        <span class="block text-sm font-medium text-ink">{{ $label }}</span>
        @if ($help)<span class="mt-0.5 block text-xs text-slate-500">{{ $help }}</span>@endif
    </span>
    <span class="relative inline-flex shrink-0">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) class="peer sr-only">
        <span class="h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-brand-700 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100"></span>
        <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
    </span>
</label>
