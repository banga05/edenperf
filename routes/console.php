<?php

use App\Mail\DueReminders;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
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
        \App\Support\Notifier::send(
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

    $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role_id' => \App\Models\Role::where('slug', 'admin')->value('id'), 'is_active' => true]);
    $user->activated_at ??= now();
    $user->save();
    $this->info(($user->wasRecentlyCreated ? 'Compte créé' : 'Compte mis à jour')." : {$email}");

    return 0;
})->purpose('Créer ou mettre à jour un compte du back-office');
