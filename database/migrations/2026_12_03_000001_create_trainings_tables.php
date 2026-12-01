<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catalogue des formations
        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('pole', 30)->nullable()->index();   // pôle sur la page duquel elle apparaît
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('summary', 400);
            $table->longText('description')->nullable();       // programme détaillé (Markdown)
            $table->json('objectives')->nullable();            // « À la fin, vous saurez… »
            $table->string('audience', 500)->nullable();       // public visé
            $table->string('prerequisites', 500)->nullable();
            $table->string('level', 30)->nullable();           // debutant / intermediaire / avance / tous
            $table->string('duration', 60)->nullable();        // ex. « 12 heures (4 séances) »
            $table->unsignedInteger('price')->nullable();      // FCFA ; vide = sur devis
            $table->string('price_note', 120)->nullable();     // ex. « par participant, supports inclus »
            $table->string('icon', 30)->default('academic');
            $table->string('cover')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Sessions (dates) d'une formation
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('schedule', 120)->nullable();       // ex. « Samedis, 9 h – 13 h »
            $table->string('format', 20)->default('presentiel'); // presentiel / en_ligne / hybride
            $table->string('location', 160)->nullable();
            $table->unsignedSmallInteger('seats')->default(10);
            $table->unsignedInteger('price')->nullable();      // remplace le prix de la formation si rempli
            $table->boolean('is_open')->default(true);         // inscriptions ouvertes
            $table->string('notes', 300)->nullable();
            $table->timestamps();
        });

        // Inscriptions
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 40);
            $table->string('email', 190)->nullable();
            $table->string('company', 150)->nullable();
            $table->unsignedSmallInteger('participants')->default(1);
            $table->string('level', 30)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('nouveau')->index();
            $table->text('notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('training_sessions');
        Schema::dropIfExists('trainings');
    }
};
