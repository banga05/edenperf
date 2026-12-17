@props(['quote'])
@php
    use App\Models\Invoice;
    use App\Models\QuoteRequest;

    $invoices = $quote->invoices()->with('payments', 'estimate')->get();
    $canEdit = auth()->user()->can('devis-traiter');
    $money = fn ($v) => QuoteRequest::money((int) $v);
    $d = fn ($date) => $date?->translatedFormat('j M Y');
    $due = $invoices->where('status', 'emise')->sum(fn ($i) => $i->balance());
@endphp
<x-admin.section {{ $attributes }} id="factures" title="Factures" icon="banknotes" :intro="$invoices->isEmpty() ? 'Facturez le projet et suivez les paiements reçus.' : $invoices->count().' facture(s)'.($due ? ' · reste à encaisser '.$money($due) : '')">
    @if ($canEdit)
        <x-slot:aside>
            <a href="{{ route('admin.invoices.create', $quote) }}" class="btn-primary !px-3 !py-2 text-xs"><x-icon name="plus" class="size-4" /> Nouvelle</a>
        </x-slot:aside>
    @endif

    @if ($invoices->isEmpty())
        <p class="text-sm text-slate-600">Aucune facture. Astuce : quand un devis est accepté, le bouton « Facturer » reprend ses lignes.</p>
    @endif

    <div class="space-y-3">
        @foreach ($invoices as $inv)
            <div class="rounded-2xl border border-slate-200 p-4" id="facture-{{ $inv->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-ink">{{ $inv->label() }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $inv->statusClasses() }}">{{ $inv->statusLabel() }}</span>
                        </p>
                        <p class="mt-0.5 truncate text-sm text-slate-600">{{ $inv->title }}</p>
                    </div>
                    <span class="shrink-0 font-display text-lg font-semibold whitespace-nowrap text-ink">{{ $inv->totalLabel() }}</span>
                </div>

                <p class="mt-2 text-xs text-slate-500">
                    @if ($inv->isDraft())
                        Brouillon : vérifiez l'aperçu puis envoyez-la (le numéro est attribué à ce moment-là).
                    @elseif ($inv->status === 'annulee')
                        Annulée le {{ $d($inv->cancelled_at) }}{{ $inv->cancel_reason ? ' : « '.\Illuminate\Support\Str::limit($inv->cancel_reason, 140).' »' : '' }}
                    @elseif ($inv->status === 'payee')
                        Émise le {{ $d($inv->issued_on) }} · soldée le {{ $d($inv->payments->last()?->paid_on ?? $inv->paid_at) }}
                    @else
                        Émise le {{ $d($inv->issued_on) }}{{ $inv->due_on ? ' · à régler avant le '.$d($inv->due_on) : '' }}{{ $inv->sent_at ? '' : ' · pas encore envoyée' }}
                    @endif
                </p>

                @if ($inv->payments->isNotEmpty())
                    <ul class="mt-3 divide-y divide-slate-100 rounded-xl bg-slate-50 px-3 text-sm">
                        @foreach ($inv->payments as $p)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <span class="min-w-0 text-slate-600"><x-icon name="check" class="inline size-4 text-green-600" /> {{ $d($p->paid_on) }} · {{ $p->methodLabel() }}@if ($p->note)<span class="text-slate-400"> · {{ \Illuminate\Support\Str::limit($p->note, 60) }}</span>@endif</span>
                                <span class="flex shrink-0 items-center gap-1">
                                    <strong class="whitespace-nowrap text-ink">{{ $money($p->amount) }}</strong>
                                    @if ($canEdit && $inv->status !== 'annulee')
                                        <form method="POST" action="{{ route('admin.invoices.unpay', $p) }}" data-confirm-inline>@csrf @method('DELETE')
                                            <button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Retirer ce paiement (erreur de saisie)" aria-label="Retirer ce paiement" data-confirm-label="Retirer ?"><x-icon name="x" class="size-4" /></button></form>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                        @if ($inv->status === 'emise')
                            <li class="flex justify-between py-2 font-semibold text-ink"><span>Reste à payer</span><span class="whitespace-nowrap">{{ $money($inv->balance()) }}</span></li>
                        @endif
                    </ul>
                @endif

                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('admin.invoices.pdf', $inv) }}" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="eye" class="size-4" /> Aperçu PDF</a>
                    @if ($canEdit)
                        @if ($inv->status === 'emise')
                            <button type="button" class="btn-accent !px-3 !py-2 text-xs" data-toggle-panel="payer-{{ $inv->id }}" aria-expanded="false" aria-controls="payer-{{ $inv->id }}"><x-icon name="banknotes" class="size-4" /> Paiement reçu</button>
                        @endif
                        @if ($inv->status !== 'annulee' && $inv->total > 0)
                            @if ($inv->client_email)
                                <form method="POST" action="{{ route('admin.invoices.send', $inv) }}">@csrf<input type="hidden" name="channel" value="email">
                                    <button class="{{ $inv->isDraft() ? 'btn-primary' : 'btn-outline' }} !px-3 !py-2 text-xs"><x-icon name="mail" class="size-4" /> {{ $inv->isDraft() ? 'Envoyer par e-mail' : ($inv->status === 'payee' ? 'Envoyer l\'acquittée' : 'Renvoyer par e-mail') }}</button></form>
                            @endif
                            @if ($inv->whatsappUrl())
                                <form method="POST" action="{{ route('admin.invoices.send', $inv) }}" target="_blank">@csrf<input type="hidden" name="channel" value="whatsapp">
                                    <button class="btn-outline !px-3 !py-2 text-xs"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> Par WhatsApp</button></form>
                            @endif
                            @if ($inv->status === 'emise' && $inv->client_email && $inv->sent_at)
                                <form method="POST" action="{{ route('admin.invoices.send', $inv) }}">@csrf<input type="hidden" name="channel" value="relance">
                                    <button class="btn-outline !px-3 !py-2 text-xs"><x-icon name="bell" class="size-4" /> Rappel de paiement</button></form>
                            @endif
                        @endif
                        @if ($inv->isDraft())
                            <form method="POST" action="{{ route('admin.invoices.send', $inv) }}" data-confirm-inline>@csrf<input type="hidden" name="channel" value="manuel">
                                <button class="btn-outline !px-3 !py-2 text-xs" data-confirm-label="Émettre sans envoyer ?" title="Attribue le numéro sans rien envoyer (facture remise en main propre)"><x-icon name="check" class="size-4" /> Remise en main propre</button></form>
                            <a href="{{ route('admin.invoices.edit', $inv) }}" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="pencil" class="size-4" /> Modifier</a>
                            <form method="POST" action="{{ route('admin.invoices.destroy', $inv) }}" data-confirm-inline>@csrf @method('DELETE')
                                <button class="flex items-center gap-1 rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-red-50 hover:text-red-600" data-confirm-label="Supprimer le brouillon ?"><x-icon name="trash" class="size-4" /> Supprimer</button></form>
                        @elseif ($inv->status === 'emise' && $inv->paid_amount === 0)
                            <button type="button" class="flex items-center gap-1 rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-red-50 hover:text-red-600" data-toggle-panel="annuler-{{ $inv->id }}" aria-expanded="false" aria-controls="annuler-{{ $inv->id }}">Annuler la facture</button>
                        @endif
                    @endif
                </div>

                @if ($canEdit && $inv->status === 'emise')
                    <form id="payer-{{ $inv->id }}" hidden method="POST" action="{{ route('admin.invoices.pay', $inv) }}" class="mt-3 grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4" data-once>
                        @csrf<input type="hidden" name="invoice_id" value="{{ $inv->id }}">
                        <label class="col-span-2 block"><span class="field-label">Montant reçu (F)</span>
                            <input name="amount" class="field text-right" inputmode="numeric" required value="{{ old('amount', $inv->balance()) }}"></label>
                        <label class="block"><span class="field-label">Reçu le</span>
                            <input type="date" name="paid_on" class="field" required value="{{ today('Africa/Dakar')->toDateString() }}" max="{{ today('Africa/Dakar')->toDateString() }}"></label>
                        <label class="block"><span class="field-label">Par</span>
                            <select name="method" class="field" required>
                                @foreach (Invoice::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select></label>
                        <label class="col-span-2 block"><span class="field-label">Note <span class="font-normal text-slate-500">(facultatif)</span></span>
                            <input name="note" class="field" maxlength="300" placeholder="Ex. : n° de transaction Wave"></label>
                        <div class="col-span-2 flex flex-col gap-2">
                            <button type="submit" class="btn-accent w-full">Enregistrer le paiement</button>
                            <p class="text-xs text-slate-500">Paiement partiel possible : la facture reste « à payer » jusqu'au solde.</p>
                        </div>
                    </form>
                    @if ($inv->paid_amount === 0)
                        <form id="annuler-{{ $inv->id }}" hidden method="POST" action="{{ route('admin.invoices.cancel', $inv) }}" class="mt-3 grid gap-3 rounded-2xl bg-red-50/60 p-4" data-once>
                            @csrf
                            <label class="block"><span class="field-label">Motif de l'annulation <span class="font-normal text-slate-500">(facultatif)</span></span>
                                <input name="reason" class="field" maxlength="500" placeholder="Ex. : erreur de montant, remplacée par une nouvelle facture"></label>
                            <div class="flex flex-col gap-2">
                                <button type="submit" class="btn-outline w-full !border-red-200 !text-red-700">Confirmer l'annulation</button>
                                <p class="text-xs text-slate-500">Une facture émise ne se supprime pas : elle reste dans la liste, marquée « Annulée ».</p>
                            </div>
                        </form>
                    @endif
                @endif
                @if ((int) old('invoice_id') === $inv->id)
                    @foreach (['amount', 'paid_on', 'method'] as $field)@error($field)<p class="field-error mt-2">{{ $message }}</p>@enderror @endforeach
                @endif
            </div>
        @endforeach
    </div>
</x-admin.section>
