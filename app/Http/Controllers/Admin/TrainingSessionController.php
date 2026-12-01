<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingSessionController extends Controller
{
    public function store(Request $request, Training $training): RedirectResponse
    {
        $training->sessions()->create($this->validated($request));

        return redirect()->to(route('admin.trainings.edit', $training).'#sessions')->with('success', 'Session ajoutée.');
    }

    public function update(Request $request, TrainingSession $session): RedirectResponse
    {
        $session->update($this->validated($request));

        return redirect()->to(route('admin.trainings.edit', $session->training).'#sessions')->with('success', 'Session enregistrée.');
    }

    public function destroy(TrainingSession $session): RedirectResponse
    {
        $training = $session->training;
        // Les inscriptions sont conservées, sans date (le lien est retiré automatiquement)
        $session->delete();

        return redirect()->to(route('admin.trainings.edit', $training).'#sessions')->with('success', 'Session supprimée. Ses inscriptions sont conservées, sans date.');
    }

    /** Liste des participants au format CSV (s'ouvre dans Excel). */
    public function export(TrainingSession $session): StreamedResponse
    {
        $session->load('training');
        $filename = 'participants-'.Str::slug($session->training->title).'-'.$session->starts_on->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($session) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($out, ['Nom', 'Téléphone', 'E-mail', 'Entreprise', 'Participants', 'Niveau', 'Statut', 'Inscrit le', 'Notes'], ';');
            $session->registrations()->orderBy('created_at')->each(function (Registration $r) use ($out) {
                fputcsv($out, [
                    $r->name, $r->phone, $r->email, $r->company, $r->participants,
                    Training::LEVELS[$r->level] ?? '', $r->statusLabel(),
                    $r->created_at->timezone('Africa/Dakar')->format('d/m/Y H:i'), $r->notes,
                ], ';');
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validated(Request $request): array
    {
        $request->merge(['price' => preg_replace('/\D/', '', (string) $request->input('price')) ?: null]);

        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'format' => ['required', Rule::in(array_keys(TrainingSession::FORMATS))],
            'location' => ['nullable', 'string', 'max:160'],
            'seats' => ['required', 'integer', 'min:1', 'max:500'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:300'],
        ], [], [
            'starts_on' => 'date de début', 'ends_on' => 'date de fin', 'seats' => 'nombre de places', 'price' => 'prix',
        ]);
        $data['is_open'] = $request->boolean('is_open');

        return $data;
    }
}
