<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $byStatus = QuoteRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $byPole = QuoteRequest::query()->selectRaw('pole, count(*) as total')->groupBy('pole')->pluck('total', 'pole');
        $total = (int) $byStatus->sum();
        $decided = (int) (($byStatus['gagne'] ?? 0) + ($byStatus['perdu'] ?? 0));

        return view('admin.dashboard', [
            'byStatus' => $byStatus,
            'byPole' => $byPole,
            'total' => $total,
            'thisMonth' => QuoteRequest::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'conversion' => $decided > 0 ? round(100 * ($byStatus['gagne'] ?? 0) / $decided) : null,
            'latest' => QuoteRequest::query()->latest()->take(6)->get(),
        ]);
    }
}
