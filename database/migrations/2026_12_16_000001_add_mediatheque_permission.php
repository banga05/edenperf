<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Permission « Médiathèque » (back-office → Contenu du site → Médiathèque), donnée aussi au rôle Rédacteur. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('permissions')->where('slug', 'mediatheque-gerer')->exists()) {
            return;
        }

        $now = now();
        DB::table('permissions')->insert([
            'name' => 'Médiathèque', 'slug' => 'mediatheque-gerer', 'category' => 'Contenu du site',
            'description' => 'Envoyer des images, les retrouver et supprimer celles qui ne servent plus.',
            'position' => (int) DB::table('permissions')->max('position') + 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $roleId = DB::table('roles')->where('slug', 'redacteur')->value('id');
        if ($roleId) {
            DB::table('role_permission')->insert([
                'role_id' => $roleId,
                'permission_id' => DB::table('permissions')->where('slug', 'mediatheque-gerer')->value('id'),
            ]);
        }
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where('slug', 'mediatheque-gerer')->value('id');
        if ($id) {
            DB::table('role_permission')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
