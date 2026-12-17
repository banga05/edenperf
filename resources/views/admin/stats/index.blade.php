@php
    use App\Http\Controllers\Admin\StatsController;
    use App\Models\QuoteRequest;

    // Séries du graphique : couleurs dans un ordre fixe (palette vérifiée pour les daltoniens)
    $legend = array_values(array_filter([
        $show['quotes'] ? ['key' => 'quotes', 'label' => 'Demandes de devis', 'color' => '#1a3cc9'] : null,
        $show['registrations'] ? ['key' => 'registrations', 'label' => 'Inscriptions', 'color' => '#e0652a'] : null,
        $show['quotes'] ? ['key' => 'prospects', 'label' => 'Modèles gratuits', 'color' => '#0f9d7a'] : null,
    ]));
    $totals = collect($series)->map(fn ($b) => collect($legend)->sum(fn ($l) => $b[$l['key']]));
    $step = max(1, (int) ceil(max(1, $totals->max()) / 3));
    $scaleMax = $step * 3;
    $money = fn (?int $v) => QuoteRequest::money($v);
@endphp
<x-layouts.admin title="Statistiques">
    <x-slot:header>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold sm:text-3xl">Statistiques commerciales</h1>
                <p class="mt-1 text-sm text-slate-500">Du {{ $from->day === 1 ? '1er '.$from->translatedFormat('F Y') : $from->translatedFormat('j F Y') }} à aujourd'hui : d'où viennent vos prospects et combien deviennent clients.</p>
            </div>
            <form method="GET" class="shrink-0">
                <label for="periode" class="sr-only">Période</label>
                <select id="periode" name="periode" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 bg-white py-2.5 pr-9 pl-3 text-sm font-medium text-ink shadow-sm sm:w-auto">
                    @foreach (StatsController::PERIODS as $key => $label)
                        <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-primary mt-2">Afficher</button></noscript>
            </form>
        </div>
    </x-slot:header>

    {{-- ═══ Chiffres clés ═══ --}}
    <x-admin.kpis :items="array_values(array_filter([
        $show['quotes'] ? [$kpis['leads'], 'demandes de devis', 'chat', 'brand'] : null,
        $show['quotes'] ? [$kpis['prospects'], 'prospects « modèle gratuit »', 'download', 'green'] : null,
        $show['registrations'] ? [$kpis['registrations'], 'inscriptions · '.$kpis['participants'].' participant(s)', 'academic', 'accent'] : null,
        $show['quotes'] ? [$kpis['rate'] === null ? '—' : $kpis['rate'].' %', $kpis['decided'] ? 'de réussite ('.$kpis['won'].' gagnée(s) sur '.$kpis['decided'].' tranchée(s))' : 'de réussite (aucune demande tranchée)', 'chart', 'slate'] : null,
    ]))" />

    @if ($show['quotes'])
        <div class="mb-6 grid gap-3 sm:grid-cols-3">
            <div class="card p-4 sm:p-5">
                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Chiffre d'affaires gagné</p>
                <p class="mt-1 font-display text-2xl font-semibold text-ink">{{ $money($kpis['revenue']) }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $kpis['won'] }} affaire(s) gagnée(s) sur la période.
                    @if ($kpis['unpriced'])<span class="text-accent-700">{{ $kpis['unpriced'] }} sans montant : à compléter sur la fiche.</span>@endif
                </p>
            </div>
            <div class="card p-4 sm:p-5">
                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Devis en attente de réponse</p>
                <p class="mt-1 font-display text-2xl font-semibold text-ink">{{ $money($kpis['pipeline']) }}</p>
                <p class="mt-1 text-xs text-slate-500"><a href="{{ route('admin.quotes.index', ['statut' => 'devis_envoye']) }}" class="hover:text-brand-700 hover:underline">{{ $kpis['pipelineCount'] }} devis envoyé(s)</a>, toutes périodes confondues.</p>
            </div>
            <div class="card p-4 sm:p-5">
                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Délai moyen de 1re réponse</p>
                <p class="mt-1 font-display text-2xl font-semibold text-ink">{{ $kpis['response']['label'] ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $kpis['response'] ? 'Calculé sur '.$kpis['response']['count'].' demande(s) traitée(s) au back-office.' : 'Aucune demande traitée au back-office sur la période.' }}</p>
            </div>
        </div>
    @endif

    @if ($cash)
        <div class="mb-6 card flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700"><x-icon name="banknotes" class="size-6" /></span>
                <div>
                    <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Encaissé sur la période</p>
                    <p class="font-display text-2xl font-semibold text-ink">{{ $money($cash['total']) }}</p>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:flex sm:gap-8">
                @if ($cash['models'] !== null)
                    <div><dt class="text-slate-500">Modèles Excel</dt><dd class="font-semibold text-ink">{{ $money($cash['models']) }} <span class="font-normal text-slate-500">· {{ $cash['modelsCount'] }} vente(s)</span></dd></div>
                @endif
                @if ($cash['projects'] !== null)
                    <div><dt class="text-slate-500">Projets (factures)</dt><dd class="font-semibold text-ink">{{ $money($cash['projects']) }} <span class="font-normal text-slate-500">· {{ $cash['projectsCount'] }} facture(s)</span></dd></div>
                @endif
                @if ($show['registrations'])
                <div><dt class="text-slate-500">Formations</dt><dd class="font-semibold text-ink">{{ $money($cash['trainings']) }} <span class="font-normal text-slate-500">· {{ $cash['trainingsCount'] }} paiement(s)</span></dd></div>
                @endif
            </dl>
        </div>
    @endif

    {{-- ═══ Évolution ═══ --}}
    <section class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Évolution</h2>
                <p class="text-sm text-slate-500">{{ in_array($period, ['30j', '3m'], true) ? 'Par semaine' : 'Par mois' }} · survolez une barre pour le détail</p>
            </div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                @foreach ($legend as $l)
                    <li class="flex items-center gap-2"><span class="size-3 rounded-[3px]" style="background: {{ $l['color'] }}"></span>{{ $l['label'] }}</li>
                @endforeach
            </ul>
        </div>

        <div class="relative mt-6" data-chart>
            <div class="relative h-56 pl-8">
                @for ($g = 0; $g <= 3; $g++)
                    <div class="absolute right-0 left-8 border-t {{ $g === 0 ? 'border-slate-300' : 'border-dashed border-slate-100' }}" style="bottom: {{ $g * 33.333 }}%">
                        <span class="absolute -top-2 -left-8 w-6 text-right text-[11px] text-slate-500">{{ $g * $step }}</span>
                    </div>
                @endfor
                <div class="absolute inset-0 left-8 flex items-end justify-around gap-1 sm:gap-3">
                    @foreach ($series as $i => $b)
                        @php $total = $totals[$i]; @endphp
                        <div class="group relative flex h-full w-full max-w-12 cursor-default flex-col items-center justify-end" tabindex="0"
                             data-tip="<strong>{{ $b['range'] }}</strong>@foreach ($legend as $l)<br>{{ $l['label'] }} : {{ $b[$l['key']] }}@endforeach">
                            @if ($total)
                                <span class="mb-1 text-xs font-semibold text-slate-700">{{ $total }}</span>
                            @endif
                            <div class="flex w-full flex-col-reverse gap-[2px] overflow-hidden rounded-t-[4px]" style="height: {{ $total ? round(100 * $total / $scaleMax, 2) : 0 }}%">
                                @foreach ($legend as $l)
                                    @if ($b[$l['key']])
                                        <div class="w-full transition group-hover:opacity-85" style="flex: {{ $b[$l['key']] }}; background: {{ $l['color'] }}"></div>
                                    @endif
                                @endforeach
                            </div>
                            <div class="absolute inset-x-[-4px] inset-y-0 rounded-lg group-hover:bg-slate-500/5 group-focus:bg-slate-500/5"></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 flex justify-around gap-1 pl-8 sm:gap-3">
                @foreach ($series as $b)
                    <span class="w-full max-w-12 text-center text-[11px] text-slate-500 {{ count($series) > 8 && $loop->index % 2 ? 'max-sm:invisible' : '' }}">{{ $b['label'] }}</span>
                @endforeach
            </div>
            <div data-chart-tip hidden class="pointer-events-none absolute z-10 rounded-xl bg-brand-950 px-3 py-2 text-xs leading-relaxed text-white shadow-xl"></div>
        </div>

        <details class="mt-4 text-sm">
            <summary class="cursor-pointer text-slate-500 hover:text-brand-700">Voir les chiffres en tableau</summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="text-xs text-slate-500"><tr><th class="py-1 pr-4 font-medium">Période</th>@foreach ($legend as $l)<th class="py-1 pr-4 font-medium">{{ $l['label'] }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($series as $b)<tr><td class="py-1.5 pr-4">{{ $b['range'] }}</td>@foreach ($legend as $l)<td class="py-1.5 pr-4">{{ $b[$l['key']] }}</td>@endforeach</tr>@endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    {{-- ═══ Origine des prospects ═══ --}}
    <x-admin.section class="mt-6" title="D'où viennent les prospects" icon="external" intro="Demandes, modèles gratuits et inscriptions de la période, selon le site ou l'application d'où le visiteur est arrivé.">
        @if ($origins)
            <ul class="grid gap-x-10 gap-y-3 lg:grid-cols-2">
                @foreach ($origins as $o)
                    <li @if ($o['hint']) title="{{ $o['hint'] }}" @endif>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span @class(['truncate font-medium', 'text-ink' => ! $o['unknown'], 'text-slate-500' => $o['unknown']])>{{ $o['label'] }}@if ($o['hint']) <span class="text-slate-400" aria-hidden="true">ⓘ</span>@endif</span>
                            <span class="shrink-0 text-slate-500"><strong class="text-ink">{{ $o['count'] }}</strong> · {{ $o['pct'] }} %@if ($o['clients']) · <span class="text-green-700">{{ $o['clients'] }} client(s)</span>@endif</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div @class(['h-2 rounded-full', 'bg-[#1a3cc9]' => ! $o['unknown'], 'bg-slate-300' => $o['unknown']]) style="width: {{ max(1, $o['pct']) }}%"></div></div>
                        @if ($o['hint'])<p class="mt-1 text-xs text-slate-500 lg:hidden">{{ $o['hint'] }}</p>@endif
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-slate-500">Astuce : dans vos publications Facebook, Instagram ou WhatsApp, ajoutez <code class="rounded bg-slate-100 px-1">?utm_source=whatsapp&amp;utm_campaign=nom-de-la-campagne</code> à la fin du lien vers le site pour reconnaître chaque campagne.</p>
        @else
            <p class="text-sm text-slate-500">Aucun prospect sur la période.</p>
        @endif
    </x-admin.section>

    @if ($show['quotes'])
        <div class="mt-6 grid gap-6 xl:grid-cols-2 [&>*]:min-w-0">
            {{-- ═══ Entonnoir ═══ --}}
            <x-admin.section title="Du prospect au client" icon="chart" intro="Demandes de la période (devis et modèles gratuits), selon l'étape atteinte.">
                <ol class="space-y-3">
                    @foreach ($funnel as $i => $s)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-medium text-ink">{{ $s['label'] }}</span>
                                <span class="text-slate-500"><strong class="text-ink">{{ $s['count'] }}</strong>@if ($i) · {{ $s['pct'] }} %@endif</span>
                            </div>
                            <div class="mt-1.5 h-3 rounded-full bg-slate-100">
                                <div class="h-3 rounded-full bg-[#1a3cc9]" style="width: {{ $funnel[0]['count'] ? max(1, $s['pct']) : 0 }}%; opacity: {{ 1 - $i * 0.18 }}"></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($funnel[0]['count'] && $funnel[1]['pct'] < 80)
                    <p class="rounded-xl bg-accent-50 px-4 py-3 text-sm text-accent-800">Seulement {{ $funnel[1]['pct'] }} % des demandes ont été contactées : pensez à les rappeler vite, c'est l'étape qui fait gagner le plus.</p>
                @endif
            </x-admin.section>

            {{-- ═══ Origine ═══ --}}
            <x-admin.section title="Pages qui apportent des demandes" icon="layout" intro="Page du site d'où le formulaire a été envoyé.">
                @if ($sources)
                    <ul class="space-y-3">
                        @foreach ($sources as $s)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate font-medium text-ink">{{ $s['label'] }}</span>
                                    <span class="shrink-0 text-slate-500"><strong class="text-ink">{{ $s['count'] }}</strong> · {{ $s['pct'] }} %</span>
                                </div>
                                <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-[#1a3cc9]" style="width: {{ max(1, $s['pct']) }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500">Aucune demande sur la période.</p>
                @endif
            </x-admin.section>
        </div>

        {{-- ═══ Par pôle ═══ --}}
        <x-admin.section class="mt-6" title="Par pôle" icon="cube" intro="Ce que chaque activité apporte. Indiquez le montant sur la fiche d'une demande gagnée pour voir le chiffre d'affaires.">
            @if ($poles)
                <div class="-mx-1 overflow-x-auto">
                    <table class="w-full min-w-[34rem] text-left text-sm">
                        <thead class="text-xs text-slate-500">
                            <tr><th class="px-1 py-2 font-medium">Pôle</th><th class="px-1 py-2 text-right font-medium">Demandes</th><th class="px-1 py-2 text-right font-medium">Gagnées</th><th class="px-1 py-2 text-right font-medium">Réussite</th><th class="px-1 py-2 text-right font-medium">Chiffre d'affaires</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($poles as $p)
                                <tr>
                                    <td class="px-1 py-2.5"><a href="{{ $p['url'] }}" class="flex items-center gap-2 font-medium text-ink hover:text-brand-700"><x-icon :name="$p['icon']" class="size-4 text-slate-400" /> {{ $p['label'] }}</a></td>
                                    <td class="px-1 py-2.5 text-right">{{ $p['count'] }}@if ($p['models'])<span class="block text-xs text-slate-500">dont {{ $p['models'] }} modèle(s)</span>@endif</td>
                                    <td class="px-1 py-2.5 text-right">{{ $p['won'] }}</td>
                                    <td class="px-1 py-2.5 text-right">{{ $p['rate'] === null ? '—' : $p['rate'].' %' }}</td>
                                    <td class="px-1 py-2.5 text-right font-semibold text-ink">{{ $p['revenue'] ? $money($p['revenue']) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-500">Aucune demande sur la période.</p>
            @endif
        </x-admin.section>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-2 [&>*]:min-w-0">
        @if ($show['quotes'] && $downloads)
            <x-admin.section title="Modèles gratuits" icon="download" intro="Prospects par modèle, fichiers réellement téléchargés et prospects devenus clients.">
                <ul class="divide-y divide-slate-100">
                    @foreach ($downloads as $d)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <a href="{{ $d['url'] }}" class="min-w-0 font-medium text-ink hover:text-brand-700">{{ $d['label'] }}</a>
                            <span class="shrink-0 text-right text-slate-500"><strong class="text-ink">{{ $d['count'] }}</strong> prospect(s)<span class="block text-xs">{{ $d['downloaded'] }} téléchargé(s) · {{ $d['clients'] }} client(s)</span></span>
                        </li>
                    @endforeach
                </ul>
            </x-admin.section>
        @endif

        @if ($show['registrations'])
            <x-admin.section title="Formations" icon="academic" intro="Inscriptions de la période par formation.">
                @if ($trainings)
                    <ul class="divide-y divide-slate-100">
                        @foreach ($trainings as $t)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="min-w-0 font-medium text-ink">{{ $t['label'] }}</span>
                                <span class="shrink-0 text-right text-slate-500"><strong class="text-ink">{{ $t['count'] }}</strong> inscription(s)<span class="block text-xs">{{ $t['participants'] }} participant(s) · {{ $t['confirmed'] }} confirmée(s) · {{ $t['paid'] }} payée(s)</span></span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500">Aucune inscription sur la période.</p>
                @endif
            </x-admin.section>
        @endif
    </div>
</x-layouts.admin>
