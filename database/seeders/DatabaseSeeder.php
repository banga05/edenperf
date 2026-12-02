<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        // Compte de test du back-office, UNIQUEMENT en local (Docker / Herd) — choix du propriétaire.
        // Ce mot de passe court n'est jamais utilisé en production : là-bas, les comptes se créent
        // avec « php artisan eden:admin » (10 caractères minimum, saisie masquée).
        if (app()->environment('local')) {
            User::updateOrCreate(
                ['email' => 'admin@edenperf.test'],
                ['name' => 'Admin local', 'password' => 'password', 'role_id' => \App\Models\Role::where('slug', 'admin')->value('id'), 'is_active' => true, 'activated_at' => now()],
            );
        }
    }
}
