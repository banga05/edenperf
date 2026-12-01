@props(['faqs'])
@if ($faqs->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>
        @foreach ($faqs as $faq)
            <details class="group rounded-2xl border border-slate-200 bg-white px-5 transition open:border-brand-200 open:shadow-[0_16px_40px_-20px_rgb(3_50_156/0.25)] sm:px-7" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 text-left font-display text-[17px] font-medium text-ink [&::-webkit-details-marker]:hidden">
                    <span>{{ $faq->question }}</span>
                    <span class="relative flex size-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-brand-700 transition group-open:rotate-45 group-open:border-brand-700 group-open:bg-brand-700 group-open:text-white">
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                </summary>
                <p class="-mt-1 pr-10 pb-6 leading-relaxed text-slate-600">{{ $faq->answer }}</p>
            </details>
        @endforeach
    </div>
@endif
