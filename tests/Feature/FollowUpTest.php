<?php

namespace Tests\Feature;

use App\Mail\DueReminders;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Moussa Diop']);
        $this->actingAs($this->admin);
    }

    public function test_notes_are_added_to_history_and_can_be_deleted(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Awa Ndiaye', 'phone' => '771234567']);

        $this->post("/admin/suivi/demandes/{$quote->id}/notes", ['body' => 'Appelée, attend son associé'])->assertSessionHasNoErrors();
        $this->post("/admin/suivi/demandes/{$quote->id}/notes", ['body' => ''])->assertSessionHasErrors('body');

        $note = $quote->activities()->first();
        $this->assertSame('note', $note->type);
        $this->assertSame($this->admin->id, $note->user_id);

        $this->get("/admin/demandes/{$quote->id}")->assertOk()
            ->assertSee('Appelée, attend son associé')->assertSee('Moussa Diop')->assertSee('Messages tout prêts');

        $this->delete("/admin/suivi/demandes/{$quote->id}/notes/{$note->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($note);

        // Une note d'une autre fiche ne peut pas être supprimée par cette adresse
        $other = QuoteRequest::create(['pole' => 'web', 'name' => 'Autre', 'phone' => '770000000']);
        $foreign = $other->log('note', 'Ne pas toucher');
        $this->delete("/admin/suivi/demandes/{$quote->id}/notes/{$foreign->id}")->assertNotFound();
        $this->post('/admin/suivi/inconnu/1/notes', ['body' => 'x'])->assertNotFound();
    }

    public function test_reminder_can_be_scheduled_done_and_is_cleared_when_won(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Awa', 'phone' => '771234567']);

        $this->put("/admin/suivi/demandes/{$quote->id}/relance", ['preset' => 'demain', 'remind_note' => 'Relancer pour le devis'])
            ->assertSessionHasNoErrors();
        $quote->refresh();
        $this->assertSame('09:00', $quote->remind_at->timezone('Africa/Dakar')->format('H:i'));
        $this->assertSame('soon', $quote->reminderState());
        $this->get('/admin/demandes?relances=1')->assertOk()->assertSee('Awa')->assertSee('demain à 09:00');

        $this->put("/admin/suivi/demandes/{$quote->id}/relance", ['remind_at' => 'pas une date'])->assertSessionHasErrors('remind_at');
        $this->put("/admin/suivi/demandes/{$quote->id}/relance", ['remind_at' => now('Africa/Dakar')->addDays(2)->format('Y-m-d\TH:i')])
            ->assertSessionHasNoErrors();

        $this->delete("/admin/suivi/demandes/{$quote->id}/relance")->assertSessionHasNoErrors();
        $this->assertNull($quote->fresh()->remind_at);

        // « Gagné » retire la relance
        $this->put("/admin/suivi/demandes/{$quote->id}/relance", ['preset' => '7j']);
        $this->patch("/admin/demandes/{$quote->id}", ['status' => 'gagne']);
        $this->assertNull($quote->fresh()->remind_at);
        $this->assertTrue($quote->activities()->where('body', 'like', 'Relance retirée%')->exists());
    }

    public function test_due_reminders_show_on_dashboard_and_are_emailed_once(): void
    {
        Mail::fake();
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Client En Retard', 'phone' => '771234567']);
        $quote->forceFill(['remind_at' => now()->subDay(), 'remind_note' => 'Rappeler absolument'])->save();
        $future = QuoteRequest::create(['pole' => 'web', 'name' => 'Client Futur', 'phone' => '771234568']);
        $future->forceFill(['remind_at' => now()->addDays(5)])->save();

        $this->get('/admin')->assertOk()->assertSee('Client En Retard')->assertSee('Rappeler absolument')
            ->assertSee('1 relance(s) prévue(s) les prochains jours');

        $this->artisan('eden:relances')->assertSuccessful();
        Mail::assertSent(DueReminders::class, fn ($m) => $m->items->count() === 1 && $m->items->first()['name'] === 'Client En Retard');

        $this->artisan('eden:relances')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_message_templates_are_filled_and_sending_is_logged(): void
    {
        $training = Training::first();
        $reg = Registration::create(['training_id' => $training->id, 'name' => 'Fatou Sarr', 'phone' => '771112233', 'participants' => 1, 'status' => 'nouveau']);

        $this->get("/admin/inscriptions/{$reg->id}")->assertOk()
            ->assertSee("Confirmation d'inscription")
            ->assertSee('Bonjour Fatou,')
            ->assertSee($training->title)
            ->assertDontSee('Relance du devis'); // modèle réservé aux devis

        $this->postJson("/admin/suivi/inscriptions/{$reg->id}/message", ['channel' => 'whatsapp', 'label' => 'Rappel avant la session'])->assertOk();
        $this->assertSame('Message « Rappel avant la session » ouvert dans WhatsApp.', $reg->activities()->first()->body);

        // Changement de statut et de participants tracé
        $this->patch("/admin/inscriptions/{$reg->id}", ['status' => 'confirme', 'training_session_id' => '', 'participants' => 2]);
        $this->assertStringContainsString("Statut : Nouvelle → Confirmée.\nParticipants : 1 → 2.", $reg->activities()->first()->body);
    }

    public function test_message_templates_can_be_edited_in_settings(): void
    {
        $values = \App\Models\Setting::values();
        $payload = collect(\App\Http\Controllers\Admin\SettingController::FIELDS)->keys()->mapWithKeys(fn ($k) => [$k => $values[$k]])->all();
        $payload['stats'] = $values['stats'];
        $payload['message_templates'] = [['for' => 'tous', 'label' => 'Bonjour', 'text' => "Salut {prenom} !\r\n{signature}"]];

        $this->put('/admin/parametres', $payload)->assertSessionHasNoErrors();

        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Awa Ndiaye', 'phone' => '771234567']);
        $this->assertSame([['label' => 'Bonjour', 'text' => "Salut Awa !\nEden Performances\n+221 78 383 91 62"]], $quote->messageTemplates());

        $payload['message_templates'] = [['for' => 'tous', 'label' => '', 'text' => '']];
        $this->put('/admin/parametres', $payload)->assertSessionHasErrors(['message_templates.0.label', 'message_templates.0.text']);
    }
}
