<?php

use App\Mail\DueReminders;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Orders;
use App\Support\Reviews;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

// Envoie un e-mail récapitulatif des relances arrivées à échéance (une seule fois par relance).
// En production : la tâche planifiée « php artisan schedule:run » doit tourner chaque minute.
Artisan::command('eden:relances', function () {
    $due = collect();
    foreach ([[QuoteRequest::class, 'Devis', 'admin.quotes.show'], [Registration::class, 'Inscription', 'admin.registrations.show']] as [$model, $type, $route]) {
        $model::query()->reminderDue()->whereNull('reminder_sent_at')->get()->each(function ($r) use ($due, $type, $route) {
            $due->push(['record' => $r, 'type' => $type, 'name' => $r->name, 'subject' => $r->followUpSubject(),
                'note' => $r->remind_note, 'when' => $r->reminderLabel(), 'url' => route($route, $r), 'whatsapp' => $r->whatsappUrl()]);
        });
    }

    if ($due->isEmpty()) {
        $this->info('Aucune relance à envoyer.');

        return 0;
    }

    Mail::to(Setting::get('notification_email'))->send(new DueReminders($due->map(fn ($i) => collect($i)->except('record')->all())));
    foreach ($due as $i) {
        Notifier::send(
            $i['type'] === 'Devis' ? 'quote.reminder' : 'registration.reminder',
            'Relance à faire : '.$i['name'],
            ($i['note'] ?: $i['subject']).' · prévue '.$i['when'],
            $i['url'].'#relance'
        );
    }
    $due->each(fn ($i) => $i['record']->forceFill(['reminder_sent_at' => now()])->save());
    $this->info($due->count().' relance(s) envoyée(s) par e-mail.');

    return 0;
})->purpose('Envoyer par e-mail les relances arrivées à échéance');

Schedule::command('eden:relances')->everyFifteenMinutes()->withoutOverlapping();

// Paiements en attente (modèles et inscriptions) : annulation après X jours, rappel après X heures.
// Délais réglés dans Paramètres → Paiements (vide = désactivé).
Artisan::command('eden:impayes', function () {
    $days = (int) Setting::get('unpaid_cancel_days');
    $hours = (int) Setting::get('unpaid_reminder_hours');
    $cancelled = $reminded = 0;

    if ($days > 0) {
        Order::query()->with('registration')->where('status', 'en_attente')->where('created_at', '<=', now()->subDays($days))
            ->get()->each(function (Order $order) use ($days, &$cancelled) {
                $cancelled += (int) Orders::cancel($order, 'Annulée automatiquement : pas de paiement après '.$days.' jour'.($days > 1 ? 's' : '').'.');
            });
    }

    if ($hours > 0) {
        Order::query()->where('status', 'en_attente')->whereNull('reminded_at')->where('created_at', '<=', now()->subHours($hours))
            ->get()->each(function (Order $order) use (&$reminded) {
                Orders::remind($order);
                $reminded++;
            });
    }

    $this->info("{$reminded} rappel(s) envoyé(s), {$cancelled} commande(s) annulée(s).");

    return 0;
})->purpose('Rappeler puis annuler les paiements non reçus');

Schedule::command('eden:impayes')->hourly()->withoutOverlapping();

// Avis clients : le lendemain de la fin d'une session, demande d'avis aux participants confirmés ou payés
// (une seule fois, sessions terminées depuis moins de 30 jours, participants ayant un e-mail).
Artisan::command('eden:avis', function () {
    $sent = 0;
    Registration::query()->with('training', 'session')
        ->whereIn('status', ['confirme', 'paye'])->whereNotNull('email')->whereNull('review_requested_at')
        ->whereDoesntHave('review')
        ->whereHas('session', fn ($q) => $q->whereDate('ends_on', '<', today())->whereDate('ends_on', '>=', today()->subDays(30)))
        ->get()->each(function (Registration $registration) use (&$sent) {
            $sent += (int) Reviews::request($registration, automatic: true);
        });
    $this->info("{$sent} demande(s) d'avis envoyée(s).");

    return 0;
})->purpose('Demander un avis aux participants des sessions terminées');

Schedule::command('eden:avis')->dailyAt('10:00')->timezone('Africa/Dakar')->withoutOverlapping();

// Crée (ou met à jour) un compte du back-office. Le mot de passe est saisi de façon masquée.
Artisan::command('eden:admin {email? : Adresse e-mail du compte}', function (?string $email = null) {
    $email ??= $this->ask('E-mail');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('E-mail invalide.');

        return 1;
    }

    $name = $this->ask('Nom affiché', 'Administrateur');
    $password = (string) $this->secret('Mot de passe (10 caractères minimum, non affiché)');
    if (mb_strlen($password) < 10 || $password !== (string) $this->secret('Confirmez le mot de passe')) {
        $this->error("Mot de passe trop court ou confirmation différente. Rien n'a été modifié.");

        return 1;
    }

    $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role_id' => Role::where('slug', 'admin')->value('id'), 'is_active' => true]);
    $user->activated_at ??= now();
    $user->save();
    $this->info(($user->wasRecentlyCreated ? 'Compte créé' : 'Compte mis à jour')." : {$email}");

    return 0;
})->purpose('Créer ou mettre à jour un compte du back-office');
