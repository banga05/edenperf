<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('statut');
        $trainingId = $request->integer('formation') ?: null;
        $sessionId = $request->integer('session') ?: null;
        $search = trim((string) $request->query('q'));
        $reminders = $request->boolean('relances');

        // Filtres communs (formation, session, recherche) : servent aussi aux compteurs des pastilles de statut
        $scoped = fn () => Registration::query()
            ->when($trainingId, fn ($q) => $q->where('training_id', $trainingId))
            ->when($sessionId, fn ($q) => $q->where('training_session_id', $sessionId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)->orWhere('company', 'like', $like));
            });

        $registrations = $scoped()->with('training', 'session')
            ->when($reminders, fn ($q) => $q->withReminder())
            ->when($status && isset(Registration::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.registrations.index', [
            'registrations' => $registrations,
            'counts' => $scoped()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'trainings' => Training::query()->orderBy('title')->get(['id', 'title']),
            'session' => $sessionId ? TrainingSession::with('training')->find($sessionId) : null,
            'filters' => ['status' => $status, 'training' => $trainingId, 'session' => $sessionId, 'search' => $search, 'reminders' => $reminders],
            'reminderCount' => Registration::whereNotNull('remind_at')->count(),
            'participants' => (int) Registration::whereIn('status', ['confirme', 'paye'])->sum('participants'),
            'upcoming' => TrainingSession::query()->with('training:id,title,slug')
                ->where('starts_on', '>=', today())->orderBy('starts_on')->take(8)->get(),
        ]);
    }

    /** Changement de statut rapide depuis la liste. */
    public function status(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Registration::STATUSES))]], [], ['status' => 'statut']);

        $old = $registration->status;
        if ($old !== $data['status']) {
            $registration->update($data);
            $registration->log('status', 'Statut : '.(Registration::STATUSES[$old] ?? $old).' → '.$registration->statusLabel().'.');
            if (in_array($registration->status, Registration::FINAL_STATUSES, true)) {
                $registration->clearReminder('Relance retirée (inscription '.mb_strtolower($registration->statusLabel()).').');
            }
        }

        return back()->with('success', $registration->name.' : '.mb_strtolower($registration->statusLabel()).'.');
    }

    public function show(Registration $registration): View
    {
        $registration->load('training.sessions', 'session', 'activities.user', 'orders', 'review');

        return view('admin.registrations.show', [
            'registration' => $registration,
            // Navigation entre fiches (liste triée de la plus récente à la plus ancienne)
            'newer' => Registration::where('id', '>', $registration->id)->min('id'),
            'older' => Registration::where('id', '<', $registration->id)->max('id'),
            'sameContact' => Registration::with('training:id,title')->where('id', '!=', $registration->id)
                ->where('phone', $registration->phone)->latest()->take(5)->get(),
        ]);
    }

    public function update(Request $request, Registration $registration): RedirectResponse
    {
        $sessionIds = $registration->training->sessions()->pluck('id')->all();

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Registration::STATUSES))],
            'training_session_id' => ['nullable', Rule::in($sessionIds)],
            'participants' => ['required', 'integer', 'min:1', 'max:50'],
        ], [], ['status' => 'statut', 'training_session_id' => 'session', 'participants' => 'participants']);
        $data['training_session_id'] = $data['training_session_id'] ? (int) $data['training_session_id'] : null;
        $data['participants'] = (int) $data['participants'];

        $r = $registration;
        $changes = [];
        if ($r->status !== $data['status']) {
            $changes[] = 'Statut : '.(Registration::STATUSES[$r->status] ?? $r->status).' → '.(Registration::STATUSES[$data['status']]).'.';
        }
        if (($r->training_session_id ? (int) $r->training_session_id : null) !== $data['training_session_id']) {
            $label = fn ($id) => $id ? optional($r->training->sessions->firstWhere('id', $id))->starts_on?->format('d/m/Y') : 'sans date';
            $changes[] = 'Session : '.$label($r->training_session_id).' → '.$label($data['training_session_id']).'.';
        }
        if ((int) $r->participants !== $data['participants']) {
            $changes[] = "Participants : {$r->participants} → {$data['participants']}.";
        }
        if (! $changes) {
            return back();
        }

        $r->update($data);
        $r->log('status', implode("\n", $changes));
        if (in_array($r->status, Registration::FINAL_STATUSES, true)) {
            $r->clearReminder('Relance retirée (inscription '.mb_strtolower($r->statusLabel()).').');
        }

        return back()->with('success', 'Inscription mise à jour.');
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        $registration->delete();

        return redirect()->route('admin.registrations.index')->with('success', 'Inscription supprimée.');
    }
}
