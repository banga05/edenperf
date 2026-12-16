<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Réalisations : chiffres clés ([{value, label}]) et galerie de captures ([{image, caption, kind}]). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->json('stats')->nullable()->after('tags');
            $table->json('gallery')->nullable()->after('stats');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['stats', 'gallery']);
        });
    }
};
