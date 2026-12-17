@php
    use App\Models\Order;

    $styles = [
        'en_attente' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'paye' => 'bg-green-50 text-green-700 ring-green-200',
        'annule' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $base = array_filter(['q' => $filters['search'], 'modele' => $filters['download']]);
    $money = fn ($v) => \App\Models\QuoteRequest::money((int) $v);
@endphp
<x-layouts.admin title="Commandes">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Commandes</h1>
            <p class="mt-1 text-sm text-slate-500">Ventes des modèles Excel et paiements des formations. Une commande payée envoie automatiquement le fichier ou le reçu.</p>
        </div>
        @can('modeles-gerer')
            <a href="{{ route('admin.downloads.index') }}" class="btn-outline"><x-icon name="download" class="size-4" /> Modèles et prix</a>
        @endcan
    </x-slot:header>

    @if (! $online)
        <div class="mb-6 flex gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-900">
            <x-icon name="banknotes" class="mt-0.5 size-5 shrink-0 text-brand-700" />
            <p><strong>Paiement en ligne pas encore activé.</strong> Les acheteurs reçoivent vos numéros Wave / Orange Money (Paramètres → Paiements). Quand l'argent arrive, cliquez sur <strong>« Paiement reçu »</strong> : le fichier part tout seul par e-mail.</p>
        </div>
    @elseif ($testMode)
        <div class="mb-6 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="bolt" class="mt-0.5 size-5 shrink-0 text-amber-600" />
            <p><strong>Paiement en ligne en mode test.</strong> Les paiements PayTech ne sont pas réels. Passez en mode « prod » une fois le compte PayTech validé.</p>
        </div>
    @endif

    <x-admin.kpis :items="[
        [$kpis['pending'], 'en attente de paiement', 'clock', $kpis['pending'] ? 'accent' : 'slate'],
        [$kpis['sales'], 'vente(s) payée(s)', 'cart', 'brand'],
        [$money($kpis['month']), 'encaissé ce mois-ci', 'calendar', 'green'],
        [$money($kpis['total']), 'encaissé au total', 'banknotes', 'green'],
    ]" />

    <form method="GET" class="mb-3 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        @if ($filters['download'])<input type="hidden" name="modele" value="{{ $filters['download'] }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Référence, nom, téléphone, e-mail…" class="field !rounded-2xl !py-3.5 !pl-12">
        </div>
        <button type="submit" class="btn-primary sm:!px-8">Rechercher</button>
    </form>
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.orders.index', $base) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['status'], 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status']])>Toutes <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (Order::STATUSES as $key => $label)
            <a href="{{ route('admin.orders.index', $base + ['statut' => $key]) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['status'] === $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] !== $key])>{{ $label }} <span class="opacity-60">{{ (int) ($counts[$key] ?? 0) }}</span></a>
        @endforeach
        @if ($filters['download'])
            <a href="{{ route('admin.orders.index', array_filter(['statut' => $filters['status'], 'q' => $filters['search']])) }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-violet-50 px-4 py-2 text-sm font-medium text-violet-700 ring-1 ring-violet-200 ring-inset">{{ \Illuminate\Support\Str::limit($downloadName ?: 'Modèle', 40) }} <x-icon name="x" class="size-3.5" /></a>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($orders as $order)
            <article class="card p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $styles[$order->status] ?? '' }}">{{ $order->statusLabel() }}</span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->isTraining() ? 'bg-green-50 text-green-700' : 'bg-violet-50 text-violet-700' }}">{{ $order->kindLabel() }}</span>
                            <span class="font-mono text-xs text-slate-500">{{ $order->reference }}</span>
                            @if (($order->provider_data['test'] ?? false))<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Test</span>@endif
                        </div>
                        <p class="mt-2 font-display text-lg leading-snug font-semibold text-ink">{{ $order->name }}@if ($order->company)<span class="font-sans text-sm font-normal text-slate-500"> · {{ $order->company }}</span>@endif</p>
                        <p class="mt-0.5 text-sm text-slate-600">
                            @if ($order->registration_id && auth()->user()->can('inscriptions-voir'))
                                <a href="{{ route('admin.registrations.show', $order->registration_id) }}" class="hover:text-brand-700 hover:underline">{{ $order->item_name }}</a>
                            @else
                                {{ $order->item_name }}
                            @endif
                        </p>
                        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}" class="hover:text-brand-700">{{ $order->phone }}</a>
                            @if ($order->email)<a href="mailto:{{ $order->email }}" class="break-all hover:text-brand-700">{{ $order->email }}</a>@endif
                            @if ($order->originLabel())<span>Venu par : {{ $order->originLabel() }}</span>@endif
                        </p>
                    </div>
                    <div class="shrink-0 sm:text-right">
                        <p class="font-display text-xl font-semibold text-ink">{{ $order->amountLabel() }}</p>
                        <p class="text-xs text-slate-500">Commandé le {{ $order->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y à H:i') }}</p>
                        @if ($order->status === 'en_attente')
                            @if ($order->reminded_at)<p class="text-xs text-amber-700">Rappel envoyé le {{ $order->reminded_at->timezone('Africa/Dakar')->translatedFormat('j M à H:i') }}</p>@endif
                            @if ($order->expiresAt())<p class="text-xs text-slate-500">Annulation auto le {{ $order->expiresAt()->timezone('Africa/Dakar')->translatedFormat('j M') }}</p>@endif
                        @endif
                        @if ($order->isPaid())
                            <p class="text-xs text-green-700">Payé {{ $order->methodLabel() ? 'par '.$order->methodLabel() : '' }} le {{ $order->paid_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}</p>
                            @unless ($order->isTraining())<p class="text-xs text-slate-500">{{ $order->downloaded_at ? 'Fichier téléchargé' : 'Pas encore téléchargé' }}</p>@endunless
                        @endif
                    </div>
                </div>

                @if ($order->notes)
                    <p class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-sm whitespace-pre-line text-slate-600">{{ $order->notes }}</p>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ $order->whatsappUrl() }}?text={{ rawurlencode('Bonjour '.\Illuminate\Support\Str::before(trim($order->name), ' ').', ici Eden Performances au sujet de votre '.($order->isTraining() ? 'inscription' : 'commande').' '.$order->reference.' (« '.$order->item_name.' »).') }}" target="_blank" rel="noopener" class="btn-outline !px-4 !py-2 text-sm"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> WhatsApp</a>
                    @can('commandes-gerer')
                        @if ($order->status === 'en_attente')
                            <button type="button" class="btn-primary !px-4 !py-2 text-sm" data-toggle-panel="paye-{{ $order->id }}" aria-expanded="false" aria-controls="paye-{{ $order->id }}"><x-icon name="check" class="size-4" /> Paiement reçu</button>
                                <form id="paye-{{ $order->id }}" hidden method="POST" action="{{ route('admin.orders.paid', $order) }}" class="order-last grid w-full gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-[12rem_1fr]">
                                    @csrf
                                    <label class="block"><span class="field-label">Payé par</span>
                                        <select name="payment_method" class="field" required>
                                            @foreach (Order::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                        </select></label>
                                    <label class="block"><span class="field-label">Note <span class="font-normal text-slate-500">(facultatif)</span></span>
                                        <input name="note" class="field" maxlength="500" placeholder="Ex. : n° de transaction Wave"></label>
                                    <div class="flex flex-col gap-2 sm:col-span-2 sm:flex-row sm:items-center">
                                        <button type="submit" class="btn-accent">{{ $order->isTraining() ? 'Confirmer le paiement' : 'Confirmer et envoyer le fichier' }}</button>
                                        <p class="text-xs text-slate-500">Vérifiez d'abord que l'argent est bien arrivé sur votre compte.</p>
                                    </div>
                                </form>
                            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm-inline>
                                @csrf
                                <button type="submit" class="btn-outline !px-4 !py-2 text-sm text-slate-600" data-confirm-label="Confirmer l'annulation ?">Annuler la commande</button>
                            </form>
                        @elseif ($order->isPaid() && $order->email)
                            <form method="POST" action="{{ route('admin.orders.resend', $order) }}">
                                @csrf
                                <button type="submit" class="btn-outline !px-4 !py-2 text-sm"><x-icon name="mail" class="size-4" /> {{ $order->isTraining() ? 'Renvoyer le reçu' : 'Renvoyer le fichier' }}</button>
                            </form>
                        @endif
                    @endcan
                    <button type="button" class="btn-outline !px-4 !py-2 text-sm" data-copy="{{ $order->publicUrl() }}"><x-icon name="clipboard" class="size-4" /> Copier le lien de suivi</button>
                </div>
            </article>
        @empty
            <x-admin.empty icon="cart" title="Aucune commande pour le moment" text="Fixez un prix sur un modèle Excel : chaque achat apparaîtra ici, avec le paiement à confirmer.">
                @can('modeles-gerer')<a href="{{ route('admin.downloads.index') }}" class="btn-primary">Voir les modèles</a>@endcan
            </x-admin.empty>
        @endforelse
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
</x-layouts.admin>
