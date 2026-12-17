@props(['quote'])
@php
    $estimates = $quote->estimates;
    $canEdit = auth()->user()->can('devis-traiter');
@endphp
<x-admin.section {{ $attributes }} id="devis" title="Devis PDF" icon="document" :intro="$estimates->isEmpty() ? 'Chiffrez la demande : le client reçoit un PDF et l\'accepte en ligne.' : $estimates->count().' devis'">
    @if ($canEdit)
        <x-slot:aside>
            <a href="{{ route('admin.estimates.create', $quote) }}" class="btn-primary !px-3 !py-2 text-xs"><x-icon name="plus" class="size-4" /> Nouveau</a>
        </x-slot:aside>
    @endif

    @if ($estimates->isEmpty())
        <p class="text-sm text-slate-600">Aucun devis pour l'instant.</p>
    @endif

    <div class="space-y-3">
        @foreach ($estimates as $e)
            <div class="rounded-2xl border border-slate-200 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-ink">{{ $e->number }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $e->statusClasses() }}">{{ $e->statusLabel() }}</span>
                        </p>
                        <p class="mt-0.5 truncate text-sm text-slate-600">{{ $e->title }}</p>
                    </div>
                    <span class="shrink-0 font-display text-lg font-semibold whitespace-nowrap text-ink">{{ $e->totalLabel() }}</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">
                    @if ($e->status === 'accepte')
                        Accepté le {{ $e->accepted_at->timezone('Africa/Dakar')->translatedFormat('j M Y à H:i') }} par {{ $e->accepted_name }}
                    @elseif ($e->status === 'refuse')
                        Refusé le {{ $e->refused_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}{{ $e->refusal_reason ? ' : « '.\Illuminate\Support\Str::limit($e->refusal_reason, 140).' »' : '' }}
                    @elseif ($e->sent_at)
                        Envoyé le {{ $e->sent_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}{{ $e->viewed_at ? ' · consulté le '.$e->viewed_at->timezone('Africa/Dakar')->translatedFormat('j M à H:i') : ' · pas encore consulté' }}{{ $e->valid_until ? ' · valable jusqu\'au '.$e->valid_until->translatedFormat('j M Y') : '' }}
                    @else
                        Brouillon : vérifiez l'aperçu puis envoyez-le.
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('admin.estimates.pdf', $e) }}" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="eye" class="size-4" /> Aperçu PDF</a>
                    @if ($canEdit && in_array($e->status, ['brouillon', 'envoye'], true))
                        @if ($quote->email)
                            <form method="POST" action="{{ route('admin.estimates.send', $e) }}">@csrf<input type="hidden" name="channel" value="email">
                                <button class="btn-primary !px-3 !py-2 text-xs"><x-icon name="mail" class="size-4" /> {{ $e->sent_at ? 'Renvoyer' : 'Envoyer' }} par e-mail</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.estimates.send', $e) }}" target="_blank">@csrf<input type="hidden" name="channel" value="whatsapp">
                            <button class="btn-outline !px-3 !py-2 text-xs"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> Par WhatsApp</button></form>
                        @if ($e->sent_at)
                            <button type="button" class="btn-outline !px-3 !py-2 text-xs" data-copy="{{ $e->publicUrl() }}"><x-icon name="clipboard" class="size-4" /> Copier le lien</button>
                        @endif
                        <a href="{{ route('admin.estimates.edit', $e) }}" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="pencil" class="size-4" /> Modifier</a>
                    @endif
                    @if ($canEdit && $e->status === 'accepte')
                        @php $invoiced = $e->invoicedAmount(); @endphp
                        @if ($invoiced === 0)
                            <a href="{{ route('admin.invoices.create', [$quote, 'devis' => $e->id]) }}" class="btn-primary !px-3 !py-2 text-xs"><x-icon name="banknotes" class="size-4" /> Facturer le total</a>
                            <a href="{{ route('admin.invoices.create', [$quote, 'devis' => $e->id, 'part' => 'acompte']) }}" class="btn-outline !px-3 !py-2 text-xs">Facture d'acompte 50 %</a>
                        @elseif ($invoiced < $e->total)
                            <a href="{{ route('admin.invoices.create', [$quote, 'devis' => $e->id, 'part' => 'solde']) }}" class="btn-primary !px-3 !py-2 text-xs"><x-icon name="banknotes" class="size-4" /> Facturer le solde ({{ \App\Models\QuoteRequest::money($e->total - $invoiced) }})</a>
                        @else
                            <span class="inline-flex items-center gap-1 px-1 py-2 text-xs font-semibold text-green-700"><x-icon name="check" class="size-4" /> Entièrement facturé</span>
                        @endif
                    @endif
                    @if ($canEdit && $e->status !== 'accepte')
                        <form method="POST" action="{{ route('admin.estimates.destroy', $e) }}" data-confirm-inline>@csrf @method('DELETE')
                            <button class="flex items-center gap-1 rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-red-50 hover:text-red-600" data-confirm-label="Confirmer la suppression ?"><x-icon name="trash" class="size-4" /> Supprimer</button></form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-admin.section>
