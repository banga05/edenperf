<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Order;
use App\Support\Audit;
use App\Support\Orders;
use App\Support\PayTech;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Back-office → Clients → Commandes : ventes des modèles Excel payants. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('statut'), Order::STATUSES) ? $request->query('statut') : null;
        $search = trim((string) $request->query('q'));
        $downloadId = $request->integer('modele') ?: null;

        $orders = Order::query()->with('download')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($downloadId, fn ($q) => $q->where('download_id', $downloadId))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('reference', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                ->orWhere('item_name', 'like', "%{$search}%")))
            ->latest()->paginate(30)->withQueryString();

        $paid = Order::where('status', 'paye');

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => ['status' => $status, 'search' => $search, 'download' => $downloadId],
            'downloadName' => $downloadId ? Download::whereKey($downloadId)->value('title') : null,
            'counts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'kpis' => [
                'pending' => Order::where('status', 'en_attente')->count(),
                'month' => (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'total' => (clone $paid)->sum('amount'),
                'sales' => (clone $paid)->count(),
            ],
            'online' => PayTech::enabled(),
            'testMode' => PayTech::testMode(),
        ]);
    }

    /** Paiement reçu à la main (Wave, Orange Money…) : la commande passe « payée » et le fichier part. */
    public function paid(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::METHODS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($order->status === 'en_attente', 422);

        $note = trim('Paiement confirmé par '.$request->user()->name.'. '.($data['note'] ?? ''));
        Orders::markPaid($order, $data['payment_method'], [], $note);

        return back()->with('success', 'Paiement confirmé : '.$order->name.' a reçu le lien de téléchargement par e-mail.');
    }

    public function resend(Order $order): RedirectResponse
    {
        abort_unless($order->isPaid(), 422);

        return Orders::sendFile($order->load('download'))
            ? back()->with('success', 'Lien de téléchargement renvoyé à '.$order->email.'.')
            : back()->with('error', "L'e-mail n'a pas pu partir. Envoyez le lien de la commande par WhatsApp.");
    }

    public function cancel(Order $order): RedirectResponse
    {
        abort_unless($order->status === 'en_attente', 422);
        $order->update(['status' => 'annule']);
        Audit::log('updated', $order, ['status' => ['En attente de paiement', 'Annulée']], $order->reference.' · '.$order->name);

        return back()->with('success', 'Commande '.$order->reference.' annulée.');
    }
}
