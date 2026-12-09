@php
    use App\Models\QuoteRequest;

    $statusStyles = [
        'nouveau' => 'bg-accent-100 text-accent-700 ring-accent-200',
        'contacte' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'devis_envoye' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'gagne' => 'bg-green-50 text-green-700 ring-green-200',
        'perdu' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $dots = ['nouveau' => 'bg-accent-500', 'contacte' => 'bg-brand-600', 'devis_envoye' => 'bg-violet-500', 'gagne' => 'bg-green-600', 'perdu' => 'bg-slate-400'];
    $poles = \App\Support\Poles::all();
    $base = array_filter(['pole' => $filters['pole'], 'q' => $filters['search'], 'modele' => $filters['download']]);
    $hasFilters = $filters['status'] || $filters['pole'] || $filters['search'] || $filters['reminders'] || $filters['download'];
    $initials = fn ($name) => collect(preg_split('/\s+/', trim($name)))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    // Pôles + « demandes générales » (formulaire de contact)
    $poleCards = collect($poles)->map(fn ($p, $key) => ['key' => $key, 'name' => $p['short'], 'icon' => $p['icon'] ?? 'cube', 'orange' => ($p['color'] ?? '') === 'orange'])
        ->push(['key' => 'general', 'name' => 'Contact général', 'icon' => 'mail', 'orange' => false]);
@endphp
<x-layouts.admin title="Demandes">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Demandes de devis</h1>
            <p class="mt-1 text-sm text-slate-500">Les demandes reçues par le site, de la première réponse au devis gagné.</p>
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$kpis['new'], 'nouvelle(s) à traiter', 'bell', $kpis['new'] ? 'accent' : 'slate'],
        [$kpis['month'], 'reçue(s) ce mois-ci', 'calendar', 'brand'],
        [$kpis['open'], 'en cours de suivi', 'chat', 'slate'],
        [$kpis['rate'] !== null ? $kpis['rate'].' %' : '—', 'taux de réussite', 'chart', 'green'],
    ]" />

    {{-- ═══ Par pôle : filtre en un clic ═══ --}}
    <section class="mb-6">
        <h2 class="mb-3 font-semibold text-ink">Par service</h2>
        <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:px-0 lg:grid-cols-4">
            @foreach ($poleCards as $p)
                @php $stat = $byPole->get($p['key']); $active = $filters['pole'] === $p['key']; @endphp
                <a href="{{ route('admin.quotes.index', array_filter(['pole' => $active ? null : $p['key'], 'statut' => $filters['status'], 'q' => $filters['search']])) }}"
                   @class(['card card-hover flex w-56 shrink-0 snap-start items-center gap-3 p-3.5 sm:w-auto', '!ring-2 !ring-brand-600' => $active])>
                    <span class="{{ $p['orange'] ? 'icon-tile-accent' : 'icon-tile' }} !size-10 shrink-0 !rounded-xl"><x-icon :name="$p['icon']" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-ink">{{ $p['name'] }}</span>
                        <span class="block text-xs text-slate-500">{{ (int) ($stat->total ?? 0) }} demande(s)</span>
                    </span>
                    @if ((int) ($stat->fresh ?? 0))<span class="rounded-full bg-accent-500 px-2 py-0.5 text-xs font-semibold text-white" title="Nouvelles">{{ (int) $stat->fresh }}</span>@endif
                </a>
            @endforeach
            @if ((int) ($downloadLeads->total ?? 0) || $filters['download'])
                @php $active = (bool) $filters['download']; @endphp
                <a href="{{ route('admin.quotes.index', array_filter(['modele' => $active ? null : 'tous', 'statut' => $filters['status'], 'q' => $filters['search']])) }}"
                   @class(['card card-hover flex w-56 shrink-0 snap-start items-center gap-3 p-3.5 sm:w-auto', '!ring-2 !ring-brand-600' => $active])>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><x-icon name="download" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-ink">{{ $downloadName ?: 'Modèles gratuits' }}</span>
                        <span class="block text-xs text-slate-500">{{ (int) ($downloadLeads->total ?? 0) }} prospect(s)</span>
                    </span>
                    @if ((int) ($downloadLeads->fresh ?? 0))<span class="rounded-full bg-accent-500 px-2 py-0.5 text-xs font-semibold text-white" title="Nouveaux">{{ (int) $downloadLeads->fresh }}</span>@endif
                </a>
            @endif
        </div>
    </section>

    {{-- ═══ Recherche + filtres ═══ --}}
    <form method="GET" class="mb-3 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        @if ($filters['reminders'])<input type="hidden" name="relances" value="1">@endif
        @if ($filters['pole'])<input type="hidden" name="pole" value="{{ $filters['pole'] }}">@endif
        @if ($filters['download'])<input type="hidden" name="modele" value="{{ $filters['download'] }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Nom, téléphone, e-mail, entreprise…" class="field !rounded-2xl !py-3.5 !pl-12">
        </div>
        <button type="submit" class="btn-primary sm:!px-8">Rechercher</button>
    </form>
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.quotes.index', $base) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['status'] && ! $filters['reminders'], 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] || $filters['reminders']])>Toutes <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (QuoteRequest::STATUSES as $key => $label)
            <a href="{{ route('admin.quotes.index', $base + ['statut' => $key]) }}" @class(['flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['status'] === $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] !== $key])>
                <span class="size-2 rounded-full {{ $dots[$key] }}"></span>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
        <a href="{{ route('admin.quotes.index', ['relances' => 1]) }}" @class(['flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-amber-500 text-white ring-amber-500' => $filters['reminders'], 'bg-white text-amber-700 ring-amber-200 hover:bg-amber-50' => ! $filters['reminders']])><x-icon name="bell" class="size-4" /> Relances <span class="opacity-70">{{ $reminderCount }}</span></a>
        @if ($hasFilters)
            <a href="{{ route('admin.quotes.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">× Tout effacer</a>
        @endif
    </div>

    <p class="mb-3 text-sm text-slate-500">{{ $quotes->total() }} demande(s){{ $hasFilters ? ' correspondant aux filtres' : '' }}</p>

    {{-- ═══ Liste ═══ --}}
    @if ($quotes->isEmpty())
        <x-admin.empty icon="chat" :title="$hasFilters ? 'Aucune demande ne correspond' : 'Aucune demande pour le moment'"
                       :text="$hasFilters ? 'Essayez d\'autres filtres.' : 'Les demandes de devis du site arrivent ici, avec une alerte par e-mail.'">
            @if ($hasFilters)<a href="{{ route('admin.quotes.index') }}" class="btn-outline">Voir toutes les demandes</a>@endif
        </x-admin.empty>
    @else
        <div class="card divide-y divide-slate-100 overflow-hidden">
            @foreach ($quotes as $quote)
                @php $details = $quote->readableDetails(); $firstDetail = $details ? reset($details) : null; @endphp
                <div @class(['group relative flex flex-col gap-3 p-4 transition hover:bg-slate-50/80 sm:flex-row sm:items-center sm:gap-4 sm:px-5', 'bg-accent-50/30' => $quote->status === 'nouveau'])>
                    @if ($quote->status === 'nouveau')<span class="absolute inset-y-0 left-0 w-1 bg-accent-500" aria-hidden="true"></span>@endif

                    <a href="{{ route('admin.quotes.show', $quote) }}" class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 font-display text-sm font-semibold text-brand-700">{{ $initials($quote->name) }}</span>
                        <span class="min-w-0">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-ink group-hover:text-brand-700">{{ $quote->name }}</span>
                                @if ($quote->company)<span class="text-sm text-slate-500">· {{ $quote->company }}</span>@endif
                                <x-admin.reminder-chip :record="$quote" />
                                @if ($quote->download_id)<span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700"><x-icon name="download" class="size-3" /> Modèle gratuit</span>@endif
                            </span>
                            <span class="block truncate text-sm text-slate-600">
                                <span class="font-medium text-brand-700">{{ $quote->poleLabel() }}</span>@if ($firstDetail) · {{ $firstDetail }}@endif
                            </span>
                            <span class="block truncate text-xs text-slate-500">
                                @if ($quote->message)« {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $quote->message), 90) }} » · @endif reçue {{ $quote->created_at->timezone('Africa/Dakar')->diffForHumans() }}
                            </span>
                        </span>
                    </a>

                    <div class="flex items-center gap-2 pl-14 sm:pl-0">
                        {{-- Statut modifiable sur place --}}
                        @can('devis-traiter')
                        <form method="POST" action="{{ route('admin.quotes.status', $quote) }}" class="relative">
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="st-{{ $quote->id }}">Statut de {{ $quote->name }}</label>
                            <select id="st-{{ $quote->id }}" name="status" onchange="this.form.requestSubmit()"
                                    class="cursor-pointer appearance-none rounded-full py-1.5 pr-8 pl-3 text-xs font-semibold ring-1 ring-inset focus:ring-2 focus:outline-none {{ $statusStyles[$quote->status] ?? $statusStyles['perdu'] }}">
                                @foreach (QuoteRequest::STATUSES as $key => $label)<option value="{{ $key }}" @selected($quote->status === $key)>{{ $label }}</option>@endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 opacity-70" />
                        </form>
                        @else
                        <x-admin.status-badge :status="$quote->status" />
                        @endcan
                        <span class="ml-auto flex items-center gap-1 sm:ml-0">
                            <a href="{{ $quote->whatsappUrl() }}" target="_blank" rel="noopener" class="flex size-9 items-center justify-center rounded-full text-[#25D366] hover:bg-green-50" title="WhatsApp" aria-label="Écrire à {{ $quote->name }} sur WhatsApp"><x-icon name="whatsapp" class="size-5" /></a>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $quote->phone) }}" class="flex size-9 items-center justify-center rounded-full text-brand-700 hover:bg-brand-50" title="Appeler {{ $quote->phone }}" aria-label="Appeler {{ $quote->name }}"><x-icon name="phone" class="size-4" /></a>
                            <a href="{{ route('admin.quotes.show', $quote) }}" class="flex size-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-brand-700" title="Ouvrir la fiche" aria-label="Ouvrir la demande de {{ $quote->name }}"><x-icon name="arrow-right" class="size-4" /></a>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $quotes->links() }}</div>
    @endif
</x-layouts.admin>
