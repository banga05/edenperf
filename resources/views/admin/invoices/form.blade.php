@php
    $editing = $invoice->exists;
    $lines = old('lines', $invoice->lines ?: [['label' => '', 'detail' => '', 'qty' => 1, 'price' => '']]);
    $lineRow = fn ($i, $l) => view('admin.estimates.line', ['i' => $i, 'l' => $l])->render();
    $dueDays = (int) \App\Models\Setting::get('invoice_due_days');
@endphp
<x-layouts.admin :title="$editing ? 'Modifier la facture' : 'Nouvelle facture'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.quotes.show', $quote) }}#factures" class="text-sm text-slate-500 hover:text-brand-700">← Demande de {{ $quote->name }}</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier la facture (brouillon)' : 'Nouvelle facture' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $quote->poleLabel() }} · {{ $quote->company ?: $quote->name }}@if ($invoice->estimate_id) · d'après le devis {{ $invoice->estimate?->number ?? $quote->estimates->firstWhere('id', $invoice->estimate_id)?->number }}@endif</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ $editing ? route('admin.invoices.update', $invoice) : route('admin.invoices.store', $quote) }}" class="grid gap-6 pb-24 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @else <input type="hidden" name="estimate_id" value="{{ $invoice->estimate_id }}"> @endif

        <div class="min-w-0 space-y-6">
            <div class="flex gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-900">
                <x-icon name="document" class="mt-0.5 size-5 shrink-0 text-brand-700" />
                <p>La facture reste un <strong>brouillon</strong> tant qu'elle n'est pas envoyée : vous pouvez la modifier ou la supprimer. Son numéro (FAC-{{ now('Africa/Dakar')->format('Y') }}-…) est attribué à l'envoi, ensuite elle ne se modifie plus.</p>
            </div>

            <x-admin.section title="Objet" icon="chat">
                <label class="block"><span class="field-label">Objet de la facture *</span>
                    <input name="title" class="field" required maxlength="190" value="{{ old('title', $invoice->title) }}" placeholder="Ex. : Site vitrine + back-office pour Boutique Awa">
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror</label>
                <label class="mt-4 block"><span class="field-label">Message <span class="font-normal text-slate-500">(facultatif)</span></span>
                    <textarea name="intro" rows="2" class="field" maxlength="2000" placeholder="Ex. : Facture correspondant à la mise en ligne du site le 15 décembre.">{{ old('intro', $invoice->intro) }}</textarea></label>
            </x-admin.section>

            <x-admin.section title="Lignes facturées" icon="clipboard" intro="Une ligne par prestation (ou une ligne « Acompte »). Le total se calcule tout seul.">
                @error('lines') <p class="field-error mb-3">{{ $message }}</p> @enderror
                @if ($errors->has('lines.*'))<p class="field-error mb-3">{{ collect($errors->get('lines.*'))->flatten()->first() }}</p>@endif
                <div class="space-y-3" data-estimate-lines>
                    @foreach (array_values($lines) as $i => $l)
                        {!! $lineRow($i, $l) !!}
                    @endforeach
                </div>
                <template data-estimate-template>{!! $lineRow('__i__', ['label' => '', 'detail' => '', 'qty' => 1, 'price' => '']) !!}</template>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" class="btn-outline !px-3 !py-2 text-sm" data-estimate-add><x-icon name="plus" class="size-4" /> Ajouter une ligne</button>
                    <p class="text-right"><span class="text-sm text-slate-500">Total</span> <span class="ml-2 font-display text-2xl font-semibold text-ink" data-estimate-total>0 F CFA</span></p>
                </div>
            </x-admin.section>

            <x-admin.section title="Conditions de paiement" icon="shield" intro="Imprimées en bas de la facture. Le texte par défaut se règle dans Paramètres → Devis, factures et attestations.">
                <textarea name="terms" rows="4" class="field" maxlength="3000">{{ old('terms', $invoice->terms) }}</textarea>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Échéance" icon="clock">
                <label class="block"><span class="field-label">À régler avant le</span>
                    <input type="date" name="due_on" class="field" value="{{ old('due_on', $invoice->due_on?->toDateString()) }}" min="{{ today()->toDateString() }}">
                    <span class="mt-1.5 block text-xs text-slate-500">{{ $dueDays ? "Vide : {$dueDays} jours après l'envoi." : 'Vide : pas d\'échéance.' }} Une facture non réglée à cette date passe « En retard ».</span>
                    @error('due_on') <span class="field-error">{{ $message }}</span> @enderror</label>
            </x-admin.section>
            <x-admin.section title="Facturé à" icon="users">
                <p class="font-semibold text-ink">{{ $quote->company ?: $quote->name }}</p>
                <p class="text-sm text-slate-600">@if ($quote->company){{ $quote->name }}<br>@endif{{ $quote->phone }}@if ($quote->email)<br>{{ $quote->email }}@endif</p>
                <p class="mt-2 text-xs text-slate-500">Recopié de la demande au moment de l'envoi. Pour le corriger, modifiez la demande avant d'envoyer.</p>
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer la facture' : 'Créer le brouillon'" :back="route('admin.quotes.show', $quote)" />
    </form>
</x-layouts.admin>
