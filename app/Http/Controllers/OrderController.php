<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Notifier;
use App\Support\Orders;
use App\Support\Origin;
use App\Support\PayTech;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Achat d'un modèle Excel payant : formulaire → commande → paiement (PayTech si activé,
 * sinon Wave / Orange Money à la main) → lien de téléchargement une fois le paiement confirmé.
 */
class OrderController extends Controller
{
    public function store(Request $request, Download $download): RedirectResponse
    {
        abort_unless($download->isVisible() && $download->isPaid(), 404);

        if (filled($request->input('website')) || ($request->integer('_ts') > 0 && time() - $request->integer('_ts') < 3)) {
            return redirect()->route('downloads.show', $download);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/'],
            'email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:150'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Le numéro de téléphone ne semble pas valide.',
            'consent.accepted' => "Merci d'accepter que nous utilisions ces informations pour traiter votre commande.",
        ], [
            'name' => 'nom', 'phone' => 'téléphone / WhatsApp', 'email' => 'e-mail', 'company' => 'entreprise',
        ]);

        $order = Order::create([
            'download_id' => $download->id,
            'item_name' => $download->title,
            'amount' => (int) $download->price,
            ...$data,
            'status' => 'en_attente',
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            ...Origin::attributes($request),
        ]);
        $order->setRelation('download', $download);

        Notifier::send('order.new', 'Nouvelle commande de '.$order->name, $order->item_name.' · '.$order->amountLabel(), route('admin.orders.index', ['q' => $order->reference]));

        if ($checkout = PayTech::checkoutUrl($order)) {
            return redirect()->away($checkout);
        }

        // Pas de paiement en ligne (ou PayTech indisponible) : paiement Wave / Orange Money à la main
        Orders::mail($order->email, $order, 'recue');
        Orders::mail(Setting::get('notification_email'), $order, 'equipe');

        return redirect()->to($order->publicUrl());
    }

    /** Page de suivi (lien signé) : paiement à faire, en cours de confirmation, ou fichier à télécharger. */
    public function show(Request $request, Order $order): View
    {
        // Le prestataire de paiement peut ajouter ses propres paramètres à l'adresse de retour :
        // la signature ne porte que sur les nôtres.
        $extra = array_diff(array_keys($request->query()), ['annule', 'signature']);
        abort_unless($request->hasValidSignatureWhileIgnoring($extra), 403);
        $order->load('download', 'registration.training', 'registration.session');

        return view('pages.orders.show', [
            'order' => $order,
            'cancelled' => $request->boolean('annule') && ! $order->isPaid(),
            'online' => PayTech::enabled() && $order->provider === 'paytech',
        ]);
    }

    /** Relancer le paiement en ligne d'une commande en attente. */
    public function pay(Order $order): RedirectResponse
    {
        abort_unless($order->status === 'en_attente', 404);
        $order->load('download', 'registration.training', 'registration.session');

        return ($url = PayTech::checkoutUrl($order))
            ? redirect()->away($url)
            : redirect()->to($order->publicUrl())->with('error', 'Le paiement en ligne est momentanément indisponible. Vous pouvez payer par Wave ou Orange Money.');
    }

    /** Lien signé (7 jours) : envoie le fichier d'une commande payée. */
    public function file(Order $order): StreamedResponse
    {
        $download = $order->download;
        abort_unless($order->isPaid() && $download?->hasFile(), 404);

        $download->increment('downloads_count');
        if (! $order->downloaded_at) {
            $order->forceFill(['downloaded_at' => now()])->saveQuietly();
        }

        return Storage::disk(Download::DISK)->download($download->file_path, $download->file_name ?: basename($download->file_path));
    }

    /** Notification de paiement envoyée par PayTech (serveur à serveur). */
    public function paytechIpn(Request $request): Response
    {
        $data = $request->all();
        if (! PayTech::verifyIpn($data)) {
            Log::warning('PayTech : notification refusée (signature invalide)', ['ref' => $data['ref_command'] ?? null, 'ip' => $request->ip()]);

            return response('Signature invalide', 403);
        }

        $order = Order::where('reference', (string) ($data['ref_command'] ?? ''))->first();
        if (! $order) {
            return response('Commande inconnue', 404);
        }

        $event = (string) ($data['type_event'] ?? '');
        if ($event === 'sale_complete') {
            $paid = (int) round((float) ($data['item_price'] ?? $data['final_item_price'] ?? 0));
            // En mode test, PayTech prélève un montant symbolique : le contrôle du montant ne vaut qu'en production
            if (! PayTech::testMode() && $paid < $order->amount) {
                Log::warning('PayTech : montant inférieur à la commande', ['order' => $order->reference, 'paid' => $paid, 'expected' => $order->amount]);

                return response('Montant incorrect', 422);
            }
            Orders::markPaid($order, self::method((string) ($data['payment_method'] ?? '')), [
                'provider' => 'paytech',
                'event' => $event,
                'payment_method' => $data['payment_method'] ?? null,
                'item_price' => $data['item_price'] ?? null,
                'final_item_price' => $data['final_item_price'] ?? null,
                'client_phone' => $data['client_phone'] ?? null,
                'test' => PayTech::testMode(),
            ]);
        } elseif ($event === 'sale_canceled') {
            $order->forceFill(['provider_data' => ['provider' => 'paytech', 'event' => $event]])->save();
        }

        return response('OK');
    }

    private static function method(string $raw): string
    {
        $raw = Str::lower($raw);

        return match (true) {
            str_contains($raw, 'wave') => 'wave',
            str_contains($raw, 'orange') => 'orange_money',
            str_contains($raw, 'free') => 'free_money',
            str_contains($raw, 'carte') || str_contains($raw, 'card') || str_contains($raw, 'visa') => 'carte',
            default => 'autre',
        };
    }
}
