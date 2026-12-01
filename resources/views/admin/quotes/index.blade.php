<x-layouts.admin title="Demandes">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Demandes de devis</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $quotes->total() }} demande(s){{ array_filter($filters) ? ' correspondant aux filtres' : '' }}</p>
        </div>
    </x-slot:header>

    {{-- Filtres par statut --}}
    <div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.quotes.index', array_filter(['pole' => $filters['pole'], 'q' => $filters['search']])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['status'] && ! $filters['reminders'], 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] || $filters['reminders']])>Toutes <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (\App\Models\QuoteRequest::STATUSES as $key => $label)
            <a href="{{ route('admin.quotes.index', array_filter(['statut' => $key, 'pole' => $filters['pole'], 'q' => $filters['search']])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['status'] === $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] !== $key])>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
        <a href="{{ route('admin.quotes.index', ['relances' => 1]) }}" @class(['flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-amber-500 text-white ring-amber-500' => $filters['reminders'], 'bg-white text-amber-700 ring-amber-200 hover:bg-amber-50' => ! $filters['reminders']])><x-icon name="bell" class="size-4" /> Relances <span class="opacity-70">{{ $reminderCount }}</span></a>
    </div>

    {{-- Recherche + pôle --}}
    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        @if ($filters['reminders'])<input type="hidden" name="relances" value="1">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Nom, téléphone, e-mail, entreprise…" class="field !pl-12">
        </div>
        <select name="pole" class="field sm:!w-60" onchange="this.form.submit()">
            <option value="">Tous les pôles</option>
            @foreach (\App\Support\Poles::all() as $key => $p)
                <option value="{{ $key }}" @selected($filters['pole'] === $key)>{{ $p['name'] }}</option>
            @endforeach
            <option value="general" @selected($filters['pole'] === 'general')>Demandes générales</option>
        </select>
        <button type="submit" class="btn-primary">Rechercher</button>
    </form>

    @if ($quotes->isEmpty())
        <div class="card p-10 text-center text-slate-500">Aucune demande ne correspond.</div>
    @else
        {{-- Tableau (ordinateur) --}}
        <div class="card hidden overflow-hidden md:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr><th class="px-5 py-3 font-semibold">Contact</th><th class="px-5 py-3 font-semibold">Pôle</th><th class="px-5 py-3 font-semibold">Reçue</th><th class="px-5 py-3 font-semibold">Statut</th><th class="px-5 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($quotes as $quote)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.quotes.show', $quote) }}" class="font-medium text-ink hover:text-brand-700">{{ $quote->name }}</a>
                                <x-admin.reminder-chip :record="$quote" class="ml-1" />
                                <span class="block text-slate-500">{{ $quote->phone }}@if ($quote->company) · {{ $quote->company }}@endif</span>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $quote->poleLabel() }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-500" title="{{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y H:i') }}">{{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y') }}</td>
                            <td class="px-5 py-4"><x-admin.status-badge :status="$quote->status" /></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('admin.quotes.show', $quote) }}" class="font-semibold text-brand-700">Ouvrir →</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Cartes (téléphone) --}}
        <div class="space-y-3 md:hidden">
            @foreach ($quotes as $quote)
                <a href="{{ route('admin.quotes.show', $quote) }}" class="card block p-4">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink">{{ $quote->name }}</span>
                            <span class="block text-sm text-slate-500">{{ $quote->phone }}</span>
                            <x-admin.reminder-chip :record="$quote" class="mt-1.5" />
                        </span>
                        <x-admin.status-badge :status="$quote->status" />
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ $quote->poleLabel() }} · {{ $quote->created_at->timezone('Africa/Dakar')->diffForHumans() }}</p>
                </a>
            @endforeach
        </div>

        <div class="mt-6">{{ $quotes->links() }}</div>
    @endif
</x-layouts.admin>
