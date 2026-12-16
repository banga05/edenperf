<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Montant du devis (F CFA), saisi au back-office : sert aux statistiques commerciales. */
    public function up(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('amount')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->dropColumn('amount');
        });
    }
};
