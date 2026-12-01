@php
    $poles = \App\Support\Poles::all();
    $groups = $faqs->groupBy(fn ($f) => $f->pole ?: 'general');
    $order = collect(['general'])->merge(array_keys($poles))->merge($groups->keys())->unique()->filter(fn ($k) => $groups->has($k));
    $groupName = fn ($key) => $key === 'general' ? 'Accueil et Contact' : 'Page '.($poles[$key]['name'] ?? $key);
    $filters = ['' => ['Toutes', $faqs->count()], 'general' => ['Générales', $groups->get('general')?->count() ?? 0]]
        + collect($poles)->map(fn ($p, $key) => [$p['short'], $groups->get($key)?->count() ?? 0])->all()
        + ['masque' => ['Masquées', $faqs->where('is_published', false)->count()]];
@endphp
<x-layouts.admin title="FAQ">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Questions fréquentes</h1>
            <p class="mt-1 text-sm text-slate-500">Les réponses aux questions que vos clients se posent, page par page.</p>
        </div>
        <a href="{{ route('admin.faqs.create') }}" class="btn-accent">+ Nouvelle question</a>
    </x-slot:header>

    <div>
        <x-admin.toolbar placeholder="Rechercher dans les questions et réponses…" :filters="$filters" />

        @if ($pole)
            {{-- Arrivée avec un filtre (?pole=…) : on le présélectionne --}}
            <span hidden data-preselect-filter="{{ $pole }}"></span>
        @endif

        <div class="space-y-6">
            @forelse ($order as $key)
                <section data-list-group class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5 sm:px-6">
                        <h2 class="flex min-w-0 items-center gap-2 font-semibold text-ink">
                            <x-icon :name="$key === 'general' ? 'layout' : ($poles[$key]['icon'] ?? 'cube')" class="size-4 shrink-0 text-brand-600" />
                            <span class="truncate">{{ $groupName($key) }}</span> <span class="shrink-0 text-sm font-normal text-slate-500">{{ $groups[$key]->count() }}</span>
                        </h2>
                        <a href="{{ route('admin.faqs.create', array_filter(['pole' => $key !== 'general' ? $key : null])) }}" class="shrink-0 text-sm font-semibold whitespace-nowrap text-brand-700 hover:underline">+ Ajouter</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($groups[$key] as $faq)
                            <details data-search="{{ $faq->question }} {{ $faq->answer }}" data-filter="{{ $key }}{{ $faq->is_published ? '' : ' masque' }}" class="group">
                                <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 hover:bg-slate-50 sm:px-6 [&::-webkit-details-marker]:hidden">
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-500">{{ $faq->position }}</span>
                                    <span @class(['min-w-0 flex-1 font-medium', 'text-ink' => $faq->is_published, 'text-slate-400' => ! $faq->is_published])>{{ $faq->question }}</span>
                                    @unless ($faq->is_published)<span class="hidden rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 sm:inline">Masquée</span>@endunless
                                    <x-icon name="chevron-down" class="size-4 shrink-0 text-slate-400 transition group-open:rotate-180" />
                                </summary>
                                <div class="px-5 pb-5 sm:pr-6 sm:pl-[3.75rem]">
                                    <p class="text-sm leading-relaxed whitespace-pre-line text-slate-600">{{ $faq->answer }}</p>
                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                                        <x-admin.visibility type="faq" :record="$faq" on="Visible" off="Masquée" />
                                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="btn-outline !px-4 !py-2 text-sm"><x-icon name="pencil" class="size-4" /> Modifier</a>
                                    </div>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @empty
                <x-admin.empty icon="chat" title="Aucune question" text="Ajoutez les questions qu'on vous pose le plus souvent : prix, délais, paiement…">
                    <a href="{{ route('admin.faqs.create') }}" class="btn-accent">+ Nouvelle question</a>
                </x-admin.empty>
            @endforelse
        </div>
        <p data-list-empty hidden class="card mt-5 p-10 text-center text-sm text-slate-500">Aucune question ne correspond.</p>
    </div>
</x-layouts.admin>
