<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\Testimonial;
use App\Support\Notifier;
use App\Support\Reviews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Formulaire d'avis du client (lien personnel signé). L'avis reste masqué jusqu'à validation. */
class ReviewController extends Controller
{
    public function create(string $type, int $id): View
    {
        $record = Reviews::find($type, $id);
        abort_unless($record, 404);

        return view('pages.reviews.create', [
            'record' => $record,
            'review' => $record->review,
            'subject' => Reviews::subject($record),
            'action' => URL::temporarySignedRoute('reviews.store', now()->addDay(), ['type' => $type, 'id' => $id]),
        ]);
    }

    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $record = Reviews::find($type, $id);
        abort_unless($record, 404);
        $back = Reviews::url($record);

        if ($record->review || filled($request->input('website'))) {
            return redirect()->to($back);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'quote' => ['required', 'string', 'min:15', 'max:1200'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'consent' => ['accepted'],
        ], [
            'rating.required' => 'Choisissez une note de 1 à 5 étoiles.',
            'quote.min' => 'Quelques mots de plus, s\'il vous plaît (15 caractères minimum).',
            'consent.accepted' => 'Merci d\'accepter que votre avis soit publié.',
        ], ['quote' => 'avis', 'name' => 'nom', 'role' => 'fonction / entreprise']);

        $isRegistration = $record instanceof Registration;
        $testimonial = Testimonial::create([
            'name' => $data['name'],
            'role' => $data['role'] ?? null,
            'quote' => trim(preg_replace("/\r\n?/", "\n", $data['quote'])),
            'rating' => (int) $data['rating'],
            'pole' => $isRegistration ? 'formations' : ($record->pole !== 'general' ? $record->pole : null),
            'is_published' => false,
            'position' => 100,
            'source' => 'client',
            'training_id' => $isRegistration ? $record->training_id : null,
            'registration_id' => $isRegistration ? $record->id : null,
            'quote_request_id' => $isRegistration ? null : $record->id,
            'email' => $record->email,
        ]);

        $record->log('note', 'Avis reçu : '.$testimonial->rating.'/5 — « '.Str::limit($testimonial->quote, 120).' »');
        Notifier::send('review.new', 'Nouvel avis '.str_repeat('★', $testimonial->rating).' de '.$testimonial->name,
            Str::limit($testimonial->quote, 90).' · à valider', route('admin.testimonials.edit', $testimonial));

        return redirect()->to($back)->with('review_thanks', true);
    }
}
