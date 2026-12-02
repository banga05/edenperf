@php
    use App\Http\Controllers\Admin\NotificationController;
    $items = $notifications->getCollection()->map(fn ($n) => NotificationController::present($n) + ['day' => $n->created_at->timezone('Africa/Dakar')->toDateString()]);
    $days = $items->groupBy('day');
    $dayLabel = function (string $date) {
        $d = \Illuminate\Support\Carbon::parse($date, 'Africa/Dakar');
        $today = now('Africa/Dakar');

        return match (true) {
            $d->isSameDay($today) => "Aujourd'hui",
            $d->isSameDay($today->copy()->subDay()) => 'Hier',
            default => ucfirst($d->translatedFormat('l j F Y')),
        };
    };
    $keep = fn (array $extra) => array_filter(array_merge(['filtre' => $filter, 'groupe' => $group], $extra), fn ($v) => $v !== null && $v !== '');
    $groupIcons = ['Clients' => 'chat', 'Formations' => 'academic', 'Équipe & sécurité' => 'shield'];
@endphp
<x-layouts.admin title="Notifications">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Notifications</h1>
            <p class="mt-1 text-sm text-slate-500">Les nouveautés qui vous concernent : demandes, inscriptions, relances, équipe et sécurité.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($unread)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}" data-once>@csrf
                    <button type="submit" class="btn-primary"><x-icon name="check" class="size-4" /> Tout marquer comme lu</button>
                </form>
            @endif
            @if ($total - $unread > 0)
                <form method="POST" action="{{ route('admin.notifications.clear') }}" data-once>@csrf @method('DELETE')
                    <button type="submit" class="btn-outline"><x-icon name="x" class="size-4" /> Supprimer les lues</button>
                </form>
            @endif
        </div>
    </x-slot:header>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="min-w-0">
            {{-- Filtres --}}
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="inline-flex self-start rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
                    <a href="{{ route('admin.notifications.index', $keep(['filtre' => null])) }}" @class(['rounded-xl px-4 py-2 text-sm font-medium whitespace-nowrap', 'bg-brand-950 text-white' => $filter !== 'non-lues', 'text-slate-600 hover:text-ink' => $filter === 'non-lues'])>Toutes <span class="opacity-60">{{ $total }}</span></a>
                    <a href="{{ route('admin.notifications.index', $keep(['filtre' => 'non-lues'])) }}" @class(['rounded-xl px-4 py-2 text-sm font-medium whitespace-nowrap', 'bg-brand-950 text-white' => $filter === 'non-lues', 'text-slate-600 hover:text-ink' => $filter !== 'non-lues'])>Non lues <span class="opacity-60">{{ $unread }}</span></a>
                </div>
                <div class="-mx-4 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0">
                    <a href="{{ route('admin.notifications.index', $keep(['groupe' => null])) }}" @class(['shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $group, 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' => $group])>Tout</a>
                    @foreach ($groups as $g)
                        <a href="{{ route('admin.notifications.index', $keep(['groupe' => $g])) }}" @class(['flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $group === $g, 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' => $group !== $g])><x-icon :name="$groupIcons[$g] ?? 'bell'" class="size-4" /> {{ $g }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Liste --}}
            @if ($items->isEmpty())
                <x-admin.empty icon="bell" :title="$filter === 'non-lues' ? 'Tout est lu' : 'Aucune notification'" text="Les nouvelles demandes, inscriptions, relances et alertes de l'équipe apparaîtront ici, et dans la cloche en haut du menu." />
            @else
                <div class="space-y-6">
                    @foreach ($days as $date => $entries)
                        <section>
                            <h2 class="mb-3 inline-flex rounded-full bg-slate-200/70 px-3 py-1 text-xs font-semibold text-slate-600">{{ $dayLabel($date) }}</h2>
                            <div class="card divide-y divide-slate-100 overflow-hidden">
                                @foreach ($entries as $n)
                                    <div @class(['group flex items-start gap-3 px-4 py-4 sm:px-5', 'bg-brand-50/40' => $n['unread']])>
                                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl {{ $n['tone'] }}"><x-icon :name="$n['icon']" class="size-5" /></span>
                                        <a href="{{ $n['url'] }}" class="min-w-0 flex-1">
                                            <span class="flex items-center gap-2">
                                                <span @class(['text-sm', 'font-semibold text-ink' => $n['unread'], 'font-medium text-slate-700' => ! $n['unread']])>{{ $n['title'] }}</span>
                                                @if ($n['unread'])<span class="size-2 shrink-0 rounded-full bg-accent-500" title="Non lue"></span>@endif
                                            </span>
                                            @if ($n['body'])<span class="mt-0.5 block text-sm text-slate-500">{{ $n['body'] }}</span>@endif
                                            <span class="mt-1 block text-xs text-slate-400" title="{{ $n['at'] }}">{{ $n['label'] }} · {{ $n['ago'] }}</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.notifications.destroy', $n['id']) }}">@csrf @method('DELETE')
                                            <button type="submit" class="flex size-8 items-center justify-center rounded-full text-slate-300 transition hover:bg-red-50 hover:text-red-600 sm:opacity-0 sm:group-hover:opacity-100" title="Supprimer" aria-label="Supprimer la notification"><x-icon name="x" class="size-4" /></button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
                <div class="mt-6">{{ $notifications->links() }}</div>
            @endif
        </div>

        {{-- ═══ Réglages personnels ═══ --}}
        <form id="reglages" method="POST" action="{{ route('admin.notifications.preferences') }}" class="card scroll-mt-20 overflow-hidden lg:sticky lg:top-20" data-once>
            @csrf
            @method('PUT')
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="flex items-center gap-2 font-semibold text-ink"><x-icon name="wrench" class="size-5 text-brand-600" /> Mes réglages</h2>
                <p class="text-xs text-slate-500">Choisissez ce que vous voulez recevoir. Seuls les sujets liés à vos droits sont proposés.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($types as $g => $list)
                    <div class="px-5 py-4">
                        <p class="mb-2 flex items-center gap-2 text-xs font-semibold tracking-wide text-slate-500 uppercase"><x-icon :name="$groupIcons[$g] ?? 'bell'" class="size-4" /> {{ $g }}</p>
                        <div class="space-y-1">
                            @foreach ($list as $key => [$label, $help])
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl px-2 py-2 hover:bg-slate-50">
                                    <span class="min-w-0"><span class="block text-sm font-medium text-ink">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $help }}</span></span>
                                    <input type="checkbox" name="enabled[]" value="{{ $key }}" @checked(! in_array($key, $disabled, true)) class="peer sr-only">
                                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition peer-checked:bg-brand-600 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500">Aucune notification disponible avec vos droits actuels.</p>
                @endforelse
            </div>
            @if ($types)
                <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                    <button type="submit" class="btn-primary w-full">Enregistrer mes réglages</button>
                </div>
            @endif
        </form>
    </div>
</x-layouts.admin>
