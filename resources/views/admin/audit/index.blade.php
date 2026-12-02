@php
    use App\Models\AuditLog;
    use App\Support\Audit;
    $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $days = $logs->getCollection()->groupBy(fn ($l) => $l->created_at->timezone('Africa/Dakar')->toDateString());
    $dayLabel = function (string $date) {
        $d = \Illuminate\Support\Carbon::parse($date, 'Africa/Dakar');
        $today = now('Africa/Dakar');

        return match (true) {
            $d->isSameDay($today) => "Aujourd'hui",
            $d->isSameDay($today->copy()->subDay()) => 'Hier',
            default => ucfirst($d->translatedFormat('l j F Y')),
        };
    };
@endphp
<x-layouts.admin title="Journal d'activité">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Journal d'activité</h1>
            <p class="mt-1 text-sm text-slate-500">Qui a fait quoi dans le back-office : créations, modifications, suppressions, connexions.</p>
        </div>
        <a href="{{ route('admin.audit.export', request()->query()) }}" class="btn-outline"><x-icon name="database" class="size-4" /> Exporter (Excel)</a>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$stats['today'], 'action(s) aujourd\'hui', 'clock', 'brand'],
        [$stats['week'], 'action(s) sur 7 jours', 'chart', 'slate'],
        [$stats['people'], 'personne(s) active(s) sur 7 jours', 'users', 'green'],
        [$stats['failed'], 'connexion(s) refusée(s) sur 7 jours', 'shield', $stats['failed'] ? 'accent' : 'slate'],
    ]" />

    {{-- ═══ Filtres ═══ --}}
    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-4">
        <div class="relative sm:col-span-2">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Élément, personne…" class="field !pl-12" aria-label="Rechercher">
        </div>
        <select name="utilisateur" class="field" aria-label="Utilisateur">
            <option value="">Tout le monde</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected($filters['user'] === $u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <select name="action" class="field" aria-label="Action">
            <option value="">Toutes les actions</option>
            @foreach (AuditLog::ACTIONS as $key => [$label])<option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>@endforeach
        </select>
        <select name="module" class="field" aria-label="Module">
            <option value="">Tous les modules</option>
            @foreach ($modules as $m)<option value="{{ $m }}" @selected($filters['module'] === $m)>{{ $m }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 rounded-xl border border-slate-300 bg-white pl-3 focus-within:border-brand-600"><span class="text-xs text-slate-500">Du</span>
            <input type="date" name="du" value="{{ $filters['from']?->format('Y-m-d') }}" class="w-full border-0 bg-transparent py-3 pr-3 text-sm focus:ring-0 focus:outline-none"></label>
        <label class="flex items-center gap-2 rounded-xl border border-slate-300 bg-white pl-3 focus-within:border-brand-600"><span class="text-xs text-slate-500">Au</span>
            <input type="date" name="au" value="{{ $filters['to']?->format('Y-m-d') }}" class="w-full border-0 bg-transparent py-3 pr-3 text-sm focus:ring-0 focus:outline-none"></label>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filtrer</button>
            @if ($hasFilters)<a href="{{ route('admin.audit.index') }}" class="btn text-red-600 hover:bg-red-50" title="Effacer les filtres">×</a>@endif
        </div>
    </form>

    {{-- ═══ Fil d'activité ═══ --}}
    @if ($logs->isEmpty())
        <x-admin.empty icon="clock" title="Aucune activité" text="{{ $hasFilters ? 'Aucune action ne correspond à ces filtres.' : 'Les actions du back-office apparaîtront ici.' }}" />
    @else
        <div class="space-y-6">
            @foreach ($days as $date => $entries)
                <section>
                    <h2 class="sticky top-16 z-10 mb-3 inline-flex rounded-full bg-slate-100/90 px-3 py-1 text-xs font-semibold text-slate-600 backdrop-blur lg:top-2">{{ $dayLabel($date) }} · {{ $entries->count() }}</h2>
                    <div class="card divide-y divide-slate-100 overflow-hidden">
                        @foreach ($entries as $log)
                            @php [$aLabel, $aTone, $aIcon] = $log->actionMeta(); $changes = $log->changes ?? []; @endphp
                            <details class="group" @if (! $changes) data-static @endif>
                                <summary @class(['flex items-center gap-3 px-4 py-3.5 sm:px-5 [&::-webkit-details-marker]:hidden list-none', 'cursor-pointer hover:bg-slate-50' => $changes])>
                                    @if ($log->user)
                                        <x-admin.avatar :user="$log->user" size="size-9" text="text-xs" />
                                    @else
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="users" class="size-4" /></span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                            <span class="font-semibold text-ink">{{ $log->user_name ?: 'Inconnu' }}</span>
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $aTone }}"><x-icon :name="$aIcon" class="size-3" /> {{ $aLabel }}</span>
                                            @if ($log->module)<span class="text-xs text-slate-500">{{ $log->module }}</span>@endif
                                        </span>
                                        @if ($log->subject_label)<span class="mt-0.5 block truncate text-sm text-slate-600">{{ $log->subject_label }}</span>@endif
                                    </span>
                                    <span class="shrink-0 text-right text-xs text-slate-400">
                                        <span class="block">{{ $log->created_at->timezone('Africa/Dakar')->format('H:i') }}</span>
                                        @if ($changes)<span class="mt-0.5 block font-semibold text-brand-700">{{ count($changes) }} champ(s) <span class="inline-block transition group-open:rotate-180">▾</span></span>@endif
                                    </span>
                                </summary>
                                @if ($changes)
                                    <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-5 sm:pl-[4.25rem]">
                                        <div class="overflow-x-auto">
                                            <table class="w-full min-w-[28rem] text-left text-xs">
                                                <thead class="text-slate-500"><tr><th class="py-1 pr-4 font-medium">Champ</th><th class="py-1 pr-4 font-medium">Avant</th><th class="py-1 font-medium">Après</th></tr></thead>
                                                <tbody class="divide-y divide-slate-200/70">
                                                    @foreach ($changes as $field => [$before, $after])
                                                        <tr class="align-top">
                                                            <td class="py-2 pr-4 font-semibold text-ink">{{ Audit::fieldLabel($field) }}</td>
                                                            <td class="py-2 pr-4 break-words text-red-700/80"><span class="rounded bg-red-50 px-1">{{ $before ?? '—' }}</span></td>
                                                            <td class="py-2 break-words text-green-800"><span class="rounded bg-green-50 px-1">{{ $after ?? '—' }}</span></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        @if ($log->ip)<p class="mt-3 text-[11px] text-slate-400">Adresse IP : {{ $log->ip }}</p>@endif
                                    </div>
                                @endif
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
</x-layouts.admin>
