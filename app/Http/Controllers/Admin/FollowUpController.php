<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\QuoteRequest;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Suivi d'une demande de devis ou d'une inscription : notes, relance, messages envoyés.
 * Adresses : /admin/suivi/{demandes|inscriptions}/{id}/…
 */
class FollowUpController extends Controller
{
    private const TYPES = ['demandes' => QuoteRequest::class, 'inscriptions' => Registration::class];

    public function note(Request $request, string $type, int $id): RedirectResponse
    {
        $record = $this->record($type, $id);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'note']);

        $record->log('note', trim($data['body']));

        return back()->with('success', 'Note ajoutée.');
    }

    public function destroyNote(string $type, int $id, Activity $activity): RedirectResponse
    {
        $record = $this->record($type, $id);
        abort_unless($activity->type === 'note' && $activity->subject_id === $record->id && $activity->subject_type === $record::class, 404);

        $activity->delete();

        return back()->with('success', 'Note supprimée.');
    }

    public function remind(Request $request, string $type, int $id): RedirectResponse
    {
        $record = $this->record($type, $id);
        $data = $request->validate([
            'preset' => ['nullable', 'in:demain,3j,7j'],
            'remind_at' => ['required_without:preset', 'nullable', 'date_format:Y-m-d\TH:i'],
            'remind_note' => ['nullable', 'string', 'max:190'],
        ], ['remind_at.required_without' => 'Choisissez une date de relance.'], ['remind_at' => 'date de relance', 'remind_note' => 'motif']);

        $now = now('Africa/Dakar');
        $at = match ($data['preset'] ?? null) {
            'demain' => $now->copy()->addDay()->setTime(9, 0),
            '3j' => $now->copy()->addDays(3)->setTime(9, 0),
            '7j' => $now->copy()->addWeek()->setTime(9, 0),
            default => Carbon::createFromFormat('Y-m-d\TH:i', $data['remind_at'], 'Africa/Dakar'),
        };

        $record->setReminder($at->utc(), trim((string) ($data['remind_note'] ?? '')));

        return back()->with('success', 'Relance programmée '.$record->fresh()->reminderLabel().'.');
    }

    public function done(Request $request, string $type, int $id): RedirectResponse
    {
        $record = $this->record($type, $id);
        $cancel = $request->boolean('annuler');
        $record->clearReminder($cancel ? 'Relance annulée.' : 'Relance faite'.($record->remind_note ? " : {$record->remind_note}" : '.'));

        return back()->with('success', $cancel ? 'Relance annulée.' : 'Relance marquée comme faite.');
    }

    /** Appelé en arrière-plan quand un message tout prêt est ouvert dans WhatsApp ou l'e-mail. */
    public function message(Request $request, string $type, int $id): JsonResponse
    {
        $record = $this->record($type, $id);
        $data = $request->validate([
            'channel' => ['required', 'in:whatsapp,email,copie'],
            'label' => ['required', 'string', 'max:120'],
        ]);

        $how = ['whatsapp' => 'ouvert dans WhatsApp', 'email' => "ouvert dans l'e-mail", 'copie' => 'copié'][$data['channel']];
        $record->log('message', "Message « {$data['label']} » {$how}.");

        return response()->json(['ok' => true]);
    }

    private function record(string $type, int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        abort_unless(Gate::allows($type === 'demandes' ? 'devis-traiter' : 'inscriptions-traiter'), 403);

        return self::TYPES[$type]::findOrFail($id);
    }
}
