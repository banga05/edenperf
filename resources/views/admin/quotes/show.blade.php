@php
    use Illuminate\Support\Str;

    $initials = collect(preg_split('/\s+/', trim($quote->name)))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $pole = \App\Support\Poles::find($quote->pole);
    $details = $quote->readableDetails();
    $tel = preg_replace('/[^0-9+]/', '', $quote->phone);
    $firstName = Str::before(trim($quote->name), ' ');

    // Étapes du suivi
    $steps = ['nouveau' => 'Nouveau', 'contacte' => 'Contacté', 'devis_envoye' => 'Devis envoyé'];
    $order = array_keys($steps);
    $current = array_search($quote->status, $order, true);
    $closed = in_array($quote->status, ['gagne', 'perdu'], true);
    $reached = fn ($key) => $closed || ($current !== false && array_search($key, $order, true) <= $current);
@endphp
<x-layouts.admin :title="'Demande de '.$quote->name">
    {{-- Fil d'Ariane + navigation entre fiches --}}
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('admin.quotes.index') }}" class="flex items-center gap-1 text-sm text-slate-500 hover:text-brand-700">← Toutes les demandes</a>
        <div class="flex items-center gap-1">
            <a @if ($newer) href="{{ route('admin.quotes.show', $newer) }}" @endif @class(['flex size-9 items-center justify-center rounded-full ring-1 ring-slate-200', 'bg-white text-slate-600 hover:text-brand-700' => $newer, 'pointer-events-none text-slate-300' => ! $newer]) title="Demande plus récente" aria-label="Demande plus récente">‹</a>
            <span class="px-1 text-xs text-slate-500">n° {{ $quote->id }}</span>
            <a @if ($older) href="{{ route('admin.quotes.show', $older) }}" @endif @class(['flex size-9 items-center justify-center rounded-full ring-1 ring-slate-200', 'bg-white text-slate-600 hover:text-brand-700' => $older, 'pointer-events-none text-slate-300' => ! $older]) title="Demande plus ancienne" aria-label="Demande plus ancienne">›</a>
        </div>
    </div>

    {{-- ═══ En-tête : le client ═══ --}}
    <section class="relative isolate overflow-hidden rounded-3xl bg-brand-950 text-white">
        <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
        <div class="absolute -top-24 -right-16 -z-10 size-72 rounded-full bg-brand-600/50 blur-[90px]"></div>
        <div class="p-5 sm:p-7">
            <div class="flex items-start gap-4">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400 to-accent-600 font-display text-xl font-semibold shadow-lg shadow-black/30 sm:size-16 sm:text-2xl">{{ $initials ?: '?' }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold !text-white sm:text-3xl">{{ $quote->name }}</h1>
                        <x-admin.status-badge :status="$quote->status" class="!bg-white" />
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-brand-100/80">
                        @if ($quote->company)<span class="flex items-center gap-1.5"><x-icon name="briefcase" class="size-4" /> {{ $quote->company }}</span>@endif
                        <span class="flex items-center gap-1.5"><x-icon :name="$pole['icon'] ?? 'mail'" class="size-4" /> {{ $quote->poleLabel() }}</span>
                        <span class="flex items-center gap-1.5" title="{{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }}"><x-icon name="clock" class="size-4" /> Reçue {{ $quote->created_at->timezone('Africa/Dakar')->diffForHumans() }}</span>
                    </p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                <a href="{{ $quote->whatsappUrl() }}?text={{ rawurlencode('Bonjour '.$firstName.", c'est Eden Performances. Merci pour votre demande concernant : ".$quote->poleLabel().'.') }}" target="_blank" rel="noopener" class="btn-whatsapp !px-3 sm:!px-6"><x-icon name="whatsapp" /> <span>WhatsApp</span></a>
                <a href="tel:{{ $tel }}" class="btn bg-white !px-3 text-brand-950 hover:bg-brand-50 sm:!px-6"><x-icon name="phone" /> <span>Appeler</span></a>
                @if ($quote->email)
                    <a href="mailto:{{ $quote->email }}?subject={{ rawurlencode('Votre demande — Eden Performances') }}" class="btn border border-white/25 !px-3 text-white hover:bg-white/10 sm:!px-6"><x-icon name="mail" /> <span>E-mail</span></a>
                @else
                    <span class="btn cursor-not-allowed border border-dashed border-white/20 !px-3 text-white/40 sm:!px-6" title="Pas d'e-mail fourni"><x-icon name="mail" /> <span>E-mail</span></span>
                @endif
            </div>
        </div>

        {{-- Étapes du suivi : cliquer pour changer le statut --}}
        @can('devis-traiter')
        <form method="POST" action="{{ route('admin.quotes.status', $quote) }}" class="border-t border-white/10 bg-black/15 px-5 py-4 sm:px-7">
            @csrf
            @method('PATCH')
            <p class="mb-3 text-xs font-semibold tracking-wider text-brand-100/60 uppercase">Suivi — cliquez sur une étape pour l'enregistrer</p>
            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <ol class="grid flex-1 grid-cols-3 gap-2">
                    @foreach ($steps as $key => $label)
                        @php $done = $reached($key); $isCurrent = $quote->status === $key; @endphp
                        <li>
                            <button type="submit" name="status" value="{{ $key }}" @disabled($isCurrent)
                                    @class(['flex w-full flex-col items-center gap-1 rounded-xl px-2 py-2.5 text-center text-xs leading-tight font-medium transition sm:flex-row sm:gap-2 sm:px-3 sm:text-left sm:text-sm',
                                        'bg-white text-brand-950 shadow-lg' => $isCurrent,
                                        'bg-white/15 text-white hover:bg-white/25' => $done && ! $isCurrent,
                                        'bg-white/5 text-white/60 ring-1 ring-white/10 hover:bg-white/10 hover:text-white' => ! $done])>
                                <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold', 'bg-accent-500 text-white' => $isCurrent, 'bg-white/25' => $done && ! $isCurrent, 'ring-1 ring-white/25' => ! $done])>
                                    @if ($done && ! $isCurrent)<x-icon name="check" class="size-3.5" />@else{{ $loop->iteration }}@endif
                                </span>
                                <span>{{ $label }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
                <span class="hidden text-white/30 lg:block">→</span>
                <div class="grid grid-cols-2 gap-2 lg:w-64">
                    <button type="submit" name="status" value="gagne" @disabled($quote->status === 'gagne')
                            @class(['flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition', 'bg-green-500 text-white shadow-lg' => $quote->status === 'gagne', 'bg-white/5 text-green-300 ring-1 ring-green-400/30 hover:bg-green-500/20' => $quote->status !== 'gagne'])>
                        <x-icon name="check" class="size-4" /> Gagné
                    </button>
                    <button type="submit" name="status" value="perdu" @disabled($quote->status === 'perdu')
                            @class(['flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition', 'bg-slate-200 text-slate-800 shadow-lg' => $quote->status === 'perdu', 'bg-white/5 text-white/60 ring-1 ring-white/10 hover:bg-white/10' => $quote->status !== 'perdu'])>
                        <x-icon name="x" class="size-4" /> Perdu
                    </button>
                </div>
            </div>
        </form>
        @endcan
    </section>

    {{-- Sur téléphone, les deux colonnes se fondent (max-lg:contents) et l'ordre est réglé par order-* :
         relance, demande, coordonnées, messages, historique, puis le reste. --}}
    <div class="mt-6 flex flex-col gap-6 lg:grid lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="min-w-0 space-y-6 max-lg:contents">
            {{-- ═══ La demande ═══ --}}
            <x-admin.section class="max-lg:order-2" title="La demande" :icon="$pole['icon'] ?? 'chat'" :intro="$quote->poleLabel()">
                @if ($details)
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ($details as $label => $value)
                            <div class="rounded-2xl bg-slate-50 px-4 py-3">
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
                @if ($quote->message)
                    <figure class="relative rounded-2xl border-l-4 border-accent-500 bg-accent-50/40 py-4 pr-4 pl-5">
                        <figcaption class="mb-1 text-xs font-semibold tracking-wider text-accent-700 uppercase">Son message</figcaption>
                        <blockquote class="leading-relaxed whitespace-pre-line text-slate-800">{{ $quote->message }}</blockquote>
                    </figure>
                @endif
                @if (! $details && ! $quote->message)
                    <p class="text-sm text-slate-500">Aucun détail supplémentaire : appelez le client pour préciser son besoin.</p>
                @endif
            </x-admin.section>

            @can('devis-traiter')<div class="max-lg:order-4"><x-admin.follow-up.messages :record="$quote" :subject="'Votre demande — Eden Performances'" /></div>@endcan

            <div class="max-lg:order-5"><x-admin.follow-up.timeline :record="$quote" /></div>
        </div>

        {{-- ═══ Colonne latérale ═══ --}}
        <div class="min-w-0 space-y-6 max-lg:contents">
            @can('devis-traiter')<div class="max-lg:order-1"><x-admin.follow-up.reminder :record="$quote" /></div>@endcan

            <x-admin.estimates class="max-lg:order-2" :quote="$quote" />
            <x-admin.invoices class="max-lg:order-2" :quote="$quote" />

            {{-- Montant du devis : alimente les statistiques (chiffre d'affaires gagné, devis en attente) --}}
            <x-admin.section class="max-lg:order-3" title="Montant du devis" icon="banknotes" :intro="$quote->amount === null ? 'Pas encore chiffré.' : \App\Models\QuoteRequest::money($quote->amount)">
                @can('devis-traiter')
                    <form method="POST" action="{{ route('admin.quotes.amount', $quote) }}" class="flex items-end gap-2">
                        @csrf
                        @method('PATCH')
                        <label class="min-w-0 flex-1">
                            <span class="field-label">Montant (F CFA)</span>
                            <input type="text" name="amount" inputmode="numeric" autocomplete="off" value="{{ old('amount', $quote->amount !== null ? number_format($quote->amount, 0, ',', ' ') : '') }}" placeholder="Ex. : 450 000" class="field">
                        </label>
                        <button class="btn-primary shrink-0">Enregistrer</button>
                    </form>
                    @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="mt-2 text-xs text-slate-500">Laissez vide si le devis n'est pas encore chiffré.</p>
                @endcan
            </x-admin.section>

            @if ($quote->status === 'gagne' || $quote->review_requested_at || $quote->review)
                <x-admin.review-request class="max-lg:order-3" :record="$quote" />
            @endif

            <x-admin.section class="max-lg:order-3" title="Coordonnées" icon="users">
                <ul class="-my-2 divide-y divide-slate-100 text-sm">
                    @foreach (array_filter([
                        ['phone', 'Téléphone / WhatsApp', $quote->phone, 'tel:'.$tel],
                        $quote->email ? ['mail', 'E-mail', $quote->email, 'mailto:'.$quote->email] : null,
                        $quote->company ? ['briefcase', 'Entreprise', $quote->company, null] : null,
                    ]) as [$icon, $label, $value, $href])
                        <li class="flex items-center gap-3 py-2.5">
                            <x-icon :name="$icon" class="size-4 shrink-0 text-slate-400" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs text-slate-500">{{ $label }}</span>
                                @if ($href)<a href="{{ $href }}" class="block font-medium break-all text-ink hover:text-brand-700">{{ $value }}</a>@else<span class="block font-medium text-ink">{{ $value }}</span>@endif
                            </span>
                            <button type="button" data-copy="{{ $value }}" class="flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="Copier" aria-label="Copier {{ mb_strtolower($label) }}"><x-icon name="clipboard" class="size-4" /></button>
                        </li>
                    @endforeach
                    <x-admin.origin :record="$quote" />
                </ul>
            </x-admin.section>

            @if ($sameContact->isNotEmpty())
                <x-admin.section class="max-lg:order-6" title="Déjà venu" icon="refresh" accent :intro="$sameContact->count().' autre(s) demande(s) avec ce numéro'">
                    <ul class="-my-1 space-y-1">
                        @foreach ($sameContact as $other)
                            <li>
                                <a href="{{ route('admin.quotes.show', $other) }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-sm hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-ink">{{ $other->poleLabel() }}</span>
                                        <span class="block text-xs text-slate-500">{{ $other->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}</span>
                                    </span>
                                    <x-admin.status-badge :status="$other->status" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.section>
            @endif

            <details class="card group overflow-hidden text-sm max-lg:order-7">
                <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 text-slate-600 hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2"><x-icon name="wrench" class="size-4" /> Informations techniques</span>
                    <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                </summary>
                <dl class="space-y-2 border-t border-slate-100 px-5 py-4 text-xs">
                    <div><dt class="text-slate-500">Page d'origine</dt><dd class="break-all text-slate-700">{{ $quote->source_url ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Reçue le</dt><dd class="text-slate-700">{{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }}</dd></div>
                    <div><dt class="text-slate-500">Adresse IP</dt><dd class="text-slate-700">{{ $quote->ip ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Navigateur</dt><dd class="break-all text-slate-700">{{ $quote->user_agent ?: '—' }}</dd></div>
                </dl>
            </details>

            @can('devis-supprimer')
            <div class="flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 max-lg:order-8">
                <p class="text-sm text-red-700/80">Une demande perdue n'a pas besoin d'être supprimée : passez-la en « Perdu ».</p>
                <x-admin.delete-button :action="route('admin.quotes.destroy', $quote)" label="Supprimer la demande" confirm="Supprimer définitivement cette demande et son historique ?" />
            </div>
            @endcan
        </div>
    </div>
</x-layouts.admin>
