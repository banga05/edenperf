<x-layouts.admin title="Pages du site">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Pages du site</h1>
            <p class="mt-1 text-sm text-slate-500">Modifiez les textes et images du site public. Les pôles, réalisations, témoignages et FAQ ont leur propre menu.</p>
        </div>
    </x-slot:header>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($pages as $slug => $p)
            <a href="{{ route('admin.pages.edit', $slug) }}" class="card card-hover flex items-start gap-4 p-5 sm:p-6">
                <span class="icon-tile !size-11"><x-icon :name="$p['icon']" class="size-5" /></span>
                <span>
                    <span class="block font-semibold text-ink">{{ $p['title'] }}</span>
                    <span class="mt-1 block text-sm text-slate-500">{{ $p['text'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
</x-layouts.admin>
