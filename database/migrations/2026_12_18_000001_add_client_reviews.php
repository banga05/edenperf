<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Avis clients : un témoignage peut venir d'un client (lien personnel envoyé après une formation
 * ou un projet gagné). Il reste masqué jusqu'à validation au back-office.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('source', 10)->default('admin')->after('position');
            $table->foreignId('training_id')->nullable()->after('source')->constrained()->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->after('training_id')->constrained()->nullOnDelete();
            $table->foreignId('quote_request_id')->nullable()->after('registration_id')->constrained()->nullOnDelete();
            $table->string('email', 190)->nullable()->after('quote_request_id');
        });

        foreach (['registrations', 'quote_requests'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('review_requested_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('training_id');
            $table->dropConstrainedForeignId('registration_id');
            $table->dropConstrainedForeignId('quote_request_id');
            $table->dropColumn(['source', 'email']);
        });
        foreach (['registrations', 'quote_requests'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('review_requested_at'));
        }
    }
};
