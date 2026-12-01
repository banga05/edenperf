<x-layouts.admin title="Inscriptions">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Inscriptions aux formations</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $registrations->total() }} inscription(s)
                @if ($session) pour la session {{ $session->datesLabel() }} de « {{ $session->training->title }} »@endif
            </p>
        </div>
        @if ($session)
            <a href="{{ route('admin.sessions.export', $session) }}" class="btn-primary">Télécharger la liste (Excel)</a>
        @endif
    </x-slot:header>

    @php $base = array_filter(['formation' => $filters['training'], 'session' => $filters['session'], 'q' => $filters['search']]); @endphp
    <div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('admin.registrations.index', $base) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['status'], 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status']])>Toutes <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach (\App\Models\Registration::STATUSES as $key => $label)
            <a href="{{ route('admin.registrations.index', $base + ['statut' => $key]) }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['status'] === $key, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $filters['status'] !== $key])>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </div>

    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
        @if ($filters['status'])<input type="hidden" name="statut" value="{{ $filters['status'] }}">@endif
        @if ($filters['session'])<input type="hidden" name="session" value="{{ $filters['session'] }}">@endif
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Nom, téléphone, e-mail, entreprise…" class="field !pl-12">
        </div>
        <select name="formation" class="field sm:!w-72" onchange="this.form.submit()">
            <option value="">Toutes les formations</option>
            @foreach ($trainings as $t)<option value="{{ $t->id }}" @selected($filters['training'] === $t->id)>{{ $t->title }}</option>@endforeach
        </select>
        <button type="submit" class="btn-primary">Rechercher</button>
    </form>

    @if ($registrations->isEmpty())
        <div class="card p-10 text-center text-slate-500">Aucune inscription ne correspond.</div>
    @else
        <div class="space-y-3">
            @foreach ($registrations as $r)
                <a href="{{ route('admin.registrations.show', $r) }}" class="card card-hover flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:gap-5 sm:p-5">
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-ink">{{ $r->name }}</span>
                            @if ($r->participants > 1)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $r->participants }} personnes</span>@endif
                        </span>
                        <span class="block truncate text-sm text-slate-500">{{ $r->training->title }} · {{ $r->session ? $r->session->datesLabel() : 'sans date' }}</span>
                        <span class="block text-sm text-slate-500">{{ $r->phone }} · reçue {{ $r->created_at->timezone('Africa/Dakar')->diffForHumans() }}</span>
                    </span>
                    <x-admin.registration-status :status="$r->status" class="self-start sm:self-center" />
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $registrations->links() }}</div>
    @endif
</x-layouts.admin>
