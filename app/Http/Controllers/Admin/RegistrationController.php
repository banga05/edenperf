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

        $registrations = Registration::query()->with('training', 'session')
            ->when($status && isset(Registration::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($trainingId, fn ($q) => $q->where('training_id', $trainingId))
            ->when($sessionId, fn ($q) => $q->where('training_session_id', $sessionId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)->orWhere('company', 'like', $like));
            })
            ->latest()->paginate(25)->withQueryString();

        return view('admin.registrations.index', [
            'registrations' => $registrations,
            'counts' => Registration::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'trainings' => Training::query()->orderBy('title')->get(['id', 'title']),
            'session' => $sessionId ? TrainingSession::with('training')->find($sessionId) : null,
            'filters' => ['status' => $status, 'training' => $trainingId, 'session' => $sessionId, 'search' => $search],
        ]);
    }

    public function show(Registration $registration): View
    {
        $registration->load('training.sessions', 'session');

        return view('admin.registrations.show', ['registration' => $registration]);
    }

    public function update(Request $request, Registration $registration): RedirectResponse
    {
        $sessionIds = $registration->training->sessions()->pluck('id')->all();

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Registration::STATUSES))],
            'training_session_id' => ['nullable', Rule::in($sessionIds)],
            'participants' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ], [], ['status' => 'statut', 'training_session_id' => 'session', 'participants' => 'participants']);
        $data['training_session_id'] = $data['training_session_id'] ?: null;

        $registration->update($data);

        return back()->with('success', 'Inscription mise à jour.');
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        $registration->delete();

        return redirect()->route('admin.registrations.index')->with('success', 'Inscription supprimée.');
    }
}
