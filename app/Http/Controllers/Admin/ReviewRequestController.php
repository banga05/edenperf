<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Support\Reviews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Fiche inscription / demande : envoyer la demande d'avis par e-mail. */
class ReviewRequestController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): RedirectResponse
    {
        $record = Reviews::find($type, $id);
        abort_unless($record, 404);
        abort_unless($request->user()->can($record instanceof Registration ? 'inscriptions-traiter' : 'devis-traiter'), 403);

        if ($record->review) {
            return back()->with('error', 'Ce client a déjà laissé un avis.');
        }

        return Reviews::request($record)
            ? back()->with('success', 'Demande d\'avis envoyée à '.$record->email.'.')
            : back()->with('error', $record->email ? "L'e-mail n'a pas pu partir : envoyez le lien par WhatsApp." : 'Pas d\'e-mail : envoyez le lien par WhatsApp.');
    }
}
