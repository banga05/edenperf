@props(['project'])
<article class="reveal group relative flex flex-col">
    <a href="{{ route('projects.show', $project) }}" class="relative block overflow-hidden rounded-3xl bg-gradient-to-br from-brand-100 via-brand-50 to-accent-50 p-5 pb-0 transition duration-300 group-hover:shadow-[0_30px_60px_-30px_rgb(3_50_156/0.45)] sm:p-7 sm:pb-0" tabindex="-1" aria-hidden="true">
        <x-browser-frame :url="$project->url" class="rounded-b-none border-b-0 shadow-xl transition duration-500 group-hover:-translate-y-2">
            @if ($project->cover)
                <img {{ \App\Support\Media::img($project->cover, '(min-width: 1024px) 580px, 100vw', ['alt' => '', 'loading' => 'lazy']) }} class="aspect-[16/9] w-full object-cover object-top">
            @else
                <x-illustration name="school" class="aspect-[16/9] w-full" />
            @endif
        </x-browser-frame>
    </a>
    <div class="flex flex-1 flex-col pt-6">
        @if ($project->tags)
            <div class="flex flex-wrap gap-1.5">
                @foreach (array_slice($project->tags, 0, 3) as $tag)
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">{{ $tag }}</span>
                @endforeach
            </div>
        @endif
        <h3 class="mt-3 text-xl leading-snug font-semibold">
            <a href="{{ route('projects.show', $project) }}" class="transition hover:text-brand-700">{{ \App\Support\Site::fr($project->title) }}</a>
        </h3>
        <p class="mt-2 flex-1 leading-relaxed">{{ \App\Support\Site::fr($project->summary) }}</p>
        <a href="{{ route('projects.show', $project) }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
            Voir l'étude de cas <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
        </a>
    </div>
</article>
