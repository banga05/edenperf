<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\Post;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Support\Poles;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = now('Africa/Dakar');
        $monthStart = $now->copy()->startOfMonth()->utc();
        $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->utc();

        // ── Indicateurs du mois (comparés au mois précédent, à la même date) ──
        $sameDayPrev = $prevStart->copy()->addSeconds($now->copy()->utc()->diffInSeconds($monthStart));
        $count = fn ($model, $from, $to) => $model::query()->whereBetween('created_at', [$from, $to])->count();

        $quotesMonth = $count(QuoteRequest::class, $monthStart, now());
        $quotesPrev = $count(QuoteRequest::class, $prevStart, $sameDayPrev);
        $regsMonth = $count(Registration::class, $monthStart, now());
        $regsPrev = $count(Registration::class, $prevStart, $sameDayPrev);

        $byStatus = QuoteRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $decided = (int) (($byStatus['gagne'] ?? 0) + ($byStatus['perdu'] ?? 0));

        $upcoming = TrainingSession::query()->with('training')
            ->where('starts_on', '>=', today())->orderBy('starts_on')->get();
        $seatsTotal = (int) $upcoming->sum('seats');
        $seatsTaken = (int) $upcoming->sum(fn ($s) => min($s->seats, $s->takenSeats()));

        // ── Activité des 8 dernières semaines (lundi → dimanche, heure de Dakar) ──
        $weeks = [];
        $start = $now->copy()->startOfWeek()->subWeeks(7);
        for ($i = 0; $i < 8; $i++) {
            $from = $start->copy()->addWeeks($i);
            $to = $from->copy()->endOfWeek();
            $weeks[] = [
                'label' => $from->translatedFormat('j M'),
                'range' => 'Semaine du '.$from->translatedFormat('j F'),
                'quotes' => Gate::allows('devis-voir') ? $count(QuoteRequest::class, $from->copy()->utc(), $to->copy()->utc()) : 0,
                'registrations' => Gate::allows('inscriptions-voir') ? $count(Registration::class, $from->copy()->utc(), $to->copy()->utc()) : 0,
                'current' => $i === 7,
            ];
        }

        // Droits de la personne connectée : chaque bloc n'apparaît que pour les parties autorisées
        $can = fn (string $permission) => Gate::allows($permission);
        $canQuotes = $can('devis-voir');
        $canRegs = $can('inscriptions-voir');

        // ── À traiter : nouvelles demandes et inscriptions, les plus récentes d'abord ──
        $todo = QuoteRequest::query()->when(! $canQuotes, fn ($q) => $q->whereRaw('1 = 0'))->where('status', 'nouveau')->latest()->take(8)->get()
            ->map(fn ($q) => [
                'type' => 'Devis', 'name' => $q->name, 'detail' => $q->poleLabel(), 'at' => $q->created_at,
                'url' => route('admin.quotes.show', $q), 'whatsapp' => $q->whatsappUrl(), 'icon' => 'chat',
            ])
            ->concat(Registration::query()->with('training')->when(! $canRegs, fn ($q) => $q->whereRaw('1 = 0'))->where('status', 'nouveau')->latest()->take(8)->get()
                ->map(fn ($r) => [
                    'type' => 'Inscription', 'name' => $r->name, 'detail' => $r->training?->title, 'at' => $r->created_at,
                    'url' => route('admin.registrations.show', $r), 'whatsapp' => $r->whatsappUrl(), 'icon' => 'academic',
                ]))
            ->sortByDesc('at')->take(8)->values();

        // ── Relances : en retard ou prévues aujourd'hui (heure de Dakar) ──
        $endOfToday = $now->copy()->endOfDay()->utc();
        $reminders = collect(array_filter([
            $canQuotes ? [QuoteRequest::class, 'Devis', 'admin.quotes.show', []] : null,
            $canRegs ? [Registration::class, 'Inscription', 'admin.registrations.show', ['training']] : null,
        ]))->flatMap(fn ($c) => $c[0]::query()->with($c[3])->whereNotNull('remind_at')->where('remind_at', '<=', $endOfToday)->get()
            ->map(fn ($r) => [
                'type' => $c[1], 'name' => $r->name, 'note' => $r->remind_note ?: $r->followUpSubject(),
                'when' => $r->reminderLabel(), 'state' => $r->reminderState(), 'at' => $r->remind_at,
                'url' => route($c[2], $r).'#relance', 'whatsapp' => $r->whatsappUrl(),
            ]))
            ->sortBy('at')->values();
        // ── Paiements en attente (modèles et formations) et avis clients à valider ──
        $canOrders = $can('commandes-voir');
        $ordersScope = fn () => Order::query()
            ->when(! $canOrders, fn ($q) => $canRegs ? $q->whereNotNull('registration_id') : $q->whereRaw('1 = 0'));
        $unpaidQuery = $ordersScope()->where('status', 'en_attente');
        $unpaidCount = (clone $unpaidQuery)->count();
        $unpaid = $unpaidQuery->with('registration')->oldest()->take(5)->get()->map(fn (Order $o) => [
            'name' => $o->name, 'amount' => $o->amountLabel(), 'detail' => $o->kindLabel().' · '.$o->item_name,
            'at' => $o->created_at, 'reminded' => (bool) $o->reminded_at, 'expires' => $o->expiresAt(),
            'url' => $o->registration_id && $canRegs ? route('admin.registrations.show', $o->registration_id).'#paiement' : route('admin.orders.index', ['statut' => 'en_attente', 'q' => $o->reference]),
            'whatsapp' => $o->whatsappUrl(),
        ]);
        $reviewsToCheck = $can('temoignages-gerer')
            ? Testimonial::query()->where('source', 'client')->where('is_published', false)->latest()->get()
            : collect();

        // Encaissé ce mois, comparé au mois dernier à la même date
        // (commandes payées + paiements reçus sur les factures des projets)
        $paidSum = fn ($from, $to) => (int) $ordersScope()->where('status', 'paye')->whereBetween('paid_at', [$from, $to])->sum('amount')
            + ($canQuotes ? (int) InvoicePayment::query()->whereBetween('paid_on', [$from->copy()->timezone('Africa/Dakar')->toDateString(), $to->copy()->timezone('Africa/Dakar')->toDateString()])->sum('amount') : 0);
        $cashMonth = $paidSum($monthStart, now());
        $cashPrev = $paidSum($prevStart, $sameDayPrev);
        $showCash = $canOrders || $canRegs || $canQuotes;

        $upcomingReminders = ($canQuotes ? QuoteRequest::where('remind_at', '>', $endOfToday)->count() : 0)
            + ($canRegs ? Registration::where('remind_at', '>', $endOfToday)->count() : 0);

        return view('admin.dashboard', [
            'reminders' => $reminders,
            'unpaid' => $unpaid,
            'unpaidCount' => $unpaidCount,
            'reviewsToCheck' => $reviewsToCheck,
            'canOrders' => $canOrders,
            'upcomingReminders' => $upcomingReminders,
            'now' => $now,
            'show' => [
                'quotes' => $canQuotes,
                'registrations' => $canRegs,
                'trainings' => $can('formations-voir') || $canRegs,
                'chart' => $canQuotes || $canRegs,
            ],
            'kpis' => array_values(array_filter([
                $showCash ? ['label' => 'Encaissé', 'sub' => 'ce mois-ci'.($unpaidCount ? ' · '.$unpaidCount.' en attente' : ''), 'value' => QuoteRequest::money($cashMonth), 'delta' => $this->delta($cashMonth, $cashPrev), 'icon' => 'banknotes', 'href' => $canOrders ? route('admin.orders.index', ['statut' => 'paye']) : ($canQuotes ? route('admin.invoices.index') : route('admin.stats'))] : null,
                $canQuotes ? ['label' => 'Demandes de devis', 'sub' => 'ce mois-ci', 'value' => $quotesMonth, 'delta' => $this->delta($quotesMonth, $quotesPrev), 'icon' => 'chat', 'href' => route('admin.quotes.index')] : null,
                $canRegs ? ['label' => 'Inscriptions', 'sub' => 'ce mois-ci', 'value' => $regsMonth, 'delta' => $this->delta($regsMonth, $regsPrev), 'icon' => 'academic', 'href' => route('admin.registrations.index')] : null,
                $canQuotes ? ['label' => 'Taux de réussite', 'sub' => $decided ? "sur {$decided} devis tranché(s)" : 'aucun devis tranché', 'value' => $decided ? round(100 * ($byStatus['gagne'] ?? 0) / $decided).' %' : '—', 'delta' => null, 'icon' => 'chart', 'href' => route('admin.quotes.index', ['statut' => 'gagne'])] : null,
                ($can('formations-voir') || $canRegs) ? ['label' => 'Places réservées', 'sub' => $upcoming->count().' session(s) à venir', 'value' => $seatsTotal ? $seatsTaken.' / '.$seatsTotal : '—', 'delta' => null, 'icon' => 'users', 'href' => route($can('formations-voir') ? 'admin.trainings.index' : 'admin.registrations.index')] : null,
            ])),
            'weeks' => $weeks,
            'todo' => $todo,
            'todoCounts' => [
                'quotes' => $canQuotes ? (int) ($byStatus['nouveau'] ?? 0) : 0,
                'registrations' => $canRegs ? Registration::where('status', 'nouveau')->count() : 0,
                'waiting' => $canRegs ? Registration::where('status', 'attente')->count() : 0,
            ],
            'pipeline' => collect(QuoteRequest::STATUSES)->map(fn ($label, $key) => ['label' => $label, 'count' => (int) ($byStatus[$key] ?? 0)])->all(),
            'pipelineTotal' => (int) $byStatus->sum(),
            'sessions' => $upcoming->take(4),
            'content' => array_values(array_filter([
                $can('poles-gerer') ? ['label' => 'Pôles en ligne', 'value' => count(Poles::published()), 'of' => count(Poles::all()), 'href' => route('admin.poles.index'), 'icon' => 'cube'] : null,
                $can('publications-voir') ? ['label' => 'Articles publiés', 'value' => Post::published()->count(), 'extra' => $this->postsExtra(), 'href' => route('admin.posts.index'), 'icon' => 'book'] : null,
                $can('formations-voir') ? ['label' => 'Formations en ligne', 'value' => Training::where('is_published', true)->count(), 'href' => route('admin.trainings.index'), 'icon' => 'academic'] : null,
                $can('realisations-gerer') ? ['label' => 'Réalisations', 'value' => Project::where('is_published', true)->count(), 'href' => route('admin.projects.index'), 'icon' => 'briefcase'] : null,
                $can('temoignages-gerer') ? ['label' => 'Témoignages', 'value' => Testimonial::where('is_published', true)->count(), 'href' => route('admin.testimonials.index'), 'icon' => 'star'] : null,
                $can('faq-gerer') ? ['label' => 'Questions FAQ', 'value' => Faq::where('is_published', true)->count(), 'href' => route('admin.faqs.index'), 'icon' => 'chat'] : null,
            ])),
            'lastPost' => $can('publications-voir') ? Post::published()->latest('published_at')->first() : null,
        ]);
    }

    /** Évolution en % par rapport au mois précédent (null si pas de base de comparaison). */
    private function delta(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(100 * ($current - $previous) / $previous) : null;
    }

    private function postsExtra(): ?string
    {
        $scheduled = Post::where('published_at', '>', now())->count();
        $drafts = Post::whereNull('published_at')->count();
        $parts = array_filter([$scheduled ? $scheduled.' programmé(s)' : null, $drafts ? $drafts.' brouillon(s)' : null]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
