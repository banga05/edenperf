<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Download;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Support\Origin;
use App\Support\Poles;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Statistiques commerciales : d'où viennent les demandes, combien deviennent des clients,
 * ce que rapporte chaque pôle, quels modèles et formations attirent.
 */
class StatsController extends Controller
{
    public const PERIODS = [
        '30j' => '30 derniers jours',
        '3m' => '3 derniers mois',
        '6m' => '6 derniers mois',
        '12m' => '12 derniers mois',
        'annee' => 'Cette année',
    ];

    public function __invoke(Request $request): View
    {
        $canQuotes = Gate::allows('devis-voir');
        $canRegs = Gate::allows('inscriptions-voir');
        abort_unless($canQuotes || $canRegs, 403);

        $period = array_key_exists($request->query('periode'), self::PERIODS) ? $request->query('periode') : '6m';
        $now = CarbonImmutable::now('Africa/Dakar');
        $from = match ($period) {
            '30j' => $now->subDays(29)->startOfDay(),
            '3m' => $now->subMonthsNoOverflow(2)->startOfMonth(),
            '12m' => $now->subMonthsNoOverflow(11)->startOfMonth(),
            'annee' => $now->startOfYear(),
            default => $now->subMonthsNoOverflow(5)->startOfMonth(),
        };
        $range = [$from->utc(), $now->utc()];

        $quotes = $canQuotes ? QuoteRequest::query()->with('download')->whereBetween('created_at', $range)->get() : collect();
        $regs = $canRegs ? Registration::query()->with('training')->whereBetween('created_at', $range)->get() : collect();
        $leads = $quotes->whereNull('download_id');
        $prospects = $quotes->whereNotNull('download_id');

        // Argent réellement encaissé (commandes payées) : modèles et/ou formations selon les droits
        $canOrders = Gate::allows('commandes-voir');
        $paidOrders = Order::query()->where('status', 'paye')->whereBetween('paid_at', $range)
            ->when(! $canOrders, fn ($q) => $q->whereNotNull('registration_id'))->get(['amount', 'registration_id']);
        $invoicePayments = $canQuotes
            ? InvoicePayment::query()->whereBetween('paid_on', [$range[0]->copy()->timezone('Africa/Dakar')->toDateString(), $range[1]->copy()->timezone('Africa/Dakar')->toDateString()])->get(['amount', 'invoice_id'])
            : collect();
        $cash = ($canOrders || $canRegs || $canQuotes) ? [
            'total' => ($canOrders || $canRegs ? (int) $paidOrders->sum('amount') : 0) + (int) $invoicePayments->sum('amount'),
            'projects' => $canQuotes ? (int) $invoicePayments->sum('amount') : null,
            'projectsCount' => $invoicePayments->unique('invoice_id')->count(),
            'models' => $canOrders ? (int) $paidOrders->whereNull('registration_id')->sum('amount') : null,
            'modelsCount' => $paidOrders->whereNull('registration_id')->count(),
            'trainings' => (int) $paidOrders->whereNotNull('registration_id')->sum('amount'),
            'trainingsCount' => $paidOrders->whereNotNull('registration_id')->count(),
        ] : null;

        $won = $quotes->where('status', 'gagne');
        $decided = $quotes->whereIn('status', QuoteRequest::FINAL_STATUSES)->count();

        return view('admin.stats.index', [
            'period' => $period,
            'from' => $from,
            'now' => $now,
            'show' => ['quotes' => $canQuotes, 'registrations' => $canRegs, 'orders' => $canOrders],
            'cash' => $cash,
            'kpis' => [
                'leads' => $leads->count(),
                'prospects' => $prospects->count(),
                'registrations' => $regs->count(),
                'participants' => (int) $regs->whereNotIn('status', ['annule'])->sum('participants'),
                'rate' => $decided ? (int) round(100 * $won->count() / $decided) : null,
                'decided' => $decided,
                'won' => $won->count(),
                'revenue' => (int) $won->sum('amount'),
                'unpriced' => $won->whereNull('amount')->count(),
                'pipeline' => $canQuotes ? (int) QuoteRequest::where('status', 'devis_envoye')->sum('amount') : 0,
                'pipelineCount' => $canQuotes ? QuoteRequest::where('status', 'devis_envoye')->count() : 0,
                'response' => $this->averageResponse($quotes),
            ],
            'series' => $this->series($period, $from, $now, $leads, $prospects, $regs),
            'funnel' => $this->funnel($quotes),
            'poles' => $this->byPole($quotes),
            'downloads' => $this->byDownload($prospects),
            'trainings' => $this->byTraining($regs),
            'sources' => $this->bySource($quotes),
            'origins' => $this->byOrigin($quotes, $regs),
        ]);
    }

    /** Barres du graphique : par semaine (30 jours, 3 mois) ou par mois. */
    private function series(string $period, CarbonImmutable $from, CarbonImmutable $now, Collection $leads, Collection $prospects, Collection $regs): array
    {
        $weekly = in_array($period, ['30j', '3m'], true);
        $key = fn ($date) => $weekly
            ? $date->timezone('Africa/Dakar')->startOfWeek()->format('Y-m-d')
            : $date->timezone('Africa/Dakar')->format('Y-m');

        $buckets = [];
        $cursor = $weekly ? $from->startOfWeek() : $from->startOfMonth();
        while ($cursor <= $now) {
            $buckets[$weekly ? $cursor->format('Y-m-d') : $cursor->format('Y-m')] = [
                'label' => $weekly ? $cursor->translatedFormat('j M') : $cursor->translatedFormat('M y'),
                'range' => $weekly ? 'Semaine du '.$cursor->translatedFormat('j F') : ucfirst($cursor->translatedFormat('F Y')),
                'quotes' => 0, 'registrations' => 0, 'prospects' => 0,
            ];
            $cursor = $weekly ? $cursor->addWeek() : $cursor->addMonthNoOverflow();
        }
        foreach (['quotes' => $leads, 'prospects' => $prospects, 'registrations' => $regs] as $field => $items) {
            foreach ($items as $item) {
                $k = $key($item->created_at);
                if (isset($buckets[$k])) {
                    $buckets[$k][$field]++;
                }
            }
        }

        return array_values($buckets);
    }

    /** Délai moyen entre la demande et la 1re action de l'équipe (note, statut, message, relance). */
    private function averageResponse(Collection $quotes): ?array
    {
        if ($quotes->isEmpty()) {
            return null;
        }
        $first = Activity::query()
            ->where('subject_type', (new QuoteRequest)->getMorphClass())
            ->whereIn('subject_id', $quotes->modelKeys())
            ->whereNotNull('user_id')
            ->selectRaw('subject_id, min(created_at) as first_at')
            ->groupBy('subject_id')
            ->pluck('first_at', 'subject_id');

        $hours = $quotes->filter(fn ($q) => isset($first[$q->id]))
            ->map(fn ($q) => max(0, $q->created_at->diffInMinutes(CarbonImmutable::parse($first[$q->id], 'UTC'))) / 60);
        if ($hours->isEmpty()) {
            return null;
        }
        $avg = $hours->avg();

        return [
            'label' => $avg < 1 ? round($avg * 60).' min' : ($avg < 48 ? round($avg, 1).' h' : round($avg / 24, 1).' j'),
            'count' => $hours->count(),
        ];
    }

    /** Étapes franchies (statut actuel ; une demande perdue après l'envoi du devis compte à l'étape « devis envoyé »). */
    private function funnel(Collection $quotes): array
    {
        $sentLost = $quotes->isEmpty() ? collect() : Activity::query()
            ->where('subject_type', (new QuoteRequest)->getMorphClass())
            ->whereIn('subject_id', $quotes->where('status', 'perdu')->modelKeys())
            ->where('body', 'like', '%→ Devis envoyé%')
            ->distinct()->pluck('subject_id');

        $total = $quotes->count();
        $steps = [
            ['Demandes reçues', $total],
            ['Contactées', $quotes->where('status', '!=', 'nouveau')->count()],
            ['Devis envoyé', $quotes->whereIn('status', ['devis_envoye', 'gagne'])->count() + $sentLost->count()],
            ['Gagnées', $quotes->where('status', 'gagne')->count()],
        ];

        return array_map(fn ($s) => ['label' => $s[0], 'count' => $s[1], 'pct' => $total ? (int) round(100 * $s[1] / $total) : 0], $steps);
    }

