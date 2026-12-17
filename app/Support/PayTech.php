<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Paiement en ligne via PayTech (paytech.sn) : une seule page de paiement pour Wave, Orange Money,
 * Free Money et carte. Actif seulement si les clés sont renseignées dans le .env du serveur.
 *
 * ⚠ À valider en mode « test » avec la documentation officielle avant de passer en « prod » :
 * la vérification de la notification de paiement (IPN) accepte les deux méthodes connues
 * (empreintes SHA-256 des clés, ou HMAC), et le montant est toujours recontrôlé.
 */
class PayTech
{
    public static function enabled(): bool
    {
        return filled(config('services.paytech.key')) && filled(config('services.paytech.secret'));
    }

    public static function testMode(): bool
    {
        return config('services.paytech.env') !== 'prod';
    }

    /** Demande de paiement : renvoie l'adresse de la page PayTech, ou null en cas d'échec. */
    public static function checkoutUrl(Order $order): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(20)
                ->withHeaders([
                    'API_KEY' => config('services.paytech.key'),
                    'API_SECRET' => config('services.paytech.secret'),
                ])
                ->post(rtrim(config('services.paytech.url'), '/').'/api/payment/request-payment', [
                    'item_name' => $order->item_name,
                    'item_price' => $order->amount,
                    'currency' => 'XOF',
                    'ref_command' => $order->reference,
                    'command_name' => ($order->isTraining() ? 'Formation « ' : 'Modèle Excel « ').$order->item_name.' » — Eden Performances',
                    'env' => self::testMode() ? 'test' : 'prod',
                    'ipn_url' => route('payments.paytech.ipn'),
                    'success_url' => $order->publicUrl(),
                    'cancel_url' => $order->publicUrl(['annule' => 1]),
                    'custom_field' => json_encode(['order' => $order->reference]),
                ]);

            $data = $response->json() ?? [];
            $token = $data['token'] ?? null;
            if (! $response->successful() || ! $token) {
                Log::warning('PayTech : demande de paiement refusée', ['order' => $order->reference, 'status' => $response->status(), 'body' => $data]);

                return null;
            }

            $order->forceFill(['provider' => 'paytech', 'provider_token' => $token])->save();

            return $data['redirect_url'] ?? $data['redirectUrl'] ?? rtrim(config('services.paytech.url'), '/').'/payment/checkout/'.$token;
        } catch (Throwable $e) {
            Log::error('PayTech injoignable', ['order' => $order->reference, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** La notification vient-elle bien de PayTech ? (comparaisons en temps constant) */
    public static function verifyIpn(array $data): bool
    {
        if (! self::enabled()) {
            return false;
        }
        $key = (string) config('services.paytech.key');
        $secret = (string) config('services.paytech.secret');

        // Méthode 1 : empreintes SHA-256 de la clé et du secret
        if (isset($data['api_key_sha256'], $data['api_secret_sha256'])
            && hash_equals(hash('sha256', $key), (string) $data['api_key_sha256'])
            && hash_equals(hash('sha256', $secret), (string) $data['api_secret_sha256'])) {
            return true;
        }

        // Méthode 2 : HMAC-SHA256 de « montant|référence|clé » signé avec le secret
        if (isset($data['hmac_compute'], $data['ref_command'])) {
            $amount = $data['final_item_price'] ?? $data['item_price'] ?? '';
            $expected = hash_hmac('sha256', $amount.'|'.$data['ref_command'].'|'.$key, $secret);

            return hash_equals($expected, (string) $data['hmac_compute']);
        }

        return false;
    }
}
