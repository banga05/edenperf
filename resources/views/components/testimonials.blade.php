@props(['testimonials', 'columns' => 3])
@if ($testimonials->isNotEmpty())
    <div {{ $attributes->class(['grid gap-6 md:grid-cols-2', 'lg:grid-cols-3' => $columns >= 3 && $testimonials->count() >= 3]) }}>
        @foreach ($testimonials as $t)
            <figure class="card reveal group relative flex flex-col overflow-hidden p-7 sm:p-8" style="--delay: {{ $loop->index * 90 }}ms">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $loop->odd ? 'from-brand-700 to-brand-400' : 'from-accent-500 to-accent-300' }}"></div>
                <div class="flex items-center justify-between">
                    <x-icon name="quote" class="size-10 {{ $loop->odd ? 'text-brand-100' : 'text-accent-100' }}" />
                    @if ($t->rating)
                        <div class="flex gap-0.5 text-amber-400" role="img" aria-label="{{ $t->rating }} sur 5">
                            @for ($i = 0; $i < $t->rating; $i++) <x-icon name="star" class="size-4" /> @endfor
                        </div>
                    @endif
                </div>
                <blockquote class="mt-5 flex-1 text-[15px] leading-relaxed text-slate-700 sm:text-base">« {{ $t->quote }} »</blockquote>
                <figcaption class="mt-7 flex items-center gap-4 border-t border-slate-100 pt-6">
                    @if ($t->logo)
                        <img src="{{ \App\Support\Media::url($t->logo) }}" alt="" width="52" height="52" loading="lazy" class="size-13 rounded-2xl border border-slate-200 bg-white object-contain p-1.5">
                    @else
                        <span class="flex size-13 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 font-display text-lg font-semibold text-white">{{ $t->initials() }}</span>
                    @endif
                    <span>
                        <span class="block font-display text-lg font-semibold text-ink">{{ $t->name }}</span>
                        @if ($t->role) <span class="block text-sm text-slate-500">{{ $t->role }}</span> @endif
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif
