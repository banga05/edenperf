<?php

namespace Tests\Feature;

use App\Mail\OrderMail;
use App\Models\Download;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();
        config(['services.paytech.key' => null, 'services.paytech.secret' => null]);
    }

    private function paidModel(): Download
    {
        Storage::disk('local')->put('modeles/stock.xlsx', 'contenu excel');

        return Download::create([
            'title' => 'Gestion de stock complète', 'slug' => 'gestion-stock-complete', 'pole' => 'dashboards', 'price' => 15000,
            'summary' => 'Entrées, sorties, alertes.', 'file_path' => 'modeles/stock.xlsx', 'file_name' => 'stock.xlsx',
            'file_size' => 50000, 'is_published' => true,
        ]);
    }

    private function order(): Order
    {
        $this->post('/modeles-gratuits/gestion-stock-complete/commander', [
            'name' => 'Moussa Diop', 'phone' => '77 111 22 33', 'email' => 'moussa@example.com', 'consent' => '1',
        ])->assertRedirect();

        return Order::sole();
    }

    public function test_paid_model_shows_price_and_order_form(): void
    {
        $this->paidModel();

        $this->get('/modeles-gratuits')->assertOk()->assertSee(QuoteRequest::money(15000));
        $this->get('/modeles-gratuits/gestion-stock-complete')->assertOk()
            ->assertSee('Acheter le modèle')->assertSee('/modeles-gratuits/gestion-stock-complete/commander')
            ->assertDontSee('Télécharger gratuitement');
    }

    public function test_free_form_never_delivers_a_paid_model(): void
    {
        $this->paidModel();

        $this->post('/modeles-gratuits/gestion-stock-complete', [
            'name' => 'Pirate', 'phone' => '77 000 00 00', 'email' => 'p@example.com', 'consent' => '1',
        ])->assertRedirect('/modeles-gratuits/gestion-stock-complete#telecharger');

        $this->assertSame(0, QuoteRequest::count());
        $this->assertSame(0, Order::count());
    }

    public function test_manual_payment_flow(): void
    {
        Setting::put('payment_wave', '78 383 91 62');
        $this->paidModel();
        $order = $this->order();

        $this->assertSame('en_attente', $order->status);
        $this->assertSame(15000, $order->amount);
        $this->assertMatchesRegularExpression('/^EP-\d{6}-[A-Z2-9]{5}$/', $order->reference);
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'recue' && $m->hasTo('moussa@example.com'));
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'equipe');

        // Page de suivi : signée, numéro Wave affiché, pas de fichier
        $this->get('/commande/'.$order->reference)->assertForbidden();
        $this->get($order->publicUrl())->assertOk()->assertSee('78 383 91 62')->assertDontSee('Télécharger le modèle');
        $this->assertNull($order->fileUrl());

        // Le commercial confirme le paiement → fichier envoyé
        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->actingAs($commercial)->get('/admin/commandes')->assertOk()->assertSee($order->reference);
        $this->post('/admin/commandes/'.$order->id.'/paye', ['payment_method' => 'wave', 'note' => 'Transaction 123'])->assertRedirect();

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('wave', $order->payment_method);
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'payee' && $m->hasTo('moussa@example.com'));

        // Le fichier se télécharge par le lien signé
        $this->get($order->fileUrl())->assertOk()->assertDownload('stock.xlsx');
        $this->assertNotNull($order->fresh()->downloaded_at);

        // Une 2e confirmation ne renvoie rien
        $this->post('/admin/commandes/'.$order->id.'/paye', ['payment_method' => 'wave'])->assertStatus(422);
    }

    public function test_file_link_requires_payment_and_signature(): void
    {
        $this->paidModel();
        $order = $this->order();

        $this->get('/commande/'.$order->reference.'/fichier')->assertForbidden();
        $this->get(URL::temporarySignedRoute('orders.file', now()->addDay(), ['order' => $order->reference]))->assertNotFound();
    }

    public function test_paytech_redirect_and_ipn(): void
    {
        config(['services.paytech.key' => 'cle-test', 'services.paytech.secret' => 'secret-test', 'services.paytech.env' => 'prod']);
        Http::fake(['paytech.sn/api/payment/request-payment' => Http::response(['success' => 1, 'token' => 'tok123'])]);
        $this->paidModel();

        $this->post('/modeles-gratuits/gestion-stock-complete/commander', [
            'name' => 'Moussa Diop', 'phone' => '77 111 22 33', 'email' => 'moussa@example.com', 'consent' => '1',
        ])->assertRedirect('https://paytech.sn/payment/checkout/tok123');
        $order = Order::sole();
        $this->assertSame('tok123', $order->provider_token);
        Http::assertSent(fn ($r) => $r['ref_command'] === $order->reference && $r['item_price'] == 15000 && $r['env'] === 'prod' && $r->hasHeader('API_KEY', 'cle-test'));

        $ipn = ['type_event' => 'sale_complete', 'ref_command' => $order->reference, 'item_price' => '15000', 'payment_method' => 'Wave'];

        // Fausse signature : refusée
        $this->post('/paiement/paytech/ipn', $ipn + ['api_key_sha256' => 'x', 'api_secret_sha256' => 'y'])->assertForbidden();
        // Montant trop faible : refusé
        $this->post('/paiement/paytech/ipn', ['item_price' => '100'] + $ipn + ['api_key_sha256' => hash('sha256', 'cle-test'), 'api_secret_sha256' => hash('sha256', 'secret-test')])->assertStatus(422);
        $this->assertFalse($order->fresh()->isPaid());

        // Bonne signature : payée, méthode reconnue, fichier envoyé
        $this->post('/paiement/paytech/ipn', $ipn + ['api_key_sha256' => hash('sha256', 'cle-test'), 'api_secret_sha256' => hash('sha256', 'secret-test')])->assertOk();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('wave', $order->payment_method);
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'payee');

        // Notification répétée : sans effet
        $this->post('/paiement/paytech/ipn', $ipn + ['api_key_sha256' => hash('sha256', 'cle-test'), 'api_secret_sha256' => hash('sha256', 'secret-test')])->assertOk();
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'payee', 1);

        // Retour de PayTech avec des paramètres ajoutés : la page reste accessible
        $this->get($order->publicUrl().'&token=tok123')->assertOk()->assertSee('Télécharger le modèle');
    }

    public function test_orders_page_requires_permission(): void
    {
        $redacteur = User::factory()->create(['role_id' => Role::where('slug', 'redacteur')->value('id')]);
        $this->actingAs($redacteur)->get('/admin/commandes')->assertForbidden();
    }
}
