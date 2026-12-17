@php
    $hour = (int) $now->format('G');
    $greeting = $hour < 18 ? 'Bonjour' : 'Bonsoir';
    $first = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
    $todoTotal = $todoCounts['quotes'] + $todoCounts['registrations'];
    $remindersCount = $reminders->count();
    $reviewsCount = $reviewsToCheck->count();
    $actionsTotal = $todoTotal + $remindersCount + $unpaidCount + $reviewsCount;

    // Graphique : échelle arrondie, 3 lignes de repère
    $maxWeek = max(1, max(array_map(fn ($w) => $w['quotes'] + $w['registrations'], $weeks)));
    $step = max(1, (int) ceil($maxWeek / 3));
    $scaleMax = $step * 3;
    $weeksTotalQ = array_sum(array_column($weeks, 'quotes'));
    $weeksTotalR = array_sum(array_column($weeks, 'registrations'));
@endphp
<x-layouts.admin title="Tableau de bord">

    {{-- ═══ En-tête ═══ --}}
    <div class="relative isolate mb-6 overflow-hidden rounded-3xl bg-brand-950 p-6 text-white sm:p-8">
        <div class="bg-grid absolute inset-0 -z-10 opacity-60"></div>
        <div class="absolute -top-24 -right-16 -z-10 size-72 rounded-full bg-brand-600/50 blur-[90px]"></div>
        <div class="absolute -bottom-28 left-1/3 -z-10 size-72 rounded-full bg-accent-500/30 blur-[90px]"></div>
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-sm text-brand-100/70 first-letter:uppercase">{{ $now->translatedFormat('l j F Y') }}</p>
                <h1 class="mt-1 text-2xl font-semibold !text-white sm:text-3xl">{{ $greeting }} {{ $first }} 👋</h1>
                <p class="mt-2 text-brand-100/80">
                    @if ($actionsTotal)
                        @php
                            $parts = array_filter([
                                $todoCounts['quotes'] ? $todoCounts['quotes'].' nouvelle(s) demande(s)' : null,
                                $todoCounts['registrations'] ? $todoCounts['registrations'].' nouvelle(s) inscription(s)' : null,
                                $remindersCount ? $remindersCount.' relance(s) à faire' : null,
                                $unpaidCount ? $unpaidCount.' paiement(s) en attente' : null,
                                $reviewsCount ? $reviewsCount.' avis à valider' : null,
                            ]);
                            $last = array_pop($parts);
                        @endphp
                        Aujourd'hui : <strong class="text-white">{{ $parts ? implode(', ', $parts).' et '.$last : $last }}</strong>.
                    @else
                        Tout est à jour : aucune nouvelle demande en attente. 🎉
                    @endif
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                @foreach (array_filter([
                    auth()->user()->can('publications-gerer') ? ['route' => route('admin.posts.create'), 'icon' => 'book', 'label' => 'Nouvel article'] : null,
                    auth()->user()->can('formations-gerer') ? ['route' => route('admin.trainings.index'), 'icon' => 'clock', 'label' => 'Ajouter une session'] : null,
                    auth()->user()->can('realisations-gerer') ? ['route' => route('admin.projects.create'), 'icon' => 'briefcase', 'label' => 'Nouvelle réalisation'] : null,
                    ['route' => route('home'), 'icon' => 'external', 'label' => 'Voir le site', 'blank' => true],
                ]) as $a)
                    <a href="{{ $a['route'] }}" @if (! empty($a['blank'])) target="_blank" @endif class="flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-medium text-white backdrop-blur transition hover:bg-white/20">
                        <x-icon :name="$a['icon']" class="size-4 text-accent-300" /> {{ $a['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ═══ Indicateurs ═══ --}}
    <div @class(['grid grid-cols-2 gap-4 [&>*]:min-w-0', 'xl:grid-cols-4' => count($kpis) <= 4, 'sm:grid-cols-3 xl:grid-cols-5' => count($kpis) === 5, '[&>*:first-child]:col-span-2 sm:[&>*:first-child]:col-span-1' => count($kpis) % 2 === 1])>
        @foreach ($kpis as $i => $k)
            <a href="{{ $k['href'] }}" class="card card-hover flex flex-col p-5 sm:p-6">
                <div class="flex items-start justify-between gap-2">
                    <span class="{{ $i % 2 ? 'icon-tile-accent' : 'icon-tile' }} !size-10 !rounded-xl"><x-icon :name="$k['icon']" class="size-5" /></span>
                    @if ($k['delta'] !== null)
                        <span @class(['inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-xs font-semibold',
                            'bg-green-50 text-green-700' => $k['delta'] > 0,
                            'bg-red-50 text-red-700' => $k['delta'] < 0,
                            'bg-slate-100 text-slate-600' => $k['delta'] === 0])
                            title="Par rapport au mois dernier à la même date">
                            {{ $k['delta'] > 0 ? '▲' : ($k['delta'] < 0 ? '▼' : '=') }} {{ abs($k['delta']) }} %
                        </span>
                    @endif
                </div>
                <span class="mt-4 font-display text-3xl font-semibold text-ink">{{ $k['value'] }}</span>
                <span class="mt-0.5 text-sm font-medium text-slate-700">{{ $k['label'] }}</span>
                <span class="text-xs text-slate-500">{{ $k['sub'] }}</span>
            </a>
        @endforeach
    </div>

    <div @class(['mt-6 grid grid-cols-1 gap-6 [&>*]:min-w-0', 'xl:grid-cols-[1.55fr_1fr]' => $show['chart']])>
        {{-- ═══ Activité (graphique) ═══ --}}
        @if ($show['chart'])
        <section class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Activité des 8 dernières semaines</h2>
                    <p class="text-sm text-slate-500">{{ collect([$show['quotes'] ? $weeksTotalQ.' demande(s) de devis' : null, $show['registrations'] ? $weeksTotalR.' inscription(s)' : null])->filter()->join(' · ') }}</p>
                </div>
                <div class="flex gap-4 text-sm text-slate-600" aria-hidden="true">
                    @if ($show['quotes'])<span class="flex items-center gap-2"><span class="size-3 rounded-[3px] bg-[#1a3cc9]"></span>Devis</span>@endif
                    @if ($show['registrations'])<span class="flex items-center gap-2"><span class="size-3 rounded-[3px] bg-[#e0652a]"></span>Inscriptions</span>@endif
                </div>
            </div>

            <div class="relative mt-6" data-chart>
                <div class="relative h-56 pl-8">
                    {{-- Lignes de repère --}}
                    @for ($g = 0; $g <= 3; $g++)
                        <div class="absolute right-0 left-8 border-t {{ $g === 0 ? 'border-slate-300' : 'border-dashed border-slate-100' }}" style="bottom: {{ $g * 33.333 }}%">
                            <span class="absolute -top-2 -left-8 w-6 text-right text-[11px] text-slate-400">{{ $g * $step }}</span>
                        </div>
                    @endfor
                    {{-- Barres --}}
                    <div class="absolute inset-0 left-8 flex items-end justify-around gap-2 sm:gap-4">
                        @foreach ($weeks as $w)
                            @php $total = $w['quotes'] + $w['registrations']; @endphp
                            <div class="group relative flex h-full w-full max-w-12 cursor-default flex-col items-center justify-end" tabindex="0"
                                 data-tip="<strong>{{ $w['range'] }}</strong>@if ($show['quotes'])<br>Devis : {{ $w['quotes'] }}@endif @if ($show['registrations'])<br>Inscriptions : {{ $w['registrations'] }}@endif">
                                @if ($total)
                                    <span class="mb-1 text-xs font-semibold text-slate-700">{{ $total }}</span>
                                @endif
                                <div class="flex w-full flex-col-reverse gap-[2px]" style="height: {{ $total ? round(100 * $total / $scaleMax, 2) : 0 }}%">
                                    @if ($w['quotes'])
                                        <div class="w-full bg-[#1a3cc9] transition group-hover:opacity-85 {{ $w['registrations'] ? '' : 'rounded-t-[4px]' }}" style="flex: {{ $w['quotes'] }}"></div>
                                    @endif
                                    @if ($w['registrations'])
                                        <div class="w-full rounded-t-[4px] bg-[#e0652a] transition group-hover:opacity-85" style="flex: {{ $w['registrations'] }}"></div>
                                    @endif
                                </div>
                                {{-- zone de survol plus grande que la barre --}}
                                <div class="absolute inset-x-[-6px] inset-y-0 rounded-lg group-hover:bg-slate-500/5 group-focus:bg-slate-500/5"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-2 flex justify-around gap-2 pl-8 sm:gap-4">
                    @foreach ($weeks as $w)
                        <span @class(['w-full max-w-12 text-center text-[11px]', 'font-semibold text-ink' => $w['current'], 'text-slate-500' => ! $w['current']])>{{ $w['current'] ? 'Cette sem.' : $w['label'] }}</span>
                    @endforeach
                </div>
                <div data-chart-tip hidden class="pointer-events-none absolute z-10 rounded-xl bg-brand-950 px-3 py-2 text-xs leading-relaxed text-white shadow-xl"></div>
            </div>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-slate-500 hover:text-brand-700">Voir les chiffres en tableau</summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="text-xs text-slate-500"><tr><th class="py-1 pr-4 font-medium">Semaine</th><th class="py-1 pr-4 font-medium">Devis</th><th class="py-1 font-medium">Inscriptions</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($weeks as $w)<tr><td class="py-1.5 pr-4">{{ $w['range'] }}</td><td class="py-1.5 pr-4">{{ $w['quotes'] }}</td><td class="py-1.5">{{ $w['registrations'] }}</td></tr>@endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
        @endif

        {{-- ═══ À traiter ═══ --}}
        <section class="card flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="flex items-center gap-2 text-lg font-semibold">À traiter @if ($actionsTotal)<span class="rounded-full bg-accent-500 px-2 py-0.5 text-xs font-semibold text-white">{{ $actionsTotal }}</span>@endif</h2>
                @if ($todoCounts['waiting'])
                    <a href="{{ route('admin.registrations.index', ['statut' => 'attente']) }}" class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">{{ $todoCounts['waiting'] }} en liste d'attente</a>
                @endif
            </div>
            <div class="flex-1 divide-y divide-slate-100">
                @foreach ($reminders as $rem)
                    <div @class(['flex items-center gap-3 px-5 py-3.5 sm:px-6', 'bg-red-50/60 hover:bg-red-50' => $rem['state'] === 'late', 'bg-amber-50/50 hover:bg-amber-50' => $rem['state'] !== 'late'])>
                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-xl text-white', 'bg-red-600' => $rem['state'] === 'late', 'bg-amber-500' => $rem['state'] !== 'late'])><x-icon name="bell" class="size-4" /></span>
                        <a href="{{ $rem['url'] }}" class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink">{{ $rem['name'] }}</span>
                            <span class="block truncate text-xs text-slate-600"><span @class(['font-semibold', 'text-red-700' => $rem['state'] === 'late', 'text-amber-700' => $rem['state'] !== 'late'])>Relance {{ $rem['when'] }}</span> · {{ $rem['note'] }}</span>
                        </a>
                        <a href="{{ $rem['whatsapp'] }}" target="_blank" rel="noopener" class="flex size-9 shrink-0 items-center justify-center rounded-full text-[#25D366] hover:bg-green-50" title="Écrire sur WhatsApp" aria-label="Écrire à {{ $rem['name'] }} sur WhatsApp"><x-icon name="whatsapp" class="size-5" /></a>
                    </div>
                @endforeach
                @foreach ($unpaid as $o)
                    <div class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 sm:px-6">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><x-icon name="banknotes" class="size-4" /></span>
                        <a href="{{ $o['url'] }}" class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2"><span class="truncate text-sm font-semibold text-ink">{{ $o['name'] }}</span><span class="shrink-0 text-xs font-semibold text-amber-700">{{ $o['amount'] }}</span></span>
                            <span class="block truncate text-xs text-slate-500">Paiement en attente · {{ $o['detail'] }} · {{ $o['at']->diffForHumans() }}{{ $o['reminded'] ? ' · rappel envoyé' : '' }}{{ $o['expires'] ? ' · annulé auto '.($o['expires']->isPast() ? 'bientôt' : $o['expires']->diffForHumans()) : '' }}</span>
                        </a>
                        <a href="{{ $o['whatsapp'] }}" target="_blank" rel="noopener" class="flex size-9 shrink-0 items-center justify-center rounded-full text-[#25D366] hover:bg-green-50" title="Relancer sur WhatsApp" aria-label="Relancer {{ $o['name'] }} sur WhatsApp"><x-icon name="whatsapp" class="size-5" /></a>
                    </div>
                @endforeach
                @foreach ($reviewsToCheck->take(3) as $t)
                    <a href="{{ route('admin.testimonials.edit', $t) }}" class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 sm:px-6">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><x-icon name="star" class="size-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2"><span class="truncate text-sm font-semibold text-ink">{{ $t->name }}</span><span class="shrink-0 text-xs tracking-tight text-amber-500" aria-label="{{ $t->rating }} sur 5">{{ str_repeat('★', (int) $t->rating) }}</span></span>
                            <span class="block truncate text-xs text-slate-500">Avis à valider · « {{ $t->quote }} »</span>
                        </span>
                        <x-icon name="arrow-right" class="size-4 shrink-0 text-slate-400" />
                    </a>
                @endforeach
                @forelse ($todo as $item)
                    <div class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 sm:px-6">
                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-xl', 'bg-brand-50 text-brand-700' => $item['type'] === 'Devis', 'bg-accent-50 text-accent-600' => $item['type'] !== 'Devis'])><x-icon :name="$item['icon']" class="size-4" /></span>
                        <a href="{{ $item['url'] }}" class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink">{{ $item['name'] }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $item['type'] }} · {{ $item['detail'] }} · {{ $item['at']->diffForHumans() }}</span>
                        </a>
                        <a href="{{ $item['whatsapp'] }}" target="_blank" rel="noopener" class="flex size-9 shrink-0 items-center justify-center rounded-full text-[#25D366] hover:bg-green-50" title="Répondre sur WhatsApp" aria-label="Répondre à {{ $item['name'] }} sur WhatsApp"><x-icon name="whatsapp" class="size-5" /></a>
                    </div>
                @empty
                    @if (! $remindersCount && ! $unpaidCount && ! $reviewsCount)
                    <div class="flex h-full flex-col items-center justify-center px-6 py-12 text-center">
                        <span class="flex size-14 items-center justify-center rounded-full bg-green-50 text-green-600"><x-icon name="check" class="size-7" /></span>
                        <p class="mt-4 font-medium text-ink">Rien à traiter</p>
                        <p class="text-sm text-slate-500">Les nouvelles demandes, inscriptions, relances, paiements en attente et avis à valider apparaîtront ici.</p>
                    </div>
                    @endif
                @endforelse
            </div>
            @if ($show['quotes'] || $show['registrations'])
            <div class="flex border-t border-slate-100 text-center text-xs font-semibold sm:text-sm [&>*+*]:border-l [&>*+*]:border-slate-100">
                @if ($show['quotes'])<a href="{{ route('admin.quotes.index', ['statut' => 'nouveau']) }}" class="flex-1 px-1.5 py-3 text-brand-700 hover:bg-slate-50 sm:px-3">Demandes ({{ $todoCounts['quotes'] }})</a>@endif
                @if ($show['registrations'])<a href="{{ route('admin.registrations.index', ['statut' => 'nouveau']) }}" class="flex-1 px-1.5 py-3 text-brand-700 hover:bg-slate-50 sm:px-3">Inscriptions ({{ $todoCounts['registrations'] }})</a>@endif
                @if ($canOrders && $unpaidCount)<a href="{{ route('admin.orders.index', ['statut' => 'en_attente']) }}" class="flex-1 px-1.5 py-3 text-brand-700 hover:bg-slate-50 sm:px-3">Impayés ({{ $unpaidCount }})</a>@endif
                @if ($reviewsCount)<a href="{{ route('admin.testimonials.index') }}" class="flex-1 px-1.5 py-3 text-brand-700 hover:bg-slate-50 sm:px-3">Avis ({{ $reviewsCount }})</a>@endif
            </div>
            @endif
            @if ($upcomingReminders)
                <a href="{{ $show['quotes'] ? route('admin.quotes.index', ['relances' => 1]) : route('admin.registrations.index', ['relances' => 1]) }}" class="flex items-center justify-center gap-2 border-t border-slate-100 px-3 py-2.5 text-xs text-slate-500 hover:bg-slate-50"><x-icon name="bell" class="size-3.5" /> {{ $upcomingReminders }} relance(s) prévue(s) les prochains jours</a>
            @endif
        </section>
    </div>

    @php $blocks = (int) $show['quotes'] + (int) $show['trainings'] + (int) ! empty($content); @endphp
    @if ($blocks)
    <div @class(['mt-6 grid grid-cols-1 gap-6 [&>*]:min-w-0', 'lg:grid-cols-3' => $blocks === 3, 'lg:grid-cols-2' => $blocks === 2])>
        {{-- ═══ Suivi des devis ═══ --}}
        @if ($show['quotes'])
        <section class="card p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Suivi des devis</h2>
                <span class="text-sm text-slate-500">{{ $pipelineTotal }} au total</span>
            </div>
            <ul class="mt-5 space-y-3.5">
                @foreach ($pipeline as $key => $p)
                    @php $pct = $pipelineTotal ? round(100 * $p['count'] / $pipelineTotal) : 0; @endphp
                    <li>
                        <a href="{{ route('admin.quotes.index', ['statut' => $key]) }}" class="group block">
                            <div class="flex items-center justify-between text-sm"><span class="text-slate-700 group-hover:text-brand-700">{{ $p['label'] }}</span><span class="font-semibold text-ink">{{ $p['count'] }}</span></div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ ['nouveau' => 'bg-accent-500', 'gagne' => 'bg-green-600', 'perdu' => 'bg-slate-400'][$key] ?? 'bg-brand-600' }}" style="width: {{ $pct }}%"></div></div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        @endif

        {{-- ═══ Prochaines sessions ═══ --}}
        @if ($show['trainings'])
        <section class="card p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Prochaines sessions</h2>
                @can('formations-voir')<a href="{{ route('admin.trainings.index') }}" class="text-sm font-semibold text-brand-700">Formations →</a>@endcan
            </div>
            <ul class="mt-4 space-y-3">
                @forelse ($sessions as $s)
                    @php $taken = min($s->seats, $s->takenSeats()); $pct = $s->seats ? round(100 * $taken / $s->seats) : 0; @endphp
                    <li>
                        <a href="{{ auth()->user()->can('formations-voir') ? route('admin.trainings.edit', $s->training).'#sessions' : route('admin.registrations.index', ['session' => $s->id]) }}" class="flex items-center gap-3 rounded-2xl p-2 hover:bg-slate-50">
                            <span class="flex w-12 shrink-0 flex-col items-center rounded-xl bg-brand-950 py-1.5 text-white">
                                <span class="font-display text-lg leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                                <span class="text-[10px] uppercase">{{ $s->starts_on->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $s->training->title }}</span>
                                <span class="mt-1 flex items-center gap-2">
                                    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $taken >= $s->seats ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ $pct }}%"></span></span>
                                    <span class="text-xs whitespace-nowrap text-slate-500">{{ $taken }}/{{ $s->seats }}</span>
                                </span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">Aucune session programmée. <a href="{{ route('admin.trainings.index') }}" class="font-semibold text-brand-700">Ajouter des dates</a></li>
                @endforelse
            </ul>
        </section>
        @endif

        {{-- ═══ Contenu du site ═══ --}}
        @if (! empty($content))
        <section class="card p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Contenu du site</h2>
            <ul class="mt-4 grid grid-cols-2 gap-2.5">
                @foreach ($content as $c)
                    <li>
                        <a href="{{ $c['href'] }}" class="block rounded-2xl border border-slate-100 p-3 transition hover:border-brand-200 hover:bg-brand-50/40">
                            <span class="flex items-center justify-between">
                                <span class="font-display text-xl font-semibold text-ink">{{ $c['value'] }}@isset($c['of'])<span class="text-sm font-normal text-slate-400"> / {{ $c['of'] }}</span>@endisset</span>
                                <x-icon :name="$c['icon']" class="size-4 text-slate-400" />
                            </span>
                            <span class="block text-xs text-slate-600">{{ $c['label'] }}</span>
                            @if (! empty($c['extra']))<span class="block text-[11px] text-accent-600">{{ $c['extra'] }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($lastPost)
                <p class="mt-4 text-xs text-slate-500">Dernier article : <a href="{{ route('admin.posts.edit', $lastPost) }}" class="font-medium text-ink hover:text-brand-700">{{ \Illuminate\Support\Str::limit($lastPost->title, 50) }}</a>, {{ $lastPost->published_at->diffForHumans() }}.</p>
            @endif
        </section>
        @endif
    </div>
    @endif
</x-layouts.admin>
