@php
    $online = $downloads->filter->isVisible()->count();
    $filters = [
        '' => ['Tous', $downloads->count()],
        'enligne' => ['En ligne', $online],
        'masque' => ['Masqués', $downloads->count() - $online],
    ];
@endphp
<x-layouts.admin title="Modèles Excel">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Modèles Excel</h1>
            <p class="mt-1 text-sm text-slate-500">Gratuits : à télécharger contre nom, WhatsApp et e-mail (chaque téléchargement arrive dans les demandes). Payants : chaque achat arrive dans les commandes.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('downloads.index') }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Page publique</a>
            <a href="{{ route('admin.downloads.create') }}" class="btn-accent">+ Nouveau modèle</a>
        </div>
    </x-slot:header>

    <div>
        <x-admin.toolbar placeholder="Rechercher un modèle…" :filters="$filters" />

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($downloads as $download)
                @php $pole = $download->pole ? (\App\Support\Poles::find($download->pole)['short'] ?? null) : null; @endphp
                <article data-search="{{ $download->title }} {{ $download->file_name }}"
                         data-filter="{{ $download->isVisible() ? 'enligne' : 'masque' }}"
                         class="card group flex flex-col overflow-hidden transition hover:shadow-lg">
                    <a href="{{ route('admin.downloads.edit', $download) }}" class="relative block aspect-[16/9] overflow-hidden bg-slate-100">
                        @if ($download->image)
                            <img src="{{ $download->imageUrl() }}" alt="" class="size-full object-cover object-top transition duration-500 group-hover:scale-105" loading="lazy">
                        @else
                            <x-illustration name="dashboards" class="size-full" />
                        @endif
                        <span class="absolute top-3 right-3 rounded-full {{ $download->isPaid() ? 'bg-brand-800' : 'bg-green-700' }} px-2.5 py-1 text-xs font-semibold text-white shadow">{{ $download->priceLabel() }}</span>
                        @if (! $download->file_path)<span class="absolute top-3 left-3 rounded-full bg-amber-500 px-2.5 py-1 text-xs font-semibold text-white shadow">Fichier manquant</span>@endif
                    </a>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            @if ($pole)<span class="rounded-full bg-brand-50 px-2.5 py-1 font-semibold text-brand-700">{{ $pole }}</span>@endif
                            @if ($download->file_path)<a href="{{ route('admin.downloads.file', $download) }}" class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-slate-600 hover:bg-brand-50 hover:text-brand-700" title="Télécharger le fichier"><x-icon name="download" class="size-3.5" />{{ $download->fileLabel() }}</a>@endif
                        </div>
                        <a href="{{ route('admin.downloads.edit', $download) }}" class="mt-2 font-display text-lg leading-snug font-semibold text-ink hover:text-brand-700">{{ $download->title }}</a>
                        <dl class="mt-3 grid grid-cols-2 gap-2 text-center text-xs">
                            @if ($download->isPaid() || $download->paid_orders_count)
                                <a href="{{ route('admin.orders.index', ['modele' => $download->id]) }}" class="rounded-xl bg-slate-50 px-2 py-2 hover:bg-brand-50">
                                    <dt class="text-slate-500">Ventes</dt>
                                    <dd class="font-display text-lg font-semibold text-ink">{{ $download->paid_orders_count }}@if ($download->pending_orders_count)<span class="ml-1 rounded-full bg-amber-500 px-1.5 py-0.5 align-middle text-[10px] text-white">{{ $download->pending_orders_count }} à payer</span>@endif</dd>
                                </a>
                            @else
                                <a href="{{ route('admin.quotes.index', ['modele' => $download->id]) }}" class="rounded-xl bg-slate-50 px-2 py-2 hover:bg-brand-50">
                                    <dt class="text-slate-500">Prospects</dt>
                                    <dd class="font-display text-lg font-semibold text-ink">{{ $download->leads_count }}@if ($download->new_leads_count)<span class="ml-1 rounded-full bg-accent-500 px-1.5 py-0.5 align-middle text-[10px] text-white">{{ $download->new_leads_count }} nouv.</span>@endif</dd>
                                </a>
                            @endif
                            <div class="rounded-xl bg-slate-50 px-2 py-2">
                                <dt class="text-slate-500">Téléchargements</dt>
                                <dd class="font-display text-lg font-semibold text-ink">{{ $download->downloads_count }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                        <x-admin.visibility type="modeles" :record="$download" />
                        <a href="{{ route('admin.downloads.edit', $download) }}" class="btn-outline !px-4 !py-2 text-sm">Modifier</a>
                    </div>
                </article>
            @empty
                <x-admin.empty icon="download" title="Aucun modèle gratuit" text="Ajoutez un premier modèle Excel : les visiteurs le téléchargent en laissant leurs coordonnées, et vous les recontactez." class="sm:col-span-2 xl:col-span-3">
                    <a href="{{ route('admin.downloads.create') }}" class="btn-accent">+ Nouveau modèle</a>
                </x-admin.empty>
            @endforelse
        </div>
        <p data-list-empty hidden class="card mt-5 p-10 text-center text-sm text-slate-500">Aucun modèle ne correspond.</p>
    </div>
</x-layouts.admin>
