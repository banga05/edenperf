<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Notifications du back-office (cloche) : table standard de Laravel,
| + préférences de chaque utilisateur (types de notifications désactivés).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_id', 'read_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('notification_prefs')->nullable()->after('invited_by'); // types désactivés
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notification_prefs'));
        Schema::dropIfExists('notifications');
    }
};
