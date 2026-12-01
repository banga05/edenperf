<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('statut');
        $pole = $request->query('pole');
        $search = trim((string) $request->query('q'));
        $reminders = $request->boolean('relances');

        // Filtres communs (pôle, recherche) : servent aussi aux compteurs des pastilles de statut
        $scoped = fn () => QuoteRequest::query()
            ->when($pole, fn ($q) => $q->where('pole', $pole))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('company', 'like', $like));
            });

        $quotes = $scoped()
            ->when($reminders, fn ($q) => $q->withReminder())
            ->when($status && isset(QuoteRequest::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $monthStart = now('Africa/Dakar')->startOfMonth()->utc();
        $byStatus = QuoteRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $decided = (int) (($byStatus['gagne'] ?? 0) + ($byStatus['perdu'] ?? 0));

        return view('admin.quotes.index', [
            'quotes' => $quotes,
            'counts' => $scoped()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'filters' => compact('status', 'pole', 'search', 'reminders'),
            'reminderCount' => QuoteRequest::whereNotNull('remind_at')->count(),
            'kpis' => [
                'new' => (int) ($byStatus['nouveau'] ?? 0),
                'month' => QuoteRequest::where('created_at', '>=', $monthStart)->count(),
                'open' => (int) (($byStatus['contacte'] ?? 0) + ($byStatus['devis_envoye'] ?? 0)),
                'rate' => $decided ? (int) round(100 * ($byStatus['gagne'] ?? 0) / $decided) : null,
            ],
            'byPole' => QuoteRequest::query()->selectRaw('pole, count(*) as total, sum(case when status = ? then 1 else 0 end) as fresh', ['nouveau'])
                ->groupBy('pole')->get()->keyBy('pole'),
        ]);
    }

    /** Changement de statut rapide depuis la liste. */
    public function status(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(QuoteRequest::STATUSES))]], [], ['status' => 'statut']);

        $old = $quote->status;
        if ($old !== $data['status']) {
            $quote->update($data);
            $quote->log('status', 'Statut : '.(QuoteRequest::STATUSES[$old] ?? $old).' → '.$quote->statusLabel().'.');
            if (in_array($quote->status, QuoteRequest::FINAL_STATUSES, true)) {
                $quote->clearReminder('Relance retirée (demande clôturée).');
            }
        }

        return back()->with('success', $quote->name.' : '.mb_strtolower($quote->statusLabel()).'.');
    }

    public function show(QuoteRequest $quote): View
    {
        return view('admin.quotes.show', [
            'quote' => $quote->load('activities.user'),
            // Navigation entre fiches (la liste est triée de la plus récente à la plus ancienne)
            'newer' => QuoteRequest::where('id', '>', $quote->id)->min('id'),
            'older' => QuoteRequest::where('id', '<', $quote->id)->max('id'),
            'sameContact' => QuoteRequest::where('id', '!=', $quote->id)->where('phone', $quote->phone)->latest()->take(5)->get(),
        ]);
    }

    public function update(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(QuoteRequest::STATUSES))],
        ], [], ['status' => 'statut']);

        $old = $quote->status;
        if ($old === $data['status']) {
            return back();
        }

        $quote->update($data);
        $quote->log('status', 'Statut : '.(QuoteRequest::STATUSES[$old] ?? $old).' → '.$quote->statusLabel().'.');
        if (in_array($quote->status, QuoteRequest::FINAL_STATUSES, true)) {
            $quote->clearReminder('Relance retirée (demande clôturée).');
        }

        return back()->with('success', 'Statut mis à jour : '.$quote->statusLabel().'.');
    }

    public function destroy(QuoteRequest $quote): RedirectResponse
    {
        $quote->delete();

        return redirect()->route('admin.quotes.index')->with('success', 'Demande supprimée.');
    }
}
