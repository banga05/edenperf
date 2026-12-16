@props(['post', 'large' => false])
<article {{ $attributes->class(['reveal group relative flex flex-col', 'lg:flex-row lg:items-center lg:gap-10' => $large]) }}>
    <a href="{{ route('blog.show', $post) }}" @class(['relative block overflow-hidden rounded-3xl bg-gradient-to-br from-brand-100 to-accent-50', 'lg:w-[55%] lg:shrink-0' => $large]) tabindex="-1" aria-hidden="true">
        @if ($post->cover)
            <img {{ \App\Support\Media::img($post->cover, '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <div class="flex aspect-[16/10] w-full items-center justify-center"><x-icon name="book" class="size-14 text-brand-300" /></div>
        @endif
        @if ($post->category)
            <span class="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm backdrop-blur">{{ $post->category->name }}</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col pt-5 {{ $large ? 'lg:pt-0' : '' }}">
        <p class="flex items-center gap-2 text-sm text-slate-500">
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time>
            <span class="size-1 rounded-full bg-slate-300"></span>
            {{ $post->readingTime() }} min de lecture
        </p>
        <h3 @class(['mt-2 leading-snug font-semibold', 'text-2xl sm:text-3xl' => $large, 'text-xl' => ! $large])>
            <a href="{{ route('blog.show', $post) }}" class="transition hover:text-brand-700">{{ \App\Support\Site::fr($post->title) }}</a>
        </h3>
        <p @class(['mt-3 leading-relaxed', 'line-clamp-3' => ! $large])>{{ \App\Support\Site::fr($post->excerpt) }}</p>
        <a href="{{ route('blog.show', $post) }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
            Lire l'article <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
        </a>
    </div>
</article>
