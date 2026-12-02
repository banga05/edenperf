<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Gestion des utilisateurs (même principe que l'application Restaurant Chez Sarah) :
| - roles + permissions + role_permission : chaque rôle reçoit une liste de permissions ;
| - users : rôle, photo, téléphone, fonction, actif, date d'activation (invitation), invité par ;
| - audit_logs : journal d'activité (qui a fait quoi, avant → après).
| Les comptes existants reçoivent le rôle Administrateur.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->string('description', 300)->nullable();
            $table->string('color', 20)->default('brand');
            $table->boolean('is_system')->default(false); // non supprimable (Administrateur)
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('category', 60);
            $table->string('description', 300)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('email')->constrained()->nullOnDelete();
            $table->string('job_title', 120)->nullable()->after('name');
            $table->string('phone', 40)->nullable()->after('job_title');
            $table->string('photo')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('role_id');
            $table->timestamp('activated_at')->nullable()->after('is_active');
            $table->foreignId('invited_by')->nullable()->after('activated_at')->constrained('users')->nullOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 120)->nullable(); // conservé même si le compte est supprimé
            $table->string('action', 30);                 // created, updated, deleted, login, logout, login_failed…
            $table->string('module', 60)->nullable();     // ex. « Pôles »
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 190)->nullable();
            $table->json('changes')->nullable();          // {champ: [avant, après]}
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });

        // Catalogue des permissions + rôles par défaut
        $now = now();
        $position = 0;
        foreach (PermissionCatalog::flat() as $slug => [$name, $description, $category]) {
            DB::table('permissions')->insert(compact('name', 'slug', 'category', 'description') + ['position' => $position++, 'created_at' => $now, 'updated_at' => $now]);
        }
        $permissionIds = DB::table('permissions')->pluck('id', 'slug');
        foreach (PermissionCatalog::DEFAULT_ROLES as $slug => [$name, $description, $color, $system, $perms]) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => $name, 'slug' => $slug, 'description' => $description, 'color' => $color,
                'is_system' => $system, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($perms as $perm) {
                DB::table('role_permission')->insert(['role_id' => $roleId, 'permission_id' => $permissionIds[$perm]]);
            }
        }

        $adminId = DB::table('roles')->where('slug', 'admin')->value('id');
        DB::table('users')->update(['role_id' => $adminId, 'activated_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['job_title', 'phone', 'photo', 'is_active', 'activated_at']);
        });
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
