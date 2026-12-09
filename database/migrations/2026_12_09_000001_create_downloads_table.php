<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Modèles gratuits à télécharger (ex. : tableau de bord Excel) contre nom + WhatsApp + e-mail.
| Chaque téléchargement crée un prospect dans les demandes (quote_requests.download_id),
| suivi comme une demande de devis (statuts, relances, alerte).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('downloads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('pole', 30)->nullable()->index();
            $table->string('summary', 500);
            $table->text('body')->nullable();
            $table->json('features')->nullable();
            $table->string('image')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();
        });

        Schema::table('quote_requests', function (Blueprint $table) {
            $table->foreignId('download_id')->nullable()->after('pole')->constrained()->nullOnDelete();
            $table->timestamp('downloaded_at')->nullable()->after('download_id');
        });

        // Nouvelle permission (déjà présente sur une base neuve : le catalogue est lu à l'installation)
        if (! DB::table('permissions')->where('slug', 'modeles-gerer')->exists()) {
            $now = now();
            DB::table('permissions')->insert([
                'name' => 'Modèles gratuits', 'slug' => 'modeles-gerer', 'category' => 'Contenu du site',
                'description' => 'Ajouter, modifier et masquer les modèles à télécharger.',
                'position' => (int) DB::table('permissions')->max('position') + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            // Le rôle Rédacteur (contenu du site) la reçoit aussi
            $roleId = DB::table('roles')->where('slug', 'redacteur')->value('id');
            if ($roleId) {
                DB::table('role_permission')->insert([
                    'role_id' => $roleId,
                    'permission_id' => DB::table('permissions')->where('slug', 'modeles-gerer')->value('id'),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('download_id');
            $table->dropColumn('downloaded_at');
        });
        Schema::dropIfExists('downloads');
        DB::table('permissions')->where('slug', 'modeles-gerer')->delete();
    }
};
