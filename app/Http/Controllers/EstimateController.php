<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Support\Estimates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** Page client d'un devis (lien signé) : consulter, télécharger le PDF, accepter ou refuser. */
class EstimateController extends Controller
{
    public function show(Request $request, Estimate $estimate): View
    {
        abort_if($estimate->status === 'brouillon', 404);
        $estimate->load('quoteRequest');

        // Première consultation par le client (pas par l'équipe connectée)
        if (! $estimate->viewed_at && ! $request->user()) {
            $estimate->forceFill(['viewed_at' => now()])->save();
            $estimate->quoteRequest->log('note', 'Devis '.$estimate->number.' consulté par le client.');
        }

        return view('pages.estimates.show', [
            'estimate' => $estimate,
            'quote' => $estimate->quoteRequest,
            'acceptUrl' => URL::temporarySignedRoute('estimates.accept', now()->addDay(), ['estimate' => $estimate->number]),
            'refuseUrl' => URL::temporarySignedRoute('estimates.refuse', now()->addDay(), ['estimate' => $estimate->number]),
        ]);
    }

    public function pdf(Estimate $estimate): Response
    {
        abort_if($estimate->status === 'brouillon', 404);

        return $estimate->load('quoteRequest')->pdf()->download($estimate->fileName());
    }

    public function accept(Request $request, Estimate $estimate): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'agree' => ['accepted'],
        ], ['agree.accepted' => 'Cochez la case pour confirmer votre accord.'], ['name' => 'nom']);

        if ($estimate->isOpen()) {
            Estimates::accept($estimate->load('quoteRequest'), trim($data['name']));
        }

        return redirect()->to($estimate->publicUrl())->with('estimate_done', 'accepte');
    }

    public function refuse(Request $request, Estimate $estimate): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        if ($estimate->isOpen()) {
            Estimates::refuse($estimate->load('quoteRequest'), filled($data['reason'] ?? null) ? trim($data['reason']) : null);
        }

        return redirect()->to($estimate->publicUrl())->with('estimate_done', 'refuse');
    }
}
