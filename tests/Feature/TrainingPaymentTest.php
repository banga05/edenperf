<?php

namespace Tests\Feature;

use App\Mail\OrderMail;
use App\Mail\RegistrationConfirmation;
use App\Models\Order;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrainingPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Training $training;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Mail::fake();
        config(['services.paytech.key' => null, 'services.paytech.secret' => null]);
        $this->training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
    }

    private function newSession(?int $price = 75000): TrainingSession
    {
        return $this->training->sessions()->create([
            'starts_on' => today()->addDays(10), 'ends_on' => today()->addDays(17), 'format' => 'presentiel',
            'seats' => 5, 'price' => $price, 'is_open' => true,
        ]);
    }

    private function register(TrainingSession $session, int $participants = 1)
    {
        return $this->post("/formations/{$this->training->slug}/inscription", [
            'training_session_id' => $session->id, 'name' => 'Aminata Ba', 'phone' => '76 333 44 55',
            'email' => 'aminata@example.com', 'participants' => $participants, 'consent' => '1',
        ]);
    }

    public function test_priced_registration_leads_to_payment_page(): void
    {
        Setting::put('payment_wave', '78 383 91 62');
        $session = $this->newSession();

        $response = $this->register($session, 2);
        $order = Order::sole();
        $response->assertRedirect($order->publicUrl());

        $this->assertSame(150000, $order->amount);
        $this->assertFalse($order->is_deposit);
        $this->assertSame(Registration::sole()->id, $order->registration_id);
        $this->get($order->publicUrl())->assertOk()->assertSee('Inscription enregistrée')->assertSee('78 383 91 62');
        Mail::assertSent(RegistrationConfirmation::class, fn ($m) => $m->hasTo('aminata@example.com'));
    }

    public function test_deposit_setting_and_payment_confirms_the_place(): void
    {
        Setting::put('training_deposit_percent', '30');
        $session = $this->newSession();
        $this->register($session);
        $order = Order::sole();
        $this->assertSame(22500, $order->amount);
        $this->assertTrue($order->is_deposit);
        $this->assertSame(75000, $order->total_amount);

        // Le responsable formations encaisse sans avoir accès aux ventes de modèles
        $formateur = User::factory()->create(['role_id' => Role::where('slug', 'formation')->value('id')]);
        $this->actingAs($formateur)->get('/admin/commandes')->assertForbidden();
        $this->post('/admin/commandes/'.$order->id.'/paye', ['payment_method' => 'orange_money'])->assertRedirect();

        $registration = Registration::sole();
        $this->assertSame('confirme', $registration->status);
        $this->assertTrue($registration->activities()->where('body', 'like', 'Acompte reçu%')->exists());
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'payee' && $m->order->isTraining() && $m->hasTo('aminata@example.com'));

        // Solde demandé depuis la fiche puis payé → inscription payée
        $this->post('/admin/inscriptions/'.$registration->id.'/paiement', ['amount' => '52 500'])->assertRedirect();
        $balance = Order::where('status', 'en_attente')->sole();
        $this->assertSame(52500, $balance->amount);
        $this->post('/admin/commandes/'.$balance->id.'/paye', ['payment_method' => 'wave'])->assertRedirect();
        $this->assertSame('paye', $registration->fresh()->status);
        $this->get('/admin/inscriptions/'.$registration->id)->assertOk()->assertSee('Acompte reçu');
    }

    public function test_on_quote_training_needs_an_amount_and_waitlist_gets_no_link(): void
    {
        $session = $this->newSession(null);
        $this->training->update(['price' => null]);
        $this->register($session)->assertRedirect(route('thanks'));
        $this->assertSame(0, Order::count());

        $admin = User::factory()->create();
        $registration = Registration::sole();
        $this->actingAs($admin)->post('/admin/inscriptions/'.$registration->id.'/paiement', [])->assertSessionHasErrors('amount');
        $this->post('/admin/inscriptions/'.$registration->id.'/paiement', ['amount' => '40000'])->assertSessionHasNoErrors();
        $this->assertSame(40000, Order::sole()->amount);
        $this->assertFalse(Order::sole()->is_deposit);

        // Inscription supprimée : son lien non payé disparaît aussi
        $this->delete('/admin/inscriptions/'.$registration->id)->assertRedirect(route('admin.registrations.index'));
        $this->assertSame(0, Registration::count());
        $this->assertSame(0, Order::count());

        // Session complète : liste d'attente, pas de lien
        $full = $this->newSession();
        $full->update(['seats' => 1]);
        $this->post('/logout');
        $this->register($full, 2)->assertRedirect(route('thanks'));
        $this->assertSame(0, Order::count());
    }
}
