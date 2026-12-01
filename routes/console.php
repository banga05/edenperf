<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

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

    $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
    $this->info(($user->wasRecentlyCreated ? 'Compte créé' : 'Compte mis à jour')." : {$email}");

    return 0;
})->purpose('Créer ou mettre à jour un compte du back-office');
