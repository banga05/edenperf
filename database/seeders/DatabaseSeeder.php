<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        // Compte de test du back-office, uniquement en local (Docker / Herd).
        // En production, les comptes se créent avec : php artisan eden:admin
        if (app()->environment('local')) {
            User::updateOrCreate(
                ['email' => 'admin@edenperf.test'],
                ['name' => 'Admin local', 'password' => 'password-local'],
            );
        }
    }
}
