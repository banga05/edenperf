<?php

namespace App\Support;

use App\Mail\CertificateMail;
use App\Models\Registration;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Attestations de participation (PDF) : pour les inscriptions confirmées ou payées dont la session est terminée.
 * Numéro unique ATT-AAAA-XXXXXX imprimé sur le PDF et vérifiable sur /attestation/{numero}.
 */
class Certificates
{
    public const LINK_DAYS = 365;

    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function eligible(Registration $registration): bool
    {
        return in_array($registration->status, ['confirme', 'paye'], true) && (bool) $registration->session?->isPast();
    }

    /** Attribue le numéro une seule fois (il ne change plus ensuite). */
    public static function issue(Registration $registration): Registration
    {
        if (! $registration->certificate_number) {
            do {
                $number = 'ATT-'.now('Africa/Dakar')->format('Y').'-'.collect(range(1, 6))->map(fn () => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)])->implode('');
            } while (Registration::where('certificate_number', $number)->exists());
            $registration->forceFill(['certificate_number' => $number, 'certificate_issued_at' => now()])->save();
        }

        return $registration;
    }

    public static function pdf(Registration $registration): DomPdf
    {
        self::issue($registration);
        $logo = public_path('images/logo/eden-performances-800.png');

        return Pdf::loadView('pdf.certificate', [
            'r' => $registration->loadMissing('training', 'session'),
            'site' => Setting::values(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
            'verifyUrl' => self::verifyUrl($registration),
        ])->setPaper('a4', 'landscape');
    }

    public static function fileName(Registration $registration): string
    {
        return 'Attestation-'.$registration->certificate_number.'.pdf';
    }

    public static function verifyUrl(Registration $registration): string
    {
        return route('certificates.verify', $registration->certificate_number);
    }

    /** Lien de téléchargement du PDF pour le participant (WhatsApp). */
    public static function downloadUrl(Registration $registration): string
    {
        self::issue($registration);

        return URL::temporarySignedRoute('certificates.pdf', now()->addDays(self::LINK_DAYS), ['number' => $registration->certificate_number]);
    }

    /** Envoie l'attestation par e-mail (PDF joint). */
    public static function send(Registration $registration): bool
    {
        if (! $registration->email || ! self::eligible($registration)) {
            return false;
        }
        self::issue($registration);
        try {
            Mail::to($registration->email)->send(new CertificateMail($registration));
        } catch (Throwable $e) {
            Log::error('Attestation non envoyée', ['registration' => $registration->id, 'error' => $e->getMessage()]);

            return false;
        }
        $registration->forceFill(['certificate_sent_at' => now()])->save();
        $registration->log('note', 'Attestation '.$registration->certificate_number.' envoyée par e-mail.');

        return true;
    }

    public static function signatory(): string
    {
        return Setting::get('certificate_signatory') ?: 'La Direction';
    }
}
