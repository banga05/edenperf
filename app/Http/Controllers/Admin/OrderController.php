<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Order;
use App\Models\Registration;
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
        $this->authorizeOrder($request, $order);
        abort_unless($order->status === 'en_attente', 422);

        $note = trim('Paiement confirmé par '.$request->user()->name.'. '.($data['note'] ?? ''));
        Orders::markPaid($order, $data['payment_method'], [], $note);

        if ($order->isTraining()) {
            return back()->with('success', 'Paiement enregistré : l\'inscription de '.$order->name.' est mise à jour'.($order->email ? ' et le reçu envoyé par e-mail.' : '.'));
        }

        return back()->with('success', 'Paiement confirmé : '.$order->name.' a reçu le lien de téléchargement par e-mail.');
    }

    public function resend(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->isPaid(), 422);

        return Orders::sendFile($order->load('download', 'registration.training', 'registration.session'))
            ? back()->with('success', ($order->isTraining() ? 'Reçu renvoyé à ' : 'Lien de téléchargement renvoyé à ').$order->email.'.')
            : back()->with('error', "L'e-mail n'a pas pu partir. Envoyez le lien de la commande par WhatsApp.");
    }

    /** Fiche d'inscription : crée (ou met à jour) le lien de paiement, montant libre ou tarif calculé. */
    public function forRegistration(Request $request, Registration $registration): RedirectResponse
    {
        $request->merge(['amount' => preg_replace('/\D/', '', (string) $request->input('amount')) ?: null]);
        $data = $request->validate(['amount' => ['nullable', 'integer', 'min:100', 'max:100000000']], [], ['amount' => 'montant']);
        abort_if($registration->status === 'annule', 422);

        $order = Orders::forRegistration($registration, isset($data['amount']) ? (int) $data['amount'] : null);
        if (! $order) {
            return back()->withErrors(['amount' => 'Cette formation est « sur devis » : indiquez le montant à régler.']);
        }
        $registration->log('note', 'Lien de paiement préparé : '.$order->amountLabel().($order->is_deposit ? ' (acompte)' : '').'.');

        return back()->with('success', 'Lien de paiement prêt ('.$order->amountLabel().') : envoyez-le par WhatsApp ou e-mail.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->status === 'en_attente', 422);
        $order->update(['status' => 'annule']);
        Audit::log('updated', $order, ['status' => ['En attente de paiement', 'Annulée']], $order->reference.' · '.$order->name);

        return back()->with('success', ($order->isTraining() ? 'Lien de paiement ' : 'Commande ').$order->reference.' annulé'.($order->isTraining() ? '' : 'e').'.');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        $user = $request->user();
        abort_unless($user->can('commandes-gerer') || ($order->isTraining() && $user->can('inscriptions-traiter')), 403);
    }
}
