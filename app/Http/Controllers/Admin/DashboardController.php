<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Support\Poles;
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
                'quotes' => $count(QuoteRequest::class, $from->copy()->utc(), $to->copy()->utc()),
                'registrations' => $count(Registration::class, $from->copy()->utc(), $to->copy()->utc()),
                'current' => $i === 7,
            ];
        }

        // ── À traiter : nouvelles demandes et inscriptions, les plus récentes d'abord ──
        $todo = QuoteRequest::query()->where('status', 'nouveau')->latest()->take(8)->get()
            ->map(fn ($q) => [
                'type' => 'Devis', 'name' => $q->name, 'detail' => $q->poleLabel(), 'at' => $q->created_at,
                'url' => route('admin.quotes.show', $q), 'whatsapp' => $q->whatsappUrl(), 'icon' => 'chat',
            ])
            ->concat(Registration::query()->with('training')->where('status', 'nouveau')->latest()->take(8)->get()
                ->map(fn ($r) => [
                    'type' => 'Inscription', 'name' => $r->name, 'detail' => $r->training?->title, 'at' => $r->created_at,
                    'url' => route('admin.registrations.show', $r), 'whatsapp' => $r->whatsappUrl(), 'icon' => 'academic',
                ]))
            ->sortByDesc('at')->take(8)->values();

        // ── Relances : en retard ou prévues aujourd'hui (heure de Dakar) ──
        $endOfToday = $now->copy()->endOfDay()->utc();
        $reminders = collect([
            [QuoteRequest::class, 'Devis', 'admin.quotes.show', []],
            [Registration::class, 'Inscription', 'admin.registrations.show', ['training']],
        ])->flatMap(fn ($c) => $c[0]::query()->with($c[3])->whereNotNull('remind_at')->where('remind_at', '<=', $endOfToday)->get()
            ->map(fn ($r) => [
                'type' => $c[1], 'name' => $r->name, 'note' => $r->remind_note ?: $r->followUpSubject(),
                'when' => $r->reminderLabel(), 'state' => $r->reminderState(), 'at' => $r->remind_at,
                'url' => route($c[2], $r).'#relance', 'whatsapp' => $r->whatsappUrl(),
            ]))
            ->sortBy('at')->values();
        $upcomingReminders = QuoteRequest::where('remind_at', '>', $endOfToday)->count()
            + Registration::where('remind_at', '>', $endOfToday)->count();

        return view('admin.dashboard', [
            'reminders' => $reminders,
            'upcomingReminders' => $upcomingReminders,
            'now' => $now,
            'kpis' => [
                ['label' => 'Demandes de devis', 'sub' => 'ce mois-ci', 'value' => $quotesMonth, 'delta' => $this->delta($quotesMonth, $quotesPrev), 'icon' => 'chat', 'href' => route('admin.quotes.index')],
                ['label' => 'Inscriptions', 'sub' => 'ce mois-ci', 'value' => $regsMonth, 'delta' => $this->delta($regsMonth, $regsPrev), 'icon' => 'academic', 'href' => route('admin.registrations.index')],
                ['label' => 'Taux de réussite', 'sub' => $decided ? "sur {$decided} devis tranché(s)" : 'aucun devis tranché', 'value' => $decided ? round(100 * ($byStatus['gagne'] ?? 0) / $decided).' %' : '—', 'delta' => null, 'icon' => 'chart', 'href' => route('admin.quotes.index', ['statut' => 'gagne'])],
                ['label' => 'Places réservées', 'sub' => $upcoming->count().' session(s) à venir', 'value' => $seatsTotal ? $seatsTaken.' / '.$seatsTotal : '—', 'delta' => null, 'icon' => 'users', 'href' => route('admin.trainings.index')],
            ],
            'weeks' => $weeks,
            'todo' => $todo,
            'todoCounts' => [
                'quotes' => (int) ($byStatus['nouveau'] ?? 0),
                'registrations' => Registration::where('status', 'nouveau')->count(),
                'waiting' => Registration::where('status', 'attente')->count(),
            ],
            'pipeline' => collect(QuoteRequest::STATUSES)->map(fn ($label, $key) => ['label' => $label, 'count' => (int) ($byStatus[$key] ?? 0)])->all(),
            'pipelineTotal' => (int) $byStatus->sum(),
            'sessions' => $upcoming->take(4),
            'content' => [
                ['label' => 'Pôles en ligne', 'value' => count(Poles::published()), 'of' => count(Poles::all()), 'href' => route('admin.poles.index'), 'icon' => 'cube'],
                ['label' => 'Articles publiés', 'value' => Post::published()->count(), 'extra' => $this->postsExtra(), 'href' => route('admin.posts.index'), 'icon' => 'book'],
                ['label' => 'Formations en ligne', 'value' => Training::where('is_published', true)->count(), 'href' => route('admin.trainings.index'), 'icon' => 'academic'],
                ['label' => 'Réalisations', 'value' => Project::where('is_published', true)->count(), 'href' => route('admin.projects.index'), 'icon' => 'briefcase'],
                ['label' => 'Témoignages', 'value' => Testimonial::where('is_published', true)->count(), 'href' => route('admin.testimonials.index'), 'icon' => 'star'],
                ['label' => 'Questions FAQ', 'value' => Faq::where('is_published', true)->count(), 'href' => route('admin.faqs.index'), 'icon' => 'chat'],
            ],
            'lastPost' => Post::published()->latest('published_at')->first(),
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
