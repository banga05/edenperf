<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vente des modèles Excel : prix d'un modèle (vide = gratuit), commandes, et permissions
 * « Commandes » (voir / gérer) données aux rôles existants comme les demandes de devis.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'commandes-voir' => ['Voir les commandes', 'Consulter les ventes de modèles et leur paiement.'],
        'commandes-gerer' => ['Gérer les commandes', 'Confirmer un paiement reçu, renvoyer le lien de téléchargement, annuler une commande.'],
    ];

    public function up(): void
    {
        Schema::table('downloads', function (Blueprint $table) {
            $table->unsignedInteger('price')->nullable()->after('title');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('download_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 190);
            $table->unsignedInteger('amount');
            $table->string('name', 120);
            $table->string('phone', 40);
            $table->string('email', 190);
            $table->string('company', 150)->nullable();
            $table->string('status', 20)->default('en_attente')->index();
            $table->string('payment_method', 40)->nullable();
            $table->string('provider', 20)->nullable();
            $table->string('provider_token', 120)->nullable()->index();
            $table->json('provider_data')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->string('origin', 20)->nullable();
            $table->string('origin_detail', 190)->nullable();
            $table->string('landing_url', 500)->nullable();
            $table->text('notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach (self::PERMISSIONS as $slug => [$name, $description]) {
            if (! DB::table('permissions')->where('slug', $slug)->exists()) {
                DB::table('permissions')->insert([
                    'name' => $name, 'slug' => $slug, 'category' => 'Commandes', 'description' => $description,
                    'position' => (int) DB::table('permissions')->max('position') + 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        // Le rôle Commercial suit aussi les ventes
        $roleId = DB::table('roles')->where('slug', 'commercial')->value('id');
        if ($roleId) {
            foreach (array_keys(self::PERMISSIONS) as $slug) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id' => $roleId, 'permission_id' => DB::table('permissions')->where('slug', $slug)->value('id'),
                ]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('slug', array_keys(self::PERMISSIONS))->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        Schema::dropIfExists('orders');
        Schema::table('downloads', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
