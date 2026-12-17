<?php

namespace App\Http\Controllers;

use App\Mail\NewRegistration;
use App\Mail\RegistrationConfirmation;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Support\Notifier;
use App\Support\Orders;
use App\Support\Origin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class TrainingController extends Controller
{
    public function index(): View
    {
        $trainings = Training::published()->with('upcomingSessions')->get();

        $sessions = TrainingSession::query()
            ->with('training')
            ->whereHas('training', fn ($q) => $q->where('is_published', true))
            ->where('starts_on', '>=', today())
            ->orderBy('starts_on')
            ->take(8)->get();

        return view('pages.trainings.index', compact('trainings', 'sessions'));
    }

    public function show(Training $training): View
    {
        abort_unless($training->is_published, 404);
        $training->load('upcomingSessions');

        $reviews = Testimonial::visible()->where('training_id', $training->id)->get();

        return view('pages.trainings.show', [
            'training' => $training,
            'reviews' => $reviews->take(6),
            'reviewStats' => $reviews->whereNotNull('rating')->isNotEmpty()
                ? ['avg' => round($reviews->whereNotNull('rating')->avg('rating'), 1), 'count' => $reviews->whereNotNull('rating')->count()]
                : null,
            'others' => Training::published()->with('upcomingSessions')->whereKeyNot($training->getKey())->take(3)->get(),
        ]);
    }

    public function register(Request $request, Training $training): RedirectResponse
    {
        abort_unless($training->is_published, 404);

        // Anti-spam : champ piège + délai minimum
        if (filled($request->input('website')) || ($request->integer('_ts') > 0 && time() - $request->integer('_ts') < 3)) {
            return redirect()->route('thanks');
        }

        $openSessions = $training->upcomingSessions()->get()->filter->acceptsRegistrations()->pluck('id')->all();

        $data = $request->validate([
            'training_session_id' => ['nullable', Rule::in($openSessions)],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:150'],
            'participants' => ['required', 'integer', 'min:1', 'max:50'],
            'level' => ['nullable', Rule::in(array_keys(Training::LEVELS))],
            'message' => ['nullable', 'string', 'max:3000'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Le numéro de téléphone ne semble pas valide.',
            'training_session_id.in' => "Cette session n'est plus ouverte aux inscriptions.",
            'consent.accepted' => "Merci d'accepter d'être recontacté pour traiter votre inscription.",
        ], [
            'name' => 'nom', 'phone' => 'téléphone / WhatsApp', 'email' => 'e-mail', 'company' => 'entreprise',
            'participants' => 'nombre de participants', 'training_session_id' => 'session',
        ]);

        // Places : on verrouille la session le temps de vérifier et d'enregistrer
        $registration = DB::transaction(function () use ($data, $training, $request) {
            $status = 'nouveau';
            if (! empty($data['training_session_id'])) {
                $session = TrainingSession::query()->lockForUpdate()->findOrFail($data['training_session_id']);
                if ($session->remainingSeats() < $data['participants']) {
                    $status = 'attente';
                }
            }

            return Registration::create([
                'training_id' => $training->id,
                'training_session_id' => $data['training_session_id'] ?? null,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'company' => $data['company'] ?? null,
                'participants' => $data['participants'],
                'level' => $data['level'] ?? null,
                'message' => $data['message'] ?? null,
                'status' => $status,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
                ...Origin::attributes($request),
            ]);
        });
        $registration->load('training', 'session');

        // Notifications du back-office
        $who = $registration->name.($registration->participants > 1 ? ' ('.$registration->participants.' pers.)' : '');
        $url = route('admin.registrations.show', $registration);
        if ($registration->status === 'attente') {
            Notifier::send('registration.waitlist', $who.' en liste d\'attente', $training->title.' · session complète', $url);
        } else {
            Notifier::send('registration.new', 'Nouvelle inscription : '.$who, $training->title.($registration->session ? ' · '.$registration->session->datesLabel() : ' · sans date'), $url);
            if ($registration->session && $registration->session->remainingSeats() <= 0) {
                Notifier::send('session.full', 'Session complète : '.$training->title, ucfirst($registration->session->datesLabel()).' · '.$registration->session->seats.' places prises', route('admin.trainings.edit', $training).'#sessions');
            }
        }

        // Tarif connu et place disponible : lien de paiement (totalité ou acompte) tout de suite
        $order = $registration->status === 'attente' ? null : Orders::forRegistration($registration);

        try {
            Mail::to(Setting::get('notification_email'))->send(new NewRegistration($registration));
            if ($registration->email) {
                Mail::to($registration->email)->send(new RegistrationConfirmation($registration));
            }
        } catch (Throwable $e) {
            Log::error('E-mail inscription impossible', ['id' => $registration->id, 'error' => $e->getMessage()]);
        }

        if ($order) {
            return redirect()->to($order->publicUrl());
        }

        return redirect()->route('thanks')->with([
            'quote_name' => Str::before($registration->name, ' '),
            'thanks_kind' => $registration->status === 'attente' ? 'attente' : 'inscription',
            'thanks_training' => $training->title,
        ]);
    }
}