    private function byPole(Collection $quotes): array
    {
        return $quotes->groupBy('pole')->map(function (Collection $items, string $key) {
            $won = $items->where('status', 'gagne');
            $decided = $items->whereIn('status', QuoteRequest::FINAL_STATUSES)->count();

            return [
                'label' => $items->first()->poleLabel(),
                'icon' => Poles::find($key)['icon'] ?? 'chat',
                'count' => $items->count(),
                'models' => $items->whereNotNull('download_id')->count(),
                'won' => $won->count(),
                'rate' => $decided ? (int) round(100 * $won->count() / $decided) : null,
                'revenue' => (int) $won->sum('amount'),
                'url' => route('admin.quotes.index', ['pole' => $key]),
            ];
        })->sortByDesc(fn ($p) => [$p['revenue'], $p['count']])->values()->all();
    }

    private function byDownload(Collection $prospects): array
    {
        $titles = Download::query()->orderBy('position')->pluck('title', 'id');

        return $titles->map(function (string $title, int $id) use ($prospects) {
            $items = $prospects->where('download_id', $id);

            return [
                'label' => $title,
                'count' => $items->count(),
                'downloaded' => $items->whereNotNull('downloaded_at')->count(),
                'clients' => $items->where('status', 'gagne')->count(),
                'url' => route('admin.quotes.index', ['modele' => $id]),
            ];
        })->sortByDesc('count')->values()->all();
    }

    private function byTraining(Collection $regs): array
    {
        return $regs->groupBy('training_id')->map(fn (Collection $items) => [
            'label' => $items->first()->training?->title ?? 'Formation supprimée',
            'count' => $items->count(),
            'participants' => (int) $items->where('status', '!=', 'annule')->sum('participants'),
            'confirmed' => $items->whereIn('status', ['confirme', 'paye'])->count(),
            'paid' => $items->where('status', 'paye')->count(),
        ])->sortByDesc('count')->values()->all();
    }

    /** D'où viennent les prospects (demandes + inscriptions), et combien sont devenus clients. */
    private function byOrigin(Collection $quotes, Collection $regs): array
    {
        $all = $quotes->concat($regs);
        $total = max(1, $all->count());

        return $all->groupBy(fn ($r) => $r->origin ?? '')->map(fn (Collection $items, string $key) => [
            'label' => $key === '' ? 'Non connue (avant le suivi)' : Origin::label($key),
            'hint' => Origin::HINTS[$key] ?? null,
            'count' => $items->count(),
            'pct' => (int) round(100 * $items->count() / $total),
            'clients' => $items->filter(fn ($r) => in_array($r->status, ['gagne', 'paye'], true))->count(),
            'unknown' => $key === '',
        ])->sortBy(fn ($o) => [$o['unknown'], -$o['count']])->values()->all();
    }

    /** Page du site depuis laquelle le formulaire a été envoyé. */
    private function bySource(Collection $quotes): array
    {
        $labels = collect(Poles::all())->mapWithKeys(fn ($p) => ['/'.$p['slug'] => $p['name']])->all()
            + ['/' => 'Accueil', '/contact' => 'Page Contact', '/modeles-gratuits' => 'Modèles gratuits'];
        $total = max(1, $quotes->count());

        return $quotes->map(function ($q) use ($labels) {
            $url = (string) $q->source_url;
            $host = parse_url($url, PHP_URL_HOST);
            if ($url === '' || ($host && $host !== parse_url(config('app.url'), PHP_URL_HOST) && ! str_ends_with((string) $host, 'edenperf.com'))) {
                return 'Non précisée';
            }
            $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
            if (isset($labels[$path])) {
                return $labels[$path];
            }
            foreach (['/modeles-gratuits/' => 'Fiche d\'un modèle', '/formations' => 'Formations', '/publications' => 'Article du blog', '/realisations' => 'Réalisations'] as $prefix => $label) {
                if (str_starts_with($path, $prefix)) {
                    return $label;
                }
            }

            return $path;
        })->countBy()->sortDesc()->take(8)
            ->map(fn ($count, $label) => ['label' => $label, 'count' => $count, 'pct' => (int) round(100 * $count / $total)])
            ->values()->all();
    }
}
