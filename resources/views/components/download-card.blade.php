@props(['download'])
{{-- Carte d'un modèle Excel, gratuit ou payant (page Modèles, page du pôle). --}}
<article class="card card-hover reveal group flex flex-col overflow-hidden">
    <a href="{{ route('downloads.show', $download) }}" class="relative block aspect-[16/9] overflow-hidden bg-gradient-to-br from-brand-50 to-accent-50" tabindex="-1" aria-hidden="true">
        @if ($download->image)
            <img {{ \App\Support\Media::img($download->image, '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="size-full object-cover object-top transition duration-500 group-hover:scale-105">
        @else
            <x-illustration name="dashboards" :bg="false" class="size-full p-6" />
        @endif
        @if ($download->isPaid())
            <span class="absolute top-4 left-4 rounded-full bg-brand-800 px-3 py-1 text-xs font-semibold text-white shadow">{{ $download->priceLabel() }}</span>
        @else
            <span class="absolute top-4 left-4 rounded-full bg-green-700 px-3 py-1 text-xs font-semibold text-white shadow">Gratuit</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-6">
        @if ($download->file_name)
            <span class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $download->fileLabel() }}</span>
        @endif
        <h3 class="mt-2 text-xl leading-snug font-semibold">
            <a href="{{ route('downloads.show', $download) }}" class="transition hover:text-brand-700">{{ \App\Support\Site::fr($download->title) }}</a>
        </h3>
        <p class="mt-2 flex-1 leading-relaxed">{{ \App\Support\Site::fr($download->summary) }}</p>
        <a href="{{ route('downloads.show', $download) }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
            @if ($download->isPaid())Découvrir et acheter <x-icon name="arrow-right" class="size-4" />@else Télécharger gratuitement <x-icon name="download" class="size-4" />@endif
        </a>
    </div>
</article>
