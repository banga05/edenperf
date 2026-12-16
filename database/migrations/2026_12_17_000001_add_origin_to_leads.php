<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** D'où vient le prospect (App\Support\Origin) : source, précision et page d'arrivée sur le site. */
    public function up(): void
    {
        foreach (['quote_requests', 'registrations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('origin', 20)->nullable()->index()->after('status');
                $table->string('origin_detail', 190)->nullable()->after('origin');
                $table->string('landing_url', 500)->nullable()->after('origin_detail');
            });
        }
    }

    public function down(): void
    {
        foreach (['quote_requests', 'registrations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['origin']);
                $table->dropColumn(['origin', 'origin_detail', 'landing_url']);
            });
        }
    }
};
