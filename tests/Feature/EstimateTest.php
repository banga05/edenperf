<?php

namespace Tests\Feature;

use App\Mail\EstimateMail;
use App\Models\Estimate;
use App\Models\QuoteRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\Estimates;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EstimateTest extends TestCase
{
    use RefreshDatabase;

    private QuoteRequest $quote;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Mail::fake();
        $this->quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Moussa Diop', 'company' => 'Boutique Awa', 'phone' => '770000000', 'email' => 'moussa@example.com', 'status' => 'nouveau']);
    }

    private function estimate(array $attrs = []): Estimate
    {
        return $this->quote->estimates()->create($attrs + [
            'title' => 'Site vitrine',
            'lines' => [['label' => 'Conception', 'qty' => 1, 'price' => 350000], ['label' => 'Hébergement (mois)', 'qty' => 12, 'price' => '5 000']],
            'valid_until' => today()->addDays(30),
        ]);
    }

    public function test_team_creates_and_emails_an_estimate_with_pdf(): void
    {
        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->actingAs($commercial)->get('/admin/demandes/'.$this->quote->id.'/devis/nouveau')->assertOk()->assertSee('Nouveau devis');

        $this->post('/admin/demandes/'.$this->quote->id.'/devis', [
            'title' => 'Site vitrine Boutique Awa',
            'lines' => [
                ['label' => 'Conception du site', 'detail' => '5 pages', 'qty' => '1', 'price' => '350 000'],
                ['label' => '', 'qty' => '1', 'price' => ''],
                ['label' => 'Formation', 'qty' => '1,5', 'price' => '20000'],
            ],
            'valid_until' => today()->addDays(30)->toDateString(),
        ])->assertRedirect();

        $estimate = Estimate::sole();
        $this->assertSame('DEV-'.now('Africa/Dakar')->format('Y').'-0001', $estimate->number);
        $this->assertCount(2, $estimate->lines);
        $this->assertSame(380000, $estimate->total);

        $pdf = $this->get('/admin/devis/'.$estimate->id.'/pdf');
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));

        $this->post('/admin/devis/'.$estimate->id.'/envoyer', ['channel' => 'email'])->assertRedirect();
        Mail::assertSent(EstimateMail::class, fn ($m) => $m->hasTo('moussa@example.com') && $m->kind === 'envoi' && count($m->attachments()) === 1);
        $this->assertSame('envoye', $estimate->fresh()->status);
        $this->assertSame('devis_envoye', $this->quote->fresh()->status);
        $this->assertSame(380000, $this->quote->fresh()->amount);
    }

    public function test_client_accepts_online_and_quote_is_won(): void
    {
        $estimate = $this->estimate();
        $admin = User::factory()->create();
        Estimates::markSent($estimate, 'test');

        $this->get('/devis/'.$estimate->number)->assertForbidden();
        $url = $estimate->publicUrl();
        $page = $this->get($url)->assertOk()->assertSee('410'.html_entity_decode('&#8239;').'000', false)->assertSee('J\'accepte le devis', false);
        $this->assertNotNull($estimate->fresh()->viewed_at);
        $this->get($estimate->pdfUrl())->assertOk()->assertHeader('content-type', 'application/pdf');

        preg_match('/action="([^"]+accepter[^"]*)"/', $page->getContent(), $m);
        $action = html_entity_decode($m[1]);
        $this->post($action, ['name' => 'Moussa Diop, gérant'])->assertSessionHasErrors('agree');
        $this->post($action, ['name' => 'Moussa Diop, gérant', 'agree' => '1'])->assertRedirect();

        $estimate->refresh();
        $this->assertSame('accepte', $estimate->status);
        $this->assertSame('Moussa Diop, gérant', $estimate->accepted_name);
        $this->assertSame('gagne', $this->quote->fresh()->status);
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->where('data->kind', 'estimate.accepted')->count());
        Mail::assertSent(EstimateMail::class, fn ($m) => $m->kind === 'accepte');

        // Plus modifiable une fois accepté
        $this->actingAs($admin)->get('/admin/devis/'.$estimate->id.'/modifier')->assertForbidden();
    }

    public function test_client_refuses_and_drafts_or_expired_estimates_cannot_be_answered(): void
    {
        $draft = $this->estimate();
        $this->get($draft->publicUrl())->assertNotFound();

        $estimate = $this->estimate();
        Estimates::markSent($estimate, 'test');
        $page = $this->get($estimate->publicUrl());
        preg_match('/action="([^"]+refuser[^"]*)"/', $page->getContent(), $m);
        $this->post(html_entity_decode($m[1]), ['reason' => 'Budget trop élevé'])->assertRedirect();
        $this->assertSame('refuse', $estimate->fresh()->status);
        $this->assertSame('devis_envoye', $this->quote->fresh()->status);

        $expired = $this->estimate();
        Estimates::markSent($expired, 'test');
        $expired->forceFill(['valid_until' => today()->subDay()])->save();
        $this->get($expired->publicUrl())->assertOk()->assertSee('plus valable')->assertDontSee('J\'accepte le devis', false);
    }
}
