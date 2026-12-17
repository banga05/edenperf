<?php

namespace Tests\Feature;

use App\Mail\NewRegistration;
use App\Mail\RegistrationConfirmation;
use App\Models\Order;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    private Training $training;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
    }

    private function newSession(array $attrs = []): TrainingSession
    {
        return $this->training->sessions()->create($attrs + [
            'starts_on' => today()->addDays(10), 'ends_on' => today()->addDays(17),
            'schedule' => 'Samedis, 9 h – 13 h', 'format' => 'presentiel', 'seats' => 3, 'price' => 75000, 'is_open' => true,
        ]);
    }

    private function register(array $data = []): TestResponse
    {
        return $this->post("/formations/{$this->training->slug}/inscription", $data + [
            'name' => 'Aminata Ba', 'phone' => '76 333 44 55', 'email' => 'aminata@example.com', 'participants' => 1, 'consent' => '1',
        ]);
    }

    public function test_catalogue_and_training_pages_render(): void
    {
        $session = $this->newSession();

        $this->get('/formations')->assertOk()->assertSee($this->training->title)->assertSee('Prochaines sessions')->assertSee('3 places restantes');
        $this->get('/formations/'.$this->training->slug)->assertOk()
            ->assertSee('75 000 FCFA')->assertSee('"@type":"Course"', false)->assertSee('name="training_session_id" value="'.$session->id.'"', false);
        $this->get('/formations-informatiques')->assertOk()->assertSee('Nos formations et prochaines sessions');
        $this->get('/sitemap.xml')->assertSee('/formations/'.$this->training->slug);
    }

    public function test_registration_is_saved_and_both_emails_are_sent(): void
    {
        Mail::fake();
        $session = $this->newSession();

        // Tarif connu : direction la page de paiement de l'inscription
        $this->register(['training_session_id' => $session->id, 'participants' => 2])
            ->assertRedirect(Order::sole()->publicUrl());

        $r = Registration::sole();
        $this->assertSame('nouveau', $r->status);
        $this->assertSame($session->id, $r->training_session_id);
        $this->assertSame(1, $session->remainingSeats());
        Mail::assertSent(NewRegistration::class);
        Mail::assertSent(RegistrationConfirmation::class, fn ($m) => $m->hasTo('aminata@example.com'));
    }

    public function test_full_session_goes_to_waiting_list(): void
    {
        Mail::fake();
        $session = $this->newSession(['seats' => 2]);

        $this->register(['training_session_id' => $session->id, 'participants' => 2]);
        $this->register(['training_session_id' => $session->id, 'name' => 'Moussa', 'phone' => '770000000'])
            ->assertSessionHas('thanks_kind', 'attente');

        $this->assertSame(['nouveau', 'attente'], Registration::orderBy('id')->pluck('status')->all());
        $this->assertSame(0, $session->remainingSeats());
        $this->get('/formations/'.$this->training->slug)->assertSee("Complet — liste d'attente");
    }

    public function test_preregistration_without_date_and_closed_sessions(): void
    {
        Mail::fake();
        $closed = $this->newSession(['is_open' => false]);
        $past = $this->newSession(['starts_on' => today()->subDays(5), 'ends_on' => today()->subDays(1)]);

        $this->register(['training_session_id' => $closed->id])->assertSessionHasErrors('training_session_id');
        $this->register(['training_session_id' => $past->id])->assertSessionHasErrors('training_session_id');
        $this->register(['training_session_id' => ''])->assertRedirect(route('thanks'));

        $this->assertNull(Registration::sole()->training_session_id);
    }

    public function test_hidden_training_is_not_reachable(): void
    {
        $this->training->update(['is_published' => false]);

        $this->get('/formations/'.$this->training->slug)->assertNotFound();
        $this->register()->assertNotFound();
        $this->get('/formations')->assertDontSee($this->training->title);
    }

    public function test_admin_manages_trainings_sessions_and_registrations(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());

        foreach (['/admin/formations', '/admin/formations/create', "/admin/formations/{$this->training->slug}/edit", '/admin/inscriptions', '/admin'] as $url) {
            $this->get($url)->assertOk();
        }

        // Nouvelle formation avec prix saisi « 75 000 »
        $this->post('/admin/formations', [
            'title' => 'Word avancé', 'summary' => 'Maîtriser les longs documents.', 'objectives_text' => "Styles\n- Table des matières",
            'price' => '75 000', 'icon' => 'book', 'level' => 'avance', 'pole' => 'formations', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $word = Training::where('slug', 'word-avance')->sole();
        $this->assertSame(75000, $word->price);
        $this->assertSame(['Styles', 'Table des matières'], $word->objectives);

        // Session : ajout, modification, export CSV
        $this->post("/admin/formations/{$word->slug}/sessions", [
            'starts_on' => today()->addDays(20)->toDateString(), 'ends_on' => today()->addDays(21)->toDateString(),
            'format' => 'en_ligne', 'seats' => 8, 'is_open' => '1',
        ])->assertSessionHasNoErrors();
        $session = $word->sessions()->sole();
        $this->put("/admin/sessions/{$session->id}", ['starts_on' => $session->starts_on->toDateString(), 'format' => 'hybride', 'seats' => 12, 'is_open' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(12, $session->fresh()->seats);
        $this->post("/admin/formations/{$word->slug}/sessions", ['starts_on' => today()->toDateString(), 'ends_on' => today()->subDay()->toDateString(), 'format' => 'presentiel', 'seats' => 5])
            ->assertSessionHasErrors('ends_on');

        $reg = Registration::create(['training_id' => $word->id, 'training_session_id' => $session->id, 'name' => 'Fatou Sarr', 'phone' => '771112233']);
        $csv = $this->get("/admin/sessions/{$session->id}/participants.csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('Fatou Sarr', $csv);

        // Suivi d'une inscription
        $this->get("/admin/inscriptions/{$reg->id}")->assertOk()->assertSee('https://wa.me/221771112233', false);
        $this->patch("/admin/inscriptions/{$reg->id}", ['status' => 'paye', 'training_session_id' => $session->id, 'participants' => 2, 'notes' => 'Wave reçu'])
            ->assertSessionHasNoErrors();
        $this->assertSame('paye', $reg->fresh()->status);
        $this->assertSame(10, $session->fresh()->remainingSeats());

        // Une formation avec inscriptions ne se supprime pas (on la masque)
        $this->delete("/admin/formations/{$word->slug}")->assertSessionHasErrors('training');
        $this->delete("/admin/sessions/{$session->id}");
        $this->assertNull($reg->fresh()->training_session_id);
    }
}
