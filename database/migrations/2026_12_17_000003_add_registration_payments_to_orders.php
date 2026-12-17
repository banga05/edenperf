<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Paiement des formations : une commande peut régler une inscription (totalité ou acompte). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('registration_id')->nullable()->after('download_id')->constrained()->nullOnDelete();
            $table->boolean('is_deposit')->default(false)->after('amount');
            $table->unsignedInteger('total_amount')->nullable()->after('is_deposit');
            $table->string('email', 190)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registration_id');
            $table->dropColumn(['is_deposit', 'total_amount']);
        });
    }
};
