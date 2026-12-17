<?php

namespace Tests\Feature;

use App\Models\QuoteRequest;
use App\Models\Role;
use App\Models\Training;
use App\Models\User;
use App\Notifications\BackOfficeNotification;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $commercial;

    private User $formateur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Patron']);
        $this->commercial = User::factory()->create(['name' => 'Commercial', 'role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->formateur = User::factory()->create(['name' => 'Formateur', 'role_id' => Role::where('slug', 'formation')->value('id')]);
    }

    private function kinds(User $user): array
    {
        return $user->fresh()->notifications->pluck('data.kind')->all();
    }

    public function test_new_quote_notifies_only_people_allowed_to_see_quotes(): void
    {
        $this->post('/demande-de-devis', ['pole' => 'dashboards', 'name' => 'Awa Diop', 'phone' => '77 123 45 67', 'details' => ['domains' => ['ventes'], 'current_tools' => 'excel'], 'consent' => '1'])->assertRedirect();

        $this->assertSame(['quote.new'], $this->kinds($this->admin));
        $this->assertSame(['quote.new'], $this->kinds($this->commercial));
        $this->assertSame([], $this->kinds($this->formateur));
        $this->assertStringContainsString('Awa Diop', $this->admin->notifications->first()->data['title']);
    }

    public function test_registrations_waitlist_and_full_session_are_notified(): void
    {
        $training = Training::first();
        $session = $training->sessions()->create(['starts_on' => today()->addWeek(), 'seats' => 1, 'format' => 'presentiel', 'is_open' => true]);
        $form = fn ($name) => ['training_session_id' => $session->id, 'name' => $name, 'phone' => '76 333 44 55', 'participants' => 1, 'consent' => '1'];

        $this->post("/formations/{$training->slug}/inscription", $form('Aminata'))->assertRedirect();
        $this->post("/formations/{$training->slug}/inscription", $form('Khady'))->assertRedirect();

        $this->assertEqualsCanonicalizing(['registration.new', 'session.full', 'registration.waitlist'], $this->kinds($this->formateur));
        $this->assertSame([], $this->kinds($this->commercial));
    }

    public function test_preferences_turn_a_type_off(): void
    {
        $this->actingAs($this->commercial)->put('/admin/notifications/reglages', ['enabled' => ['quote.reminder']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['quote.new', 'order.new', 'order.unpaid', 'order.paid', 'estimate.accepted', 'estimate.refused'], $this->commercial->fresh()->notification_prefs);
        // Un type hors de ses droits est refusé
        $this->put('/admin/notifications/reglages', ['enabled' => ['session.full']])->assertSessionHasErrors('enabled.0');

        auth()->logout();
        $this->post('/demande-de-devis', ['pole' => 'dashboards', 'name' => 'Awa Diop', 'phone' => '77 123 45 67', 'details' => ['domains' => ['ventes'], 'current_tools' => 'excel'], 'consent' => '1']);
        $this->assertSame([], $this->kinds($this->commercial));
        $this->assertSame(['quote.new'], $this->kinds($this->admin));
    }

    public function test_bell_feed_open_read_all_and_clear(): void
    {
        $this->admin->notify(new BackOfficeNotification('quote.new', 'Nouvelle demande de Awa', 'Sites web', '/admin/demandes'));
        $this->admin->notify(new BackOfficeNotification('user.activated', 'Fatou a activé son compte', null, '/admin/utilisateurs'));
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk()->assertSee('data-notif-bell', false);
        $feed = $this->getJson('/admin/notifications/flux')->assertOk()->json();
        $this->assertSame(2, $feed['unread']);
        $this->assertCount(2, $feed['items']);

        $id = $this->admin->notifications()->where('data', 'like', '%quote.new%')->value('id');
        $this->get("/admin/notifications/{$id}/ouvrir")->assertRedirect('/admin/demandes');
        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        $this->get('/admin/notifications')->assertOk()->assertSee('Fatou a activé son compte')->assertSee('Mes réglages');
        $this->get('/admin/notifications?filtre=non-lues')->assertOk()->assertDontSee('Nouvelle demande de Awa');
        $this->get('/admin/notifications?groupe=Clients')->assertOk()->assertSee('Nouvelle demande de Awa')->assertDontSee('Fatou a activé');

        $this->postJson('/admin/notifications/tout-lu')->assertOk();
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
        $this->delete('/admin/notifications/lues')->assertRedirect();
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_team_and_security_events_are_notified_except_to_the_author(): void
    {
        $other = User::factory()->create(['name' => 'Second admin']);
        $this->actingAs($this->admin)->post('/admin/utilisateurs', ['name' => 'Nouvelle', 'email' => 'nouvelle@example.com', 'role_id' => Role::where('slug', 'redacteur')->value('id')]);

        $this->assertSame([], $this->kinds($this->admin)); // l'auteur n'est pas notifié de sa propre action
        $this->assertContains('user.invited', $this->kinds($other));
        $this->assertNotContains('user.invited', $this->kinds($this->commercial));

        // 5 mots de passe erronés → alerte de sécurité
        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/connexion', ['email' => 'patron@example.com', 'password' => 'mauvais-'.$i]);
        }
        $this->assertContains('security.login_failed', $this->kinds($other));
    }

    public function test_due_reminders_create_notifications(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Client à relancer', 'phone' => '771234567']);
        $quote->forceFill(['remind_at' => now()->subHour(), 'remind_note' => 'Rappeler'])->save();

        $this->artisan('eden:relances')->assertSuccessful();

        $this->assertContains('quote.reminder', $this->kinds($this->commercial));
        $this->assertNotContains('quote.reminder', $this->kinds($this->formateur));
    }
}
