@php
    $editing = $estimate->exists;
    $lines = old('lines', $estimate->lines ?: [['label' => '', 'detail' => '', 'qty' => 1, 'price' => '']]);
    $lineRow = function ($i, $l) {
        return view('admin.estimates.line', ['i' => $i, 'l' => $l])->render();
    };
@endphp
<x-layouts.admin :title="$editing ? 'Devis '.$estimate->number : 'Nouveau devis'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.quotes.show', $quote) }}#devis" class="text-sm text-slate-500 hover:text-brand-700">← Demande de {{ $quote->name }}</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier le devis '.$estimate->number : 'Nouveau devis' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $quote->poleLabel() }} · {{ $quote->company ?: $quote->name }}</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ $editing ? route('admin.estimates.update', $estimate) : route('admin.estimates.store', $quote) }}" class="grid gap-6 pb-24 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            @if ($editing && $estimate->sent_at)
                <div class="flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <x-icon name="bell" class="mt-0.5 size-5 shrink-0" />
                    <p>Ce devis a déjà été envoyé le {{ $estimate->sent_at->timezone('Africa/Dakar')->translatedFormat('j F') }}. Le lien du client affichera la nouvelle version : pensez à le prévenir (bouton « Renvoyer »).</p>
                </div>
            @endif

            <x-admin.section title="Objet" icon="chat">
                <label class="block"><span class="field-label">Objet du devis *</span>
                    <input name="title" class="field" required maxlength="190" value="{{ old('title', $estimate->title) }}" placeholder="Ex. : Site vitrine + back-office pour Boutique Awa">
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror</label>
                <label class="mt-4 block"><span class="field-label">Message d'introduction <span class="font-normal text-slate-500">(facultatif)</span></span>
                    <textarea name="intro" rows="2" class="field" maxlength="2000" placeholder="Ex. : Suite à notre échange du 12 décembre, voici notre proposition.">{{ old('intro', $estimate->intro) }}</textarea></label>
            </x-admin.section>

            <x-admin.section title="Prestations" icon="clipboard" intro="Une ligne par prestation. Le total se calcule tout seul.">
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

            <x-admin.section title="Conditions" icon="shield" intro="Imprimées en bas du devis. Le texte par défaut se règle dans Paramètres → Devis.">
                <textarea name="terms" rows="4" class="field" maxlength="3000">{{ old('terms', $estimate->terms) }}</textarea>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Validité" icon="clock">
                <label class="block"><span class="field-label">Valable jusqu'au</span>
                    <input type="date" name="valid_until" class="field" value="{{ old('valid_until', $estimate->valid_until?->toDateString()) }}" min="{{ today()->toDateString() }}">
                    <span class="mt-1.5 block text-xs text-slate-500">Après cette date, le client ne peut plus accepter en ligne. Vide : sans limite.</span>
                    @error('valid_until') <span class="field-error">{{ $message }}</span> @enderror</label>
            </x-admin.section>
            <x-admin.section title="Client" icon="users">
                <p class="font-semibold text-ink">{{ $quote->company ?: $quote->name }}</p>
                <p class="text-sm text-slate-600">@if ($quote->company){{ $quote->name }}<br>@endif{{ $quote->phone }}@if ($quote->email)<br>{{ $quote->email }}@endif</p>
                <p class="mt-2 text-xs text-slate-500">Imprimé sur le devis tel quel. Pour le corriger, modifiez la demande.</p>
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer le devis' : 'Créer le devis'" :back="route('admin.quotes.show', $quote)" />
    </form>
</x-layouts.admin>
