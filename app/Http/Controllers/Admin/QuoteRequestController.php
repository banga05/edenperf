<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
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
        // Prospects des modèles gratuits : « tous » ou l'identifiant d'un modèle
        $download = $request->query('modele');
        $download = $download === 'tous' || ctype_digit((string) $download) ? (string) $download : null;

        // Filtres communs (pôle, recherche) : servent aussi aux compteurs des pastilles de statut
        $scoped = fn () => QuoteRequest::query()
            ->when($pole, fn ($q) => $q->where('pole', $pole))
            ->when($download === 'tous', fn ($q) => $q->whereNotNull('download_id'))
            ->when($download && $download !== 'tous', fn ($q) => $q->where('download_id', $download))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('company', 'like', $like));
            });

        $quotes = $scoped()->with('download')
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
            'filters' => compact('status', 'pole', 'search', 'reminders', 'download'),
            'downloadName' => $download && $download !== 'tous' ? Download::whereKey($download)->value('title') : null,
            'downloadLeads' => QuoteRequest::query()->whereNotNull('download_id')
                ->selectRaw('count(*) as total, sum(case when status = ? then 1 else 0 end) as fresh', ['nouveau'])->first(),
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
            'quote' => $quote->load('activities.user', 'review', 'estimates'),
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

    /** Montant du devis (F CFA) : vide = pas encore chiffré. */
    public function amount(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $request->merge(['amount' => preg_replace('/\D/', '', (string) $request->input('amount')) ?: null]);
        $data = $request->validate(['amount' => ['nullable', 'integer', 'min:0', 'max:999999999999']], [], ['amount' => 'montant']);

        $amount = $data['amount'] === null ? null : (int) $data['amount'];
        if ($amount !== $quote->amount) {
            $quote->update(['amount' => $amount]);
            $quote->log('note', 'Montant du devis : '.QuoteRequest::money($amount).'.');
        }

        return back()->with('success', 'Montant enregistré.');
    }

    public function destroy(QuoteRequest $quote): RedirectResponse
    {
        $quote->delete();

        return redirect()->route('admin.quotes.index')->with('success', 'Demande supprimée.');
    }
}
