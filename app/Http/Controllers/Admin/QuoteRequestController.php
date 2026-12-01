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

        $quotes = QuoteRequest::query()
            ->when($reminders, fn ($q) => $q->withReminder())
            ->when($status && isset(QuoteRequest::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($pole, fn ($q) => $q->where('pole', $pole))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('company', 'like', $like));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.quotes.index', [
            'quotes' => $quotes,
            'counts' => QuoteRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'filters' => compact('status', 'pole', 'search', 'reminders'),
            'reminderCount' => QuoteRequest::whereNotNull('remind_at')->count(),
        ]);
    }

    public function show(QuoteRequest $quote): View
    {
        return view('admin.quotes.show', ['quote' => $quote->load('activities.user')]);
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
