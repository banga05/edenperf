<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Devis chiffrés (PDF) rattachés à une demande : lignes de prestations, total, validité,
 * envoi au client, acceptation ou refus en ligne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20)->unique();
            $table->string('title', 190);
            $table->json('lines');
            $table->unsignedBigInteger('total')->default(0);
            $table->text('intro')->nullable();
            $table->text('terms')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status', 12)->default('brouillon');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_name', 120)->nullable();
            $table->timestamp('refused_at')->nullable();
            $table->text('refusal_reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimates');
    }
};
