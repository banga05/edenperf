<?php

namespace Tests\Feature;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\QuoteRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\Invoices;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private QuoteRequest $quote;

    private User $commercial;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Mail::fake();
        $this->quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Moussa Diop', 'company' => 'Boutique Awa', 'phone' => '770000000', 'email' => 'moussa@example.com', 'status' => 'gagne']);
        $this->commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
    }

    private function draft(array $attrs = []): Invoice
    {
        $invoice = (new Invoice($attrs + ['title' => 'Site vitrine', 'lines' => [['label' => 'Conception', 'qty' => 1, 'price' => 300000]]]))->fillClientFrom($this->quote);
        $this->quote->invoices()->save($invoice);

        return $invoice;
    }

    public function test_draft_gets_a_number_only_when_sent_by_email_with_pdf(): void
    {
        $this->actingAs($this->commercial)->get('/admin/demandes/'.$this->quote->id.'/factures/nouvelle')->assertOk()->assertSee('Nouvelle facture');
        $this->post('/admin/demandes/'.$this->quote->id.'/factures', [
            'title' => 'Site vitrine Boutique Awa',
            'lines' => [['label' => 'Conception', 'qty' => '1', 'price' => '300 000'], ['label' => 'Formation', 'qty' => '2', 'price' => '25000']],
        ])->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertNull($invoice->number);
        $this->assertSame('brouillon', $invoice->status);
        $this->assertSame(350000, $invoice->total);
        $this->assertSame('Boutique Awa', $invoice->client_company);

        $this->get('/admin/factures/'.$invoice->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post('/admin/factures/'.$invoice->id.'/envoyer', ['channel' => 'email'])->assertRedirect()->assertSessionHas('success');
        $invoice->refresh();
        $this->assertSame('FAC-'.now('Africa/Dakar')->format('Y').'-0001', $invoice->number);
        $this->assertSame('emise', $invoice->status);
        $this->assertNotNull($invoice->issued_on);
        $this->assertSame(today('Africa/Dakar')->addDays(15)->toDateString(), $invoice->due_on->toDateString());
        Mail::assertSent(InvoiceMail::class, fn ($m) => $m->hasTo('moussa@example.com') && count($m->attachments()) === 1);

        // Émise : plus modifiable ni supprimable
        $this->get('/admin/factures/'.$invoice->id.'/modifier')->assertForbidden();
        $this->delete('/admin/factures/'.$invoice->id)->assertForbidden();
    }

    public function test_numbering_is_continuous_and_skips_deleted_drafts(): void
    {
        $a = $this->draft();
        $b = $this->draft();
        $c = $this->draft();
        $this->actingAs($this->commercial)->delete('/admin/factures/'.$b->id)->assertRedirect();
        Invoices::issue($c);
        Invoices::issue($a);
        $year = now('Africa/Dakar')->format('Y');
        $this->assertSame("FAC-{$year}-0001", $c->fresh()->number);
        $this->assertSame("FAC-{$year}-0002", $a->fresh()->number);
    }

    public function test_partial_then_full_payment_marks_invoice_paid(): void
    {
        $invoice = $this->draft();
        Invoices::issue($invoice);
        $this->actingAs($this->commercial);

        $this->post('/admin/factures/'.$invoice->id.'/paiements', ['amount' => '100 000', 'paid_on' => today()->toDateString(), 'method' => 'wave'])->assertSessionHasNoErrors();
        $invoice->refresh();
        $this->assertSame(100000, $invoice->paid_amount);
        $this->assertSame('emise', $invoice->status);
        $this->assertSame('Payée en partie', $invoice->statusLabel());

        // Plus que le reste à payer : refusé
        $this->post('/admin/factures/'.$invoice->id.'/paiements', ['amount' => '250000', 'paid_on' => today()->toDateString(), 'method' => 'wave'])->assertSessionHasErrors('amount');

        $this->post('/admin/factures/'.$invoice->id.'/paiements', ['amount' => '200000', 'paid_on' => today()->toDateString(), 'method' => 'especes']);
        $invoice->refresh();
        $this->assertSame('payee', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertStringContainsString('facture soldée', $this->quote->activities()->latest('id')->value('body'));

        // Retirer un paiement (erreur de saisie) : la facture repasse à payer
        $this->delete('/admin/factures/paiements/'.InvoicePayment::latest('id')->value('id'))->assertRedirect();
        $this->assertSame('emise', $invoice->fresh()->status);
        $this->assertSame(100000, $invoice->fresh()->paid_amount);
    }

    public function test_overdue_invoices_show_in_list_and_can_be_reminded(): void
    {
        $invoice = $this->draft();
        Invoices::issue($invoice);
        $invoice->forceFill(['due_on' => today()->subDays(3), 'sent_at' => now()])->save();
        $this->assertTrue($invoice->fresh()->isOverdue());

        $this->actingAs($this->commercial)->get('/admin/factures?statut=en_retard')->assertOk()->assertSee($invoice->number)->assertSee('En retard');
        $this->post('/admin/factures/'.$invoice->id.'/envoyer', ['channel' => 'relance'])->assertSessionHas('success');
        Mail::assertSent(InvoiceMail::class, fn ($m) => $m->kind === 'relance');

        // Les e-mails se génèrent sans erreur (envoi, rappel, acquittée)
        $this->assertStringContainsString('pas encore entièrement réglée', (new InvoiceMail($invoice->fresh(), 'relance'))->render());
        $this->assertStringContainsString($invoice->number, (new InvoiceMail($invoice->fresh(), 'envoi'))->render());
    }

    public function test_cancel_keeps_the_number(): void
    {
        $invoice = $this->draft();
        Invoices::issue($invoice);
        $this->actingAs($this->commercial)->post('/admin/factures/'.$invoice->id.'/annuler', ['reason' => 'Erreur de montant'])->assertRedirect();
        $invoice->refresh();
        $this->assertSame('annulee', $invoice->status);
        $this->assertNotNull($invoice->number);
        $this->post('/admin/factures/'.$invoice->id.'/paiements', ['amount' => '1000', 'paid_on' => today()->toDateString(), 'method' => 'wave'])->assertStatus(422);
    }

    public function test_invoice_from_accepted_estimate_deposit_then_balance(): void
    {
        $estimate = $this->quote->estimates()->create(['title' => 'Site vitrine', 'lines' => [['label' => 'Conception', 'qty' => 1, 'price' => 500000]]]);
        $estimate->forceFill(['status' => 'accepte', 'accepted_at' => now(), 'accepted_name' => 'Moussa'])->save();
        $this->actingAs($this->commercial);

        $this->get('/admin/demandes/'.$this->quote->id)->assertSee('Facturer le total')->assertSee('Facture d\'acompte 50 %', false);
        $this->get('/admin/demandes/'.$this->quote->id.'/factures/nouvelle?devis='.$estimate->id.'&part=acompte')
            ->assertOk()->assertSee('Acompte de 50 % — devis '.$estimate->number, false)->assertSee('value="250000"', false);

        $this->post('/admin/demandes/'.$this->quote->id.'/factures', [
            'estimate_id' => $estimate->id, 'title' => 'Acompte',
            'lines' => [['label' => 'Acompte de 50 %', 'qty' => '1', 'price' => '250000']],
        ]);
        $this->assertSame($estimate->id, Invoice::sole()->estimate_id);
        $this->assertSame(250000, $estimate->invoicedAmount());

        $this->get('/admin/demandes/'.$this->quote->id)->assertSee('Facturer le solde');
        $this->get('/admin/demandes/'.$this->quote->id.'/factures/nouvelle?devis='.$estimate->id.'&part=solde')->assertSee('value="250000"', false);
    }

    public function test_client_pdf_link_is_signed_and_drafts_are_hidden(): void
    {
        $draft = $this->draft();
        $invoice = $this->draft();
        Invoices::issue($invoice);
        $invoice->refresh();
        $this->get('/facture/'.$invoice->number.'/pdf')->assertForbidden();
        $this->get($invoice->pdfUrl())->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertNull($draft->fresh()->number);
    }

    public function test_visitor_without_permission_cannot_see_invoices(): void
    {
        $role = Role::create(['name' => 'Formateur', 'slug' => 'formateur', 'color' => 'slate']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user)->get('/admin/factures')->assertForbidden();
    }
}
