@php
    use App\Models\Invoice;

    $money = fn ($v) => \App\Models\QuoteRequest::money((int) $v);
    $base = array_filter(['q' => $filters['search']]);
    $chip = fn ($active) => $active ? 'bg-brand-950 text-white ring-brand-950' : 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50';
@endphp
<x-layouts.admin title="Factures">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Factures</h1>
            <p class="mt-1 text-sm text-slate-500">Factures des projets et paiements reçus. Pour en créer une, ouvrez la demande du client (ou un devis accepté → « Facturer »).</p>
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$money($kpis['due']), 'reste à encaisser', 'clock', $kpis['due'] ? 'accent' : 'slate'],
        [$money($kpis['overdue']), 'en retard', 'bell', $kpis['overdue'] ? 'accent' : 'slate'],
        [$money($kpis['month']), 'encaissé ce mois-ci', 'calendar', 'green'],
        [$money($kpis['billed']), 'facturé depuis janvier', 'banknotes', 'brand'],
    ]" />

    <form method="GET" class="mb-3 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Numéro, client, objet, téléphone…" class="field !rounded-2xl !py-3.5 !pl-12">
        </div>
        <button type="submit" class="btn-primary sm:!px-8">Rechercher</button>
    </form>
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.invoices.index', $base) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset {{ $chip(! $filters['status']) }}">Toutes</a>
        @foreach (Invoice::FILTERS as $key => $label)
            <a href="{{ route('admin.invoices.index', $base + ['statut' => $key]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset {{ $chip($filters['status'] === $key) }}">{{ $label }} <span class="opacity-60">{{ $counts[$key] }}</span></a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse ($invoices as $inv)
            <a href="{{ $inv->quote_request_id ? route('admin.quotes.show', $inv->quote_request_id).'#facture-'.$inv->id : route('admin.invoices.pdf', $inv) }}" class="card flex flex-col gap-3 p-4 hover:ring-brand-200 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $inv->statusClasses() }}">{{ $inv->statusLabel() }}</span>
                        <span class="font-mono text-xs text-slate-500">{{ $inv->label() }}</span>
                    </div>
                    <p class="mt-2 font-display text-lg leading-snug font-semibold text-ink">{{ $inv->clientLabel() }}</p>
                    <p class="mt-0.5 truncate text-sm text-slate-600">{{ $inv->title }}</p>
                </div>
                <div class="shrink-0 sm:text-right">
                    <p class="font-display text-xl font-semibold text-ink">{{ $inv->totalLabel() }}</p>
                    @if ($inv->status === 'emise')
                        <p @class(['text-xs', 'font-semibold text-red-700' => $inv->isOverdue(), 'text-slate-500' => ! $inv->isOverdue()])>
                            {{ $inv->paid_amount ? 'Reste '.$money($inv->balance()).' · ' : '' }}{{ $inv->due_on ? 'échéance '.$inv->due_on->translatedFormat('j M Y') : 'émise le '.$inv->issued_on->translatedFormat('j M Y') }}
                        </p>
                    @elseif ($inv->status === 'payee')
                        <p class="text-xs text-green-700">Soldée le {{ ($inv->paid_at)->timezone('Africa/Dakar')->translatedFormat('j M Y') }}</p>
                    @elseif ($inv->isDraft())
                        <p class="text-xs text-slate-500">Créée le {{ $inv->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}</p>
                    @else
                        <p class="text-xs text-slate-500">Annulée</p>
                    @endif
                </div>
            </a>
        @empty
            <x-admin.empty icon="banknotes" title="Aucune facture pour le moment" text="Ouvrez une demande gagnée (ou un devis accepté) et cliquez sur « Facturer » : la facture apparaîtra ici avec son suivi de paiement.">
                <a href="{{ route('admin.quotes.index', ['statut' => 'gagne']) }}" class="btn-primary">Voir les demandes gagnées</a>
            </x-admin.empty>
        @endforelse
    </div>

    <div class="mt-6">{{ $invoices->links() }}</div>
</x-layouts.admin>
