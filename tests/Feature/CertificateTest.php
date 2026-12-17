<?php

namespace Tests\Feature;

use App\Mail\CertificateMail;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\Certificates;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Mail::fake();
        $training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
        $this->session = $training->sessions()->create([
            'starts_on' => today()->subDays(5), 'ends_on' => today()->subDays(3), 'format' => 'presentiel', 'seats' => 10, 'is_open' => true,
        ]);
    }

    private function registration(array $attrs = []): Registration
    {
        return Registration::create($attrs + [
            'training_id' => $this->session->training_id, 'training_session_id' => $this->session->id,
            'name' => 'Awa Ndiaye', 'phone' => '770000000', 'email' => 'awa@example.com', 'participants' => 1, 'status' => 'paye',
        ]);
    }

    public function test_session_certificates_are_sent_once_to_eligible_participants(): void
    {
        $paid = $this->registration();
        $noEmail = $this->registration(['name' => 'Moussa Diop', 'email' => null, 'status' => 'confirme']);
        $this->registration(['name' => 'Annulé', 'email' => 'x@example.com', 'status' => 'annule']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/sessions/'.$this->session->id.'/attestations')
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 attestation(s)') && str_contains($m, 'Moussa Diop'));
        $this->post('/admin/sessions/'.$this->session->id.'/attestations');

        Mail::assertSent(CertificateMail::class, 1);
        Mail::assertSent(CertificateMail::class, fn ($m) => $m->hasTo('awa@example.com') && count($m->attachments()) === 1);
        $this->assertMatchesRegularExpression('/^ATT-\d{4}-[A-Z0-9]{6}$/', $paid->fresh()->certificate_number);
        $this->assertNotNull($noEmail->fresh()->certificate_number);
        $this->assertNull($noEmail->fresh()->certificate_sent_at);

        $this->get('/admin/inscriptions/'.$paid->id.'/attestation')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_public_verification_and_signed_download(): void
    {
        $registration = Certificates::issue($this->registration());

        $this->get('/attestation/'.$registration->certificate_number)->assertOk()->assertSee('Attestation authentique')->assertSee('Awa Ndiaye');
        $this->get('/attestation/ATT-2026-ZZZZZZ')->assertOk()->assertSee('Attestation introuvable');

        $this->get('/attestation/'.$registration->certificate_number.'/pdf')->assertForbidden();
        $this->get(Certificates::downloadUrl($registration))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_no_certificate_before_the_end_of_the_session(): void
    {
        $this->session->update(['starts_on' => today()->addDays(3), 'ends_on' => today()->addDays(4)]);
        $registration = $this->registration();

        $this->actingAs(User::factory()->create())->get('/admin/inscriptions/'.$registration->id.'/attestation')->assertNotFound();
        $this->post('/admin/sessions/'.$this->session->id.'/attestations')->assertStatus(422);
        $this->get('/admin/inscriptions/'.$registration->id)->assertOk()->assertDontSee('/attestation"', false);
    }
}
