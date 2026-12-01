<x-layouts.admin title="FAQ">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Questions fréquentes</h1>
            <p class="mt-1 text-sm text-slate-500">Les questions « générales » apparaissent sur l'accueil et la page Contact ; les autres sur la page de leur pôle.</p>
        </div>
        <a href="{{ route('admin.faqs.create', array_filter(['pole' => $pole !== 'general' ? $pole : null])) }}" class="btn-accent">+ Nouvelle question</a>
    </x-slot:header>

    <div class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (['' => 'Toutes', 'general' => 'Générales'] + collect(\App\Support\Poles::all())->map(fn ($p) => $p['short'])->all() as $key => $label)
            <a href="{{ route('admin.faqs.index', array_filter(['pole' => $key])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => (string) $pole === (string) $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => (string) $pole !== (string) $key])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="card divide-y divide-slate-100 overflow-hidden">
        @forelse ($faqs as $faq)
            <a href="{{ route('admin.faqs.edit', $faq) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-slate-50 sm:px-6">
                <span class="min-w-0 flex-1">
                    <span class="block font-medium text-ink">{{ $faq->question }}</span>
                    <span class="mt-1 line-clamp-1 block text-sm text-slate-500">{{ $faq->answer }}</span>
                </span>
                <span class="flex shrink-0 flex-col items-end gap-1.5">
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">{{ $faq->pole ? (\App\Support\Poles::find($faq->pole)['short'] ?? $faq->pole) : 'Générale' }}</span>
                    @unless ($faq->is_published)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Masquée</span>@endunless
                </span>
            </a>
        @empty
            <p class="px-6 py-10 text-center text-sm text-slate-500">Aucune question.</p>
        @endforelse
    </div>
</x-layouts.admin>
