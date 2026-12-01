<x-layouts.admin title="Tableau de bord">
    <x-slot:header>
        <div>
            <p class="text-sm text-slate-500">Bonjour {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }} 👋</p>
            <h1 class="text-2xl font-semibold sm:text-3xl">Tableau de bord</h1>
        </div>
        <a href="{{ route('admin.quotes.index', ['statut' => 'nouveau']) }}" class="btn-accent">Traiter les nouvelles demandes <x-icon name="arrow-right" class="size-4" /></a>
    </x-slot:header>

    {{-- Indicateurs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Nouvelles demandes', 'value' => $byStatus['nouveau'] ?? 0, 'icon' => 'sparkles', 'tile' => 'icon-tile-accent', 'href' => route('admin.quotes.index', ['statut' => 'nouveau'])],
            ['label' => 'Demandes ce mois-ci', 'value' => $thisMonth, 'icon' => 'clock', 'tile' => 'icon-tile', 'href' => route('admin.quotes.index')],
            ['label' => 'Total des demandes', 'value' => $total, 'icon' => 'chat', 'tile' => 'icon-tile', 'href' => route('admin.quotes.index')],
            ['label' => 'Taux de réussite', 'value' => $conversion !== null ? $conversion.' %' : '—', 'icon' => 'chart', 'tile' => 'icon-tile-accent', 'href' => route('admin.quotes.index', ['statut' => 'gagne'])],
        ] as $kpi)
            <a href="{{ $kpi['href'] }}" class="card card-hover flex flex-col gap-4 p-5 sm:p-6">
                <span class="{{ $kpi['tile'] }} !size-11"><x-icon :name="$kpi['icon']" class="size-5" /></span>
                <span>
                    <span class="block font-display text-3xl font-semibold text-ink">{{ $kpi['value'] }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $kpi['label'] }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        {{-- Dernières demandes --}}
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-lg font-semibold">Dernières demandes</h2>
                <a href="{{ route('admin.quotes.index') }}" class="text-sm font-semibold text-brand-700">Tout voir →</a>
            </div>
            @forelse ($latest as $quote)
                <a href="{{ route('admin.quotes.show', $quote) }}" class="flex items-center gap-4 border-b border-slate-100 px-5 py-4 last:border-0 hover:bg-slate-50 sm:px-6">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 font-display text-sm font-semibold text-brand-700">{{ mb_strtoupper(mb_substr($quote->name, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium text-ink">{{ $quote->name }}@if ($quote->company) <span class="font-normal text-slate-500">· {{ $quote->company }}</span>@endif</span>
                        <span class="block truncate text-sm text-slate-500">{{ $quote->poleLabel() }} · {{ $quote->created_at->timezone('Africa/Dakar')->diffForHumans() }}</span>
                    </span>
                    <x-admin.status-badge :status="$quote->status" />
                </a>
            @empty
                <p class="px-6 py-10 text-center text-sm text-slate-500">Aucune demande pour l'instant. Elles apparaîtront ici dès qu'un visiteur remplira un formulaire du site.</p>
            @endforelse
        </section>

        <div class="space-y-6">
            {{-- Suivi par statut --}}
            <section class="card p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Suivi des demandes</h2>
                <ul class="mt-4 space-y-3">
                    @foreach (\App\Models\QuoteRequest::STATUSES as $key => $label)
                        @php $n = (int) ($byStatus[$key] ?? 0); $pct = $total ? round(100 * $n / $total) : 0; @endphp
                        <li>
                            <a href="{{ route('admin.quotes.index', ['statut' => $key]) }}" class="block">
                                <div class="flex items-center justify-between text-sm"><x-admin.status-badge :status="$key" /><span class="font-semibold text-ink">{{ $n }}</span></div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-600" style="width: {{ $pct }}%"></div></div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Formations --}}
            @php
                $regNew = \App\Models\Registration::where('status', 'nouveau')->count();
                $regWaiting = \App\Models\Registration::where('status', 'attente')->count();
                $nextSession = \App\Models\TrainingSession::with('training')->where('starts_on', '>=', today())->orderBy('starts_on')->first();
            @endphp
            <section class="card p-5 sm:p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Formations</h2>
                    <a href="{{ route('admin.registrations.index') }}" class="text-sm font-semibold text-brand-700">Inscriptions →</a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <a href="{{ route('admin.registrations.index', ['statut' => 'nouveau']) }}" class="rounded-2xl bg-accent-50 p-4"><span class="block font-display text-2xl font-semibold text-accent-700">{{ $regNew }}</span><span class="text-xs text-slate-600">nouvelle(s) inscription(s)</span></a>
                    <a href="{{ route('admin.registrations.index', ['statut' => 'attente']) }}" class="rounded-2xl bg-amber-50 p-4"><span class="block font-display text-2xl font-semibold text-amber-700">{{ $regWaiting }}</span><span class="text-xs text-slate-600">en liste d'attente</span></a>
                </div>
                <p class="mt-4 text-sm text-slate-600">
                    @if ($nextSession)
                        Prochaine session : <a href="{{ route('admin.trainings.edit', $nextSession->training) }}#sessions" class="font-semibold text-ink hover:text-brand-700">{{ $nextSession->training->title }}</a>, {{ $nextSession->datesLabel() }} ({{ $nextSession->remainingSeats() }} place(s) libre(s)).
                    @else
                        Aucune session programmée. <a href="{{ route('admin.trainings.index') }}" class="font-semibold text-brand-700">Ajouter des dates</a>
                    @endif
                </p>
            </section>

            {{-- Par pôle --}}
            <section class="card p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Par pôle</h2>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach (\App\Support\Poles::all() as $key => $p)
                        <li class="flex items-center justify-between py-2.5"><a href="{{ route('admin.quotes.index', ['pole' => $key]) }}" class="text-slate-700 hover:text-brand-700">{{ $p['name'] }}</a><span class="font-semibold text-ink">{{ $byPole[$key] ?? 0 }}</span></li>
                    @endforeach
                    <li class="flex items-center justify-between py-2.5"><a href="{{ route('admin.quotes.index', ['pole' => 'general']) }}" class="text-slate-700 hover:text-brand-700">Demandes générales</a><span class="font-semibold text-ink">{{ $byPole['general'] ?? 0 }}</span></li>
                </ul>
            </section>
        </div>
    </div>
</x-layouts.admin>
