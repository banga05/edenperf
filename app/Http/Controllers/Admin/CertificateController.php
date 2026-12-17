<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\TrainingSession;
use App\Support\Certificates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Attestations de formation : aperçu, envoi individuel ou à toute une session. */
class CertificateController extends Controller
{
    public function pdf(Request $request, Registration $registration): Response
    {
        abort_unless(Certificates::eligible($registration->load('training', 'session')), 404, 'Attestation disponible après la session, pour une inscription confirmée ou payée.');
        $pdf = Certificates::pdf($registration);

        return $request->boolean('telecharger') ? $pdf->download(Certificates::fileName($registration)) : $pdf->stream(Certificates::fileName($registration));
    }

    public function send(Registration $registration): RedirectResponse
    {
        $registration->load('training', 'session');
        abort_unless(Certificates::eligible($registration), 422);

        return Certificates::send($registration)
            ? back()->with('success', 'Attestation envoyée à '.$registration->email.'.')
            : back()->with('error', $registration->email ? "L'e-mail n'a pas pu partir : envoyez le lien par WhatsApp." : 'Pas d\'e-mail : envoyez le lien par WhatsApp.');
    }

    /** Toute la session : participants confirmés / payés avec e-mail, pas encore servis. */
    public function session(TrainingSession $session): RedirectResponse
    {
        abort_unless($session->isPast(), 422, 'La session n\'est pas encore terminée.');
        $registrations = $session->registrations()->with('training', 'session')->whereIn('status', ['confirme', 'paye'])->get();

        $sent = 0;
        $noEmail = [];
        foreach ($registrations as $registration) {
            if ($registration->certificate_sent_at) {
                continue;
            }
            if (! $registration->email) {
                Certificates::issue($registration);
                $noEmail[] = $registration->name;

                continue;
            }
            $sent += (int) Certificates::send($registration);
        }

        $message = $sent ? $sent.' attestation(s) envoyée(s) par e-mail.' : 'Aucune nouvelle attestation à envoyer par e-mail.';
        if ($noEmail) {
            $message .= ' Sans e-mail (à envoyer par WhatsApp depuis leur fiche) : '.implode(', ', $noEmail).'.';
        }

        return back()->with($sent || ! $noEmail ? 'success' : 'error', $message);
    }
}
