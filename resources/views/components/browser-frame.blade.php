@props(['url' => null])
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-slate-200 bg-white']) }}>
    <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50 px-3.5 py-2.5">
        <span class="size-2.5 rounded-full bg-[#ff5f57]"></span>
        <span class="size-2.5 rounded-full bg-[#febc2e]"></span>
        <span class="size-2.5 rounded-full bg-[#28c840]"></span>
        @if ($url)
            <span class="ml-2 truncate rounded-md bg-white px-2.5 py-0.5 text-[11px] text-slate-500 ring-1 ring-slate-200">{{ preg_replace('#^https?://#', '', $url) }}</span>
        @endif
    </div>
    {{ $slot }}
</div>
