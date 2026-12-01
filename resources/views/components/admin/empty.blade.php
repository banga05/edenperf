@props(['icon' => 'sparkles', 'title', 'text' => null])
<div {{ $attributes->class(['card flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-7" /></span>
    <p class="mt-4 font-semibold text-ink">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
