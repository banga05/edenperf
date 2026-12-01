<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paramètres du site (coordonnées, réseaux, chiffres clés, pôles publiés…)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Demandes de devis / renseignements envoyées depuis le site
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('pole', 30)->index();
            $table->string('name', 120);
            $table->string('phone', 40);
            $table->string('email', 190)->nullable();
            $table->string('company', 150)->nullable();
            $table->json('details')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('nouveau')->index();
            $table->text('notes')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('role', 150)->nullable();
            $table->string('pole', 30)->nullable()->index();
            $table->text('quote');
            $table->string('logo')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('pole', 30)->nullable()->index(); // null = question générale
            $table->string('question');
            $table->text('answer');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Réalisations (portfolio / études de cas)
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('client')->nullable();
            $table->string('pole', 30)->nullable()->index();
            $table->string('summary', 500);
            $table->longText('body')->nullable(); // Markdown
            $table->json('features')->nullable();
            $table->json('tags')->nullable();
            $table->string('url')->nullable();
            $table->string('cover')->nullable();
            $table->string('cover_mobile')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('settings');
    }
};
