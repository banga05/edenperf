@php
    use App\Models\Registration;

    $statusStyles = [
        'nouveau' => 'bg-accent-100 text-accent-700 ring-accent-200',
        'contacte' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'confirme' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'paye' => 'bg-green-50 text-green-700 ring-green-200',
        'attente' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'annule' => 'bg-slate-100 text-slate-500 ring-slate-200',
    ];
    $dots = ['nouveau' => 'bg-accent-500', 'contacte' => 'bg-brand-600', 'confirme' => 'bg-violet-500', 'paye' => 'bg-green-600', 'attente' => 'bg-amber-500', 'annule' => 'bg-slate-400'];
    $base = array_filter(['formation' => $filters['training'], 'session' => $filters['session'], 'q' => $filters['search']]);
    $hasFilters = $filters['status'] || $filters['training'] || $filters['session'] || $filters['search'] || $filters['reminders'];
    $initials = fn ($name) => collect(preg_split('/\s+/', trim($name)))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<x-layouts.admin title="Inscriptions">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Inscriptions</h1>
            <p class="mt-1 text-sm text-slate-500">Les personnes inscrites à vos formations, du premier contact au paiement.</p>
        </div>
        @can('formations-voir')<a href="{{ route('admin.trainings.index') }}" class="btn-outline"><x-icon name="academic" class="size-4" /> Formations et sessions</a>@endcan
    </x-slot:header>

    <x-admin.kpis :items="[
        [$counts['nouveau'] ?? 0, 'nouvelle(s) à traiter', 'bell', ($counts['nouveau'] ?? 0) ? 'accent' : 'slate'],
        [$participants, 'participant(s) confirmé(s)', 'users', 'green'],
        [$counts['attente'] ?? 0, 'en liste d\'attente', 'clock', 'brand'],
        [$reminderCount, 'relance(s) prévue(s)', 'calendar', $reminderCount ? 'accent' : 'slate'],
    ]" />

    {{-- ═══ Sessions à venir : remplissage + filtre en un clic ═══ --}}
    @if ($upcoming->isNotEmpty() && ! $session)
        <section class="mb-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-ink">Sessions à venir</h2>
                <span class="text-xs text-slate-500">Cliquez pour voir les inscrits</span>
            </div>
            <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0">
                @foreach ($upcoming as $s)
                    @php $taken = min($s->seats, $s->takenSeats()); $pct = $s->seats ? round(100 * $taken / $s->seats) : 0; @endphp
                    <a href="{{ route('admin.registrations.index', ['session' => $s->id]) }}" class="card card-hover flex w-64 shrink-0 snap-start items-center gap-3 p-3.5">
                        <span class="flex w-12 shrink-0 flex-col items-center rounded-xl bg-brand-950 py-1.5 text-white">
                            <span class="font-display text-lg leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                            <span class="text-[10px] uppercase">{{ $s->starts_on->translatedFormat('M') }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink">{{ $s->training->title }}</span>
                            <span class="mt-1.5 flex items-center gap-2">
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $taken >= $s->seats ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ $pct }}%"></span></span>
                                <span class="text-xs font-semibold whitespace-nowrap text-slate-600">{{ $taken }}/{{ $s->seats }}</span>
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ═══ Session filtrée ═══ --}}
    @if ($session)
        @php $taken = min($session->seats, $session->takenSeats()); @endphp
        <section class="relative isolate mb-6 overflow-hidden rounded-3xl bg-brand-950 p-5 text-white sm:p-6">
            <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <span class="flex w-16 shrink-0 flex-col items-center rounded-2xl bg-white/10 py-2 ring-1 ring-white/15">
                    <span class="font-display text-2xl leading-none font-semibold">{{ $session->starts_on->format('d') }}</span>
                    <span class="mt-1 text-xs uppercase">{{ $session->starts_on->translatedFormat('M Y') }}</span>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-brand-100/70">Session {{ $session->datesLabel() }}{{ $session->schedule ? ' · '.$session->schedule : '' }}</p>
                    <p class="font-display text-xl leading-snug font-semibold">{{ $session->training->title }}</p>
                    <div class="mt-2 flex items-center gap-3">
                        <span class="h-2 w-40 overflow-hidden rounded-full bg-white/15"><span class="block h-full rounded-full bg-accent-400" style="width: {{ $session->seats ? round(100 * $taken / $session->seats) : 0 }}%"></span></span>
                        <span class="text-sm">{{ $taken }} / {{ $session->seats }} places</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.sessions.export', $session) }}" class="btn bg-white text-brand-950 hover:bg-brand-50"><x-icon name="database" class="size-4" /> Liste Excel</a>
                    @if ($session->isPast())
                        @can('inscriptions-traiter')
                            <form method="POST" action="{{ route('admin.certificates.session', $session) }}">@csrf
                                <button class="btn bg-accent-500 text-white hover:bg-accent-600"><x-icon name="academic" class="size-4" /> Envoyer les attestations</button></form>
                        @endcan
                    @endif
                    @can('formations-voir')<a href="{{ route('admin.trainings.edit', $session->training) }}#sessions" class="btn border border-white/20 text-white hover:bg-white/10">Modifier la session</a>@endcan
                    <a href="{{ route('admin.registrations.index') }}" class="btn text-white/80 hover:bg-white/10" aria-label="Retirer le filtre de session">✕</a>
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ Recherche + filtres ═══ --}}
    <form method="GET" class="mb-3 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        @if ($filters['reminders'])<input type="hidden" name="relances" value="1">@endif
        @if ($filters['session'])<input type="hidden" name="session" value="{{ $filters['session'] }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Nom, téléphone, e-mail, entreprise…" class="field !rounded-2xl !py-3.5 !pl-12">
        </div>
        @unless ($session)
            <select name="formation" class="field !rounded-2xl sm:!w-72" onchange="this.form.submit()" aria-label="Formation">
                <option value="">Toutes les formations</option>
                @foreach ($trainings as $t)<option value="{{ $t->id }}" @selected($filters['training'] === $t->id)>{{ $t->title }}</option>@endforeach
            </select>
        @endunless
        <button type="submit" class="btn-primary sm:hidden">Rechercher</button>
    </form>
    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.registrations.index', $base) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['status'] && ! $filters['reminders'], 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] || $filters['reminders']])>Toutes <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (Registration::STATUSES as $key => $label)
            <a href="{{ route('admin.registrations.index', $base + ['statut' => $key]) }}" @class(['flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['status'] === $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] !== $key])>
                <span class="size-2 rounded-full {{ $dots[$key] }}"></span>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
        <a href="{{ route('admin.registrations.index', ['relances' => 1]) }}" @class(['flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-amber-500 text-white ring-amber-500' => $filters['reminders'], 'bg-white text-amber-700 ring-amber-200 hover:bg-amber-50' => ! $filters['reminders']])><x-icon name="bell" class="size-4" /> Relances <span class="opacity-70">{{ $reminderCount }}</span></a>
        @if ($hasFilters)
            <a href="{{ route('admin.registrations.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">× Tout effacer</a>
        @endif
    </div>

    <p class="mb-3 text-sm text-slate-500">{{ $registrations->total() }} inscription(s){{ $hasFilters ? ' correspondant aux filtres' : '' }}</p>

    {{-- ═══ Liste ═══ --}}
    @if ($registrations->isEmpty())
        <x-admin.empty icon="users" :title="$hasFilters ? 'Aucune inscription ne correspond' : 'Aucune inscription pour le moment'"
                       :text="$hasFilters ? 'Essayez d\'autres filtres.' : 'Les inscriptions faites sur le site arrivent ici, avec une alerte par e-mail.'">
            @if ($hasFilters)<a href="{{ route('admin.registrations.index') }}" class="btn-outline">Voir toutes les inscriptions</a>@endif
        </x-admin.empty>
    @else
        <div class="card divide-y divide-slate-100 overflow-hidden">
            @foreach ($registrations as $r)
                <div @class(['group relative flex flex-col gap-3 p-4 transition hover:bg-slate-50/80 sm:flex-row sm:items-center sm:gap-4 sm:px-5', 'bg-accent-50/30' => $r->status === 'nouveau'])>
                    @if ($r->status === 'nouveau')<span class="absolute inset-y-0 left-0 w-1 bg-accent-500" aria-hidden="true"></span>@endif

                    <a href="{{ route('admin.registrations.show', $r) }}" class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 font-display text-sm font-semibold text-brand-700">{{ $initials($r->name) }}</span>
                        <span class="min-w-0">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-ink group-hover:text-brand-700">{{ $r->name }}</span>
                                @if ($r->participants > 1)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ $r->participants }} pers.</span>@endif
                                <x-admin.reminder-chip :record="$r" />
                            </span>
                            <span class="block truncate text-sm text-slate-600">{{ $r->training->title }}</span>
                            <span class="block truncate text-xs text-slate-500">
                                {{ $r->session ? ucfirst($r->session->datesLabel()) : 'Sans date (intéressé)' }} · {{ $r->company ? $r->company.' · ' : '' }}reçue {{ $r->created_at->timezone('Africa/Dakar')->diffForHumans() }}
                            </span>
                        </span>
                    </a>

                    <div class="flex items-center gap-2 pl-14 sm:pl-0">
                        {{-- Statut modifiable sur place --}}
                        @can('inscriptions-traiter')
                        <form method="POST" action="{{ route('admin.registrations.status', $r) }}" class="relative">
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="st-{{ $r->id }}">Statut de {{ $r->name }}</label>
                            <select id="st-{{ $r->id }}" name="status" onchange="this.form.requestSubmit()"
                                    class="cursor-pointer appearance-none rounded-full py-1.5 pr-8 pl-3 text-xs font-semibold ring-1 ring-inset focus:ring-2 focus:outline-none {{ $statusStyles[$r->status] ?? $statusStyles['annule'] }}">
                                @foreach (Registration::STATUSES as $key => $label)<option value="{{ $key }}" @selected($r->status === $key)>{{ $label }}</option>@endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 opacity-70" />
                        </form>
                        @else
                        <x-admin.registration-status :status="$r->status" />
                        @endcan
                        <span class="ml-auto flex items-center gap-1 sm:ml-0">
                            <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="flex size-9 items-center justify-center rounded-full text-[#25D366] hover:bg-green-50" title="WhatsApp" aria-label="Écrire à {{ $r->name }} sur WhatsApp"><x-icon name="whatsapp" class="size-5" /></a>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $r->phone) }}" class="flex size-9 items-center justify-center rounded-full text-brand-700 hover:bg-brand-50" title="Appeler {{ $r->phone }}" aria-label="Appeler {{ $r->name }}"><x-icon name="phone" class="size-4" /></a>
                            <a href="{{ route('admin.registrations.show', $r) }}" class="flex size-9 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-brand-700" title="Ouvrir la fiche" aria-label="Ouvrir la fiche de {{ $r->name }}"><x-icon name="arrow-right" class="size-4" /></a>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $registrations->links() }}</div>
    @endif
</x-layouts.admin>
