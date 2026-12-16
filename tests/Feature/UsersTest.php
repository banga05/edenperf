<?php

namespace Tests\Feature;

use App\Mail\PasswordResetLink;
use App\Mail\UserInvitation;
use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\Permission;
use App\Models\Pole;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Training;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Patron Eden', 'email' => 'patron@example.com']);
    }

    public function test_default_roles_and_permission_catalog_are_installed(): void
    {
        $this->assertTrue(Role::where('slug', 'admin')->value('is_system'));
        $this->assertSame(['commandes-gerer', 'commandes-voir', 'devis-traiter', 'devis-voir'], Role::where('slug', 'commercial')->first()->permissions->pluck('slug')->sort()->values()->all());
        $this->assertGreaterThanOrEqual(25, Permission::count());
        $this->assertTrue($this->admin->isAdmin());
        $this->assertTrue($this->admin->hasPermission('journal-voir'));
    }

    public function test_admin_invites_a_member_who_chooses_a_password_and_logs_in(): void
    {
        Mail::fake();
        Storage::fake('public');
        $this->actingAs($this->admin);
        $commercial = Role::where('slug', 'commercial')->first();

        foreach (['/admin/utilisateurs', '/admin/utilisateurs/create', '/admin/roles', '/admin/roles/create', '/admin/permissions', '/admin/journal'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/admin/utilisateurs', ['name' => 'Aminata Ba', 'email' => 'aminata@example.com'])->assertSessionHasErrors('role_id');

        $this->post('/admin/utilisateurs', [
            'name' => 'Aminata Ba', 'email' => 'aminata@example.com', 'job_title' => 'Chargée de clientèle', 'phone' => '77 123 45 67',
            'role_id' => $commercial->id, 'photo_file' => UploadedFile::fake()->image('aminata.jpg', 300, 300),
        ])->assertRedirect();

        $user = User::where('email', 'aminata@example.com')->first();
        $this->assertSame($commercial->id, $user->role_id);
        $this->assertTrue($user->isPending());
        $this->assertNotNull($user->photo);
        Storage::disk('public')->assertExists($user->photo);
        $this->assertSame($this->admin->id, $user->invited_by);
        $this->get("/admin/utilisateurs/{$user->id}")->assertOk()->assertSee('Chargée de clientèle')->assertSee('Voir les demandes');
        $this->assertTrue(AuditLog::where('action', 'invited')->where('subject_id', $user->id)->exists());

        $token = null;
        Mail::assertSent(UserInvitation::class, function ($mail) use (&$token) {
            $token = $mail->token;

            return $mail->hasTo('aminata@example.com');
        });

        auth()->logout();
        $this->get("/admin/nouveau-mot-de-passe/{$token}?email=aminata@example.com")->assertOk()->assertSee('Activer mon compte');
        $this->post('/admin/nouveau-mot-de-passe', ['token' => $token, 'email' => 'aminata@example.com', 'password' => 'Un-mot-de-passe-solide-1', 'password_confirmation' => 'Un-mot-de-passe-solide-1'])
            ->assertRedirect('/admin/connexion');
        $this->assertNotNull($user->fresh()->activated_at);

        $this->post('/admin/connexion', ['email' => 'aminata@example.com', 'password' => 'Un-mot-de-passe-solide-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertTrue(AuditLog::where('action', 'login')->where('user_id', $user->id)->exists());
    }

    public function test_admin_creates_a_role_and_assigns_permissions(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/roles', ['name' => 'Assistante', 'color' => 'rose', 'permissions' => ['devis-voir', 'inexistante']])
            ->assertSessionHasErrors('permissions.1');
        $this->post('/admin/roles', ['name' => 'Commercial', 'color' => 'rose'])->assertSessionHasErrors('name');

        $this->post('/admin/roles', ['name' => 'Assistante', 'description' => 'Accueil', 'color' => 'rose', 'permissions' => ['devis-voir', 'inscriptions-voir']])
            ->assertRedirect('/admin/roles');
        $role = Role::where('name', 'Assistante')->first();
        $this->assertSame('assistante', $role->slug);
        $this->assertEqualsCanonicalizing(['devis-voir', 'inscriptions-voir'], $role->permissions->pluck('slug')->all());

        $this->put("/admin/roles/{$role->id}", ['name' => 'Assistante accueil', 'color' => 'cyan', 'permissions' => ['devis-voir', 'devis-traiter']])
            ->assertRedirect('/admin/roles');
        $this->assertEqualsCanonicalizing(['devis-voir', 'devis-traiter'], $role->fresh()->permissions->pluck('slug')->all());
        $this->assertSame('assistante', $role->fresh()->slug); // le repère ne change pas
        $log = AuditLog::where('subject_type', Role::class)->where('subject_id', $role->id)->whereNotNull('changes')->latest('id')->get()
            ->first(fn ($l) => isset($l->changes['permissions']));
        $this->assertStringContainsString('Traiter les demandes', implode(' ', array_filter($log->changes['permissions'])));

        // Un rôle utilisé ne se supprime pas ; le rôle Administrateur non plus
        User::factory()->create(['role_id' => $role->id]);
        $this->delete("/admin/roles/{$role->id}")->assertSessionHasErrors('role');
        $this->delete('/admin/roles/'.Role::where('slug', 'admin')->value('id'))->assertSessionHasErrors('role');

        // Renommer une permission
        $perm = Permission::where('slug', 'devis-voir')->first();
        $this->put("/admin/permissions/{$perm->id}", ['name' => 'Consulter les devis', 'description' => 'Lecture seule'])->assertSessionHasNoErrors();
        $this->get('/admin/permissions')->assertSee('Consulter les devis');
    }

    public function test_member_only_sees_and_does_what_the_role_allows(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Client Devis', 'phone' => '771234567']);
        $reg = Registration::create(['training_id' => Training::first()->id, 'name' => 'Client Formation', 'phone' => '770000000', 'participants' => 1, 'status' => 'nouveau']);
        $viewer = User::factory()->member(['devis-voir'], 'Lecture devis')->create();
        $this->actingAs($viewer);

        $this->get('/admin')->assertOk()->assertSee('Client Devis')->assertDontSee('Client Formation')
            ->assertDontSee('Catalogue et sessions')->assertDontSee('Utilisateurs');
        $this->get('/admin/demandes')->assertOk();
        $this->get("/admin/demandes/{$quote->id}")->assertOk();

        // Voir sans traiter : pas de changement de statut, ni de note
        $this->patch("/admin/demandes/{$quote->id}/statut", ['status' => 'contacte'])->assertForbidden();
        $this->post("/admin/suivi/demandes/{$quote->id}/notes", ['body' => 'Appelé'])->assertForbidden();
        $this->delete("/admin/demandes/{$quote->id}")->assertForbidden();

        foreach (['/admin/inscriptions', "/admin/inscriptions/{$reg->id}", '/admin/formations', '/admin/publications', '/admin/poles', '/admin/pages', '/admin/parametres', '/admin/utilisateurs', '/admin/roles', '/admin/journal'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch('/admin/visibilite/poles/'.Pole::first()->id)->assertForbidden();
        $this->get('/admin/mon-compte')->assertOk()->assertSee('Lecture devis');

        // Le rôle évolue : la permission « traiter » s'applique tout de suite
        $viewer->role->permissions()->attach(Permission::where('slug', 'devis-traiter')->value('id'));
        $this->actingAs($viewer->fresh());
        $this->patch("/admin/demandes/{$quote->id}/statut", ['status' => 'contacte'])->assertRedirect();
        $this->assertSame('contacte', $quote->fresh()->status);
    }

    public function test_deactivated_account_is_logged_out_and_cannot_log_in(): void
    {
        $user = User::factory()->member(['devis-voir'])->create(['email' => 'ancien@example.com', 'password' => 'Mot-de-passe-solide-1']);

        $this->actingAs($this->admin)->patch("/admin/utilisateurs/{$user->id}/statut")->assertRedirect();
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($user->fresh())->get('/admin/demandes')->assertRedirect('/admin/connexion');
        $this->assertGuest();

        $this->post('/admin/connexion', ['email' => 'ancien@example.com', 'password' => 'Mot-de-passe-solide-1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Réactivation (nouvelle session d'administrateur)
        $this->flushSession();
        $this->actingAs($this->admin)->patch("/admin/utilisateurs/{$user->id}/statut");
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_safeguards_keep_at_least_one_active_admin(): void
    {
        $this->actingAs($this->admin);
        $commercial = Role::where('slug', 'commercial')->value('id');
        $adminRole = Role::where('slug', 'admin')->value('id');

        $this->put("/admin/utilisateurs/{$this->admin->id}", ['name' => 'Patron', 'email' => 'patron@example.com', 'role_id' => $commercial])
            ->assertSessionHasErrors('role_id');
        $this->patch("/admin/utilisateurs/{$this->admin->id}/statut")->assertSessionHasErrors('user');
        $this->delete("/admin/utilisateurs/{$this->admin->id}")->assertSessionHasErrors('user');
        $this->assertTrue($this->admin->fresh()->isAdmin());

        $other = User::factory()->create(['role_id' => $adminRole]);
        $this->put("/admin/utilisateurs/{$other->id}", ['name' => $other->name, 'email' => $other->email, 'role_id' => $commercial])->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->isAdmin());
        $this->delete("/admin/utilisateurs/{$other->id}")->assertRedirect('/admin/utilisateurs');
        $this->assertModelMissing($other);
    }

    public function test_audit_log_records_changes_and_can_be_filtered_and_exported(): void
    {
        $this->actingAs($this->admin);
        $faq = Faq::first();

        $this->patch("/admin/visibilite/faq/{$faq->id}");
        $log = AuditLog::where('subject_type', Faq::class)->where('subject_id', $faq->id)->latest('id')->first();
        $this->assertSame('updated', $log->action);
        $this->assertSame('Patron Eden', $log->user_name);
        $this->assertArrayHasKey('is_published', $log->changes);
        $this->assertSame('Questions fréquentes', $log->module);

        $this->get('/admin/journal?module=Questions+fr%C3%A9quentes')->assertOk()->assertSee($faq->question);
        $this->get('/admin/journal?action=deleted')->assertOk()->assertDontSee($faq->question);
        $csv = $this->get('/admin/journal/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Visible sur le site', $csv);
        $this->get('/admin/utilisateurs/export')->assertOk();
    }

    public function test_forgot_password_sends_a_link_only_to_active_accounts(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'off@example.com', 'is_active' => false]);

        $this->post('/admin/mot-de-passe-oublie', ['email' => 'patron@example.com'])->assertSessionHas('status');
        $this->post('/admin/mot-de-passe-oublie', ['email' => 'off@example.com'])->assertSessionHas('status');
        $this->post('/admin/mot-de-passe-oublie', ['email' => 'inconnu@example.com'])->assertSessionHas('status');

        Mail::assertSent(PasswordResetLink::class, fn ($m) => $m->hasTo('patron@example.com'));
        Mail::assertSentCount(1);
    }
}
