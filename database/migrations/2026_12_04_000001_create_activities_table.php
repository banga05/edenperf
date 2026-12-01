<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Suivi des demandes de devis et des inscriptions :
| - table activities : historique (notes, changements de statut, relances, messages envoyés) ;
| - colonnes remind_* : date de relance, motif, e-mail de rappel déjà envoyé.
| Les anciennes « notes internes » (un seul texte) deviennent la première note de l'historique.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // note, status, reminder, message
            $table->text('body')->nullable();
            $table->timestamps();
        });

        foreach (['quote_requests', 'registrations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dateTime('remind_at')->nullable()->index();
                $table->string('remind_note', 190)->nullable();
                $table->dateTime('reminder_sent_at')->nullable();
            });
        }

        $models = ['quote_requests' => 'App\\Models\\QuoteRequest', 'registrations' => 'App\\Models\\Registration'];
        foreach ($models as $name => $class) {
            DB::table($name)->whereNotNull('notes')->where('notes', '!=', '')->orderBy('id')
                ->each(function ($row) use ($class) {
                    DB::table('activities')->insert([
                        'subject_type' => $class,
                        'subject_id' => $row->id,
                        'type' => 'note',
                        'body' => $row->notes,
                        'created_at' => $row->updated_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                });
        }
    }

    public function down(): void
    {
        foreach (['quote_requests', 'registrations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['remind_at']);
                $table->dropColumn(['remind_at', 'remind_note', 'reminder_sent_at']);
            });
        }
        Schema::dropIfExists('activities');
    }
};
