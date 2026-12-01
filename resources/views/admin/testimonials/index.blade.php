<x-layouts.admin title="Témoignages">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Témoignages</h1>
            <p class="mt-1 text-sm text-slate-500">Avis clients affichés sur l'accueil et les pages des pôles.</p>
        </div>
        <a href="{{ route('admin.testimonials.create') }}" class="btn-accent">+ Nouveau témoignage</a>
    </x-slot:header>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($testimonials as $t)
            <a href="{{ route('admin.testimonials.edit', $t) }}" class="card card-hover flex flex-col p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    @if ($t->logo)
                        <img src="{{ \App\Support\Media::url($t->logo) }}" alt="" class="size-11 rounded-xl border border-slate-200 bg-white object-contain p-1">
                    @else
                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-700 font-display font-semibold text-white">{{ $t->initials() }}</span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold text-ink">{{ $t->name }}</span>
                        <span class="block truncate text-sm text-slate-500">{{ $t->role }}</span>
                    </span>
                    <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-green-50 text-green-700' => $t->is_published, 'bg-slate-100 text-slate-600' => ! $t->is_published])>{{ $t->is_published ? 'En ligne' : 'Masqué' }}</span>
                </div>
                <p class="mt-4 line-clamp-3 text-sm leading-relaxed text-slate-600">« {{ $t->quote }} »</p>
                <p class="mt-3 text-xs text-slate-400">{{ $t->pole ? (\App\Support\Poles::find($t->pole)['name'] ?? $t->pole) : 'Général' }} · ordre {{ $t->position }}</p>
            </a>
        @empty
            <div class="card p-10 text-center text-slate-500 md:col-span-2">Aucun témoignage.</div>
        @endforelse
    </div>
</x-layouts.admin>
