<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Attestations de formation : numéro unique (vérifiable en ligne) et date d'envoi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('certificate_number', 20)->nullable()->unique();
            $table->timestamp('certificate_issued_at')->nullable();
            $table->timestamp('certificate_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['certificate_number']);
            $table->dropColumn(['certificate_number', 'certificate_issued_at', 'certificate_sent_at']);
        });
    }
};
