<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Support\Certificates;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Attestations : vérification publique par numéro, téléchargement du PDF par lien signé. */
class CertificateController extends Controller
{
    public function verify(string $number): View
    {
        $registration = Registration::with('training', 'session')->where('certificate_number', strtoupper($number))->first();

        return view('pages.certificates.verify', [
            'r' => $registration && Certificates::eligible($registration) ? $registration : null,
            'number' => strtoupper($number),
        ]);
    }

    public function pdf(string $number): Response
    {
        $registration = Registration::with('training', 'session')->where('certificate_number', $number)->firstOrFail();
        abort_unless(Certificates::eligible($registration), 404);

        return Certificates::pdf($registration)->download(Certificates::fileName($registration));
    }
}
