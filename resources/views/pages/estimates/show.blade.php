@php
    $first = \Illuminate\Support\Str::before(trim($quote->name), ' ');
    $done = session('estimate_done');
    $wa = 'https://wa.me/'.$site['whatsapp'].'?text='.rawurlencode('Bonjour, j\'ai une question sur le devis '.$estimate->number.'.');
@endphp
<x-layouts.site :title="'Devis '.$estimate->number" description="Votre devis Eden Performances." :noindex="true">
    <section class="bg-brand-950 pt-32 pb-14 text-white sm:pt-36">
        <div class="container-page max-w-3xl">
            <p class="eyebrow !text-accent-300">Devis {{ $estimate->number }}</p>
            <h1 class="mt-3 font-display text-3xl leading-tight font-semibold text-balance text-white sm:text-4xl">
                @if ($estimate->status === 'accepte') Merci {{ $first }}, devis accepté !
                @elseif ($estimate->status === 'refuse') Devis refusé
                @else Bonjour {{ $first }}, voici votre devis
                @endif
            </h1>
            <p class="mt-3 text-brand-100/80">{{ $estimate->title }}</p>
        </div>
    </section>

    <section class="container-page max-w-3xl py-12 sm:py-16">
        @if ($estimate->status === 'accepte')
            <div class="mb-6 flex gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-900" role="status">
                <x-icon name="check" class="mt-0.5 size-5 shrink-0" />
                <p>Accepté le {{ $estimate->accepted_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }} par {{ $estimate->accepted_name }}. {{ $done === 'accepte' ? 'Nous vous contactons très vite pour lancer le projet.' : '' }}</p>
            </div>
        @elseif ($estimate->status === 'refuse')
            <div class="mb-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-slate-700" role="status">
                Vous avez décliné ce devis le {{ $estimate->refused_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }}. Merci pour votre retour : n'hésitez pas à nous recontacter si votre besoin évolue.
            </div>
        @elseif ($estimate->isExpired())
            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900" role="status">
                Ce devis n'est plus valable depuis le {{ $estimate->validUntilLabel() }}. <a href="{{ $wa }}" class="font-semibold underline" target="_blank" rel="noopener">Écrivez-nous</a> : nous vous enverrons une version à jour.
            </div>
        @endif

        <div class="card relative overflow-hidden">
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-6 sm:p-8">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Pour</p>
                    <p class="mt-1 font-semibold text-ink">{{ $quote->company ?: $quote->name }}</p>
                    @if ($quote->company)<p class="text-sm text-slate-600">{{ $quote->name }}</p>@endif
                </div>
                <div class="text-sm text-slate-600 sm:text-right">
                    <p>Du {{ ($estimate->sent_at ?? $estimate->created_at)->timezone('Africa/Dakar')->translatedFormat('j F Y') }}</p>
                    @if ($estimate->valid_until)<p>Valable jusqu'au <strong class="text-ink">{{ $estimate->validUntilLabel() }}</strong></p>@endif
                </div>
            </div>

            @if ($estimate->intro)
                <p class="border-b border-slate-100 px-6 py-5 whitespace-pre-line text-slate-700 sm:px-8">{{ $estimate->intro }}</p>
            @endif

            <ul class="divide-y divide-slate-100">
                @foreach ($estimate->lines as $line)
                    <li class="flex gap-4 px-6 py-4 sm:px-8">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-ink">{{ $line['label'] }}</p>
                            @if ($line['detail'])<p class="mt-0.5 text-sm whitespace-pre-line text-slate-500">{{ $line['detail'] }}</p>@endif
                            @if ($line['qty'] != 1)<p class="mt-0.5 text-xs text-slate-500">{{ \App\Models\Estimate::qtyLabel($line['qty']) }} × {{ \App\Models\QuoteRequest::money($line['price']) }}</p>@endif
                        </div>
                        <p class="shrink-0 font-semibold whitespace-nowrap text-ink">{{ \App\Models\QuoteRequest::money((int) round($line['qty'] * $line['price'])) }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="flex items-center justify-between gap-4 bg-brand-950 px-6 py-5 text-white sm:px-8">
                <span class="font-medium">Total</span>
                <span class="font-display text-2xl font-semibold sm:text-3xl">{{ $estimate->totalLabel() }}</span>
            </div>
            @if ($estimate->terms)
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Conditions</p>
                    <p class="mt-1 text-sm whitespace-pre-line text-slate-600">{{ $estimate->terms }}</p>
                </div>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ $estimate->pdfUrl() }}" class="btn-outline"><x-icon name="download" class="size-5" /> Télécharger le PDF</a>
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn-outline"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> Une question ?</a>
        </div>

        @if ($estimate->isOpen())
            <form method="POST" action="{{ $acceptUrl }}" class="card mt-8 p-6 sm:p-8" novalidate>
                @csrf
                <h2 class="font-display text-xl font-semibold text-ink">Accepter le devis</h2>
                <p class="mt-1 text-sm text-slate-600">Votre accord nous permet de planifier le démarrage. Nous vous recontactons pour l'acompte.</p>
                <div class="mt-5 grid gap-4">
                    <div>
                        <label for="e-name" class="field-label">Nom et fonction de la personne qui accepte *</label>
                        <input id="e-name" name="name" class="field" required maxlength="120" value="{{ old('name', $quote->name) }}" autocomplete="name">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="agree" value="1" class="mt-0.5 size-4 shrink-0 rounded accent-brand-700" @checked(old('agree'))>
                        <span>Bon pour accord : j'accepte le devis {{ $estimate->number }} d'un montant de <strong>{{ $estimate->totalLabel() }}</strong> et ses conditions.</span>
                    </label>
                    @error('agree') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-accent mt-6 w-full !py-4 text-base sm:w-auto sm:!px-10"><x-icon name="check" class="size-5" /> J'accepte le devis</button>
            </form>

            <details class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <summary class="cursor-pointer font-medium text-slate-600">Ce devis ne vous convient pas ?</summary>
                <form method="POST" action="{{ $refuseUrl }}" class="mt-4">
                    @csrf
                    <label for="e-reason" class="field-label">Dites-nous pourquoi <span class="font-normal text-slate-500">(facultatif)</span></label>
                    <textarea id="e-reason" name="reason" rows="3" class="field" maxlength="1000" placeholder="Budget, délai, besoin différent… Nous pouvons peut-être ajuster."></textarea>
                    <button type="submit" class="btn-outline mt-3 !py-2.5 text-sm">Refuser le devis</button>
                </form>
            </details>
        @endif
    </section>
</x-layouts.site>
