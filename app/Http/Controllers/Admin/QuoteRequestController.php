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

        $quotes = QuoteRequest::query()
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
            'filters' => compact('status', 'pole', 'search'),
        ]);
    }

    public function show(QuoteRequest $quote): View
    {
        return view('admin.quotes.show', ['quote' => $quote]);
    }

    public function update(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(QuoteRequest::STATUSES))],
            'notes' => ['nullable', 'string', 'max:10000'],
        ], [], ['status' => 'statut', 'notes' => 'notes']);

        $quote->update($data);

        return back()->with('success', 'Demande mise à jour.');
    }

    public function destroy(QuoteRequest $quote): RedirectResponse
    {
        $quote->delete();

        return redirect()->route('admin.quotes.index')->with('success', 'Demande supprimée.');
    }
}
