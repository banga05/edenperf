<?php

namespace Tests\Feature;

use App\Mail\OrderMail;
use App\Models\Download;
use App\Models\Order;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\Training;
use App\Models\User;
use App\Support\Orders;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnpaidOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Storage::fake('local');
        Mail::fake();
        config(['services.paytech.key' => null, 'services.paytech.secret' => null]);
    }

    private function modelOrder(array $attributes = []): Order
    {
        Storage::disk('local')->put('modeles/stock.xlsx', 'x');
        $download = Download::create([
            'title' => 'Stock complet', 'slug' => 'stock-complet', 'price' => 10000, 'summary' => 'Résumé.',
            'file_path' => 'modeles/stock.xlsx', 'file_name' => 'stock.xlsx', 'is_published' => true,
        ]);

        return Order::create($attributes + [
            'download_id' => $download->id, 'item_name' => $download->title, 'amount' => 10000,
            'name' => 'Moussa Diop', 'phone' => '77 111 22 33', 'email' => 'moussa@example.com', 'status' => 'en_attente',
        ]);
    }

    public function test_reminder_after_delay_then_automatic_cancellation(): void
    {
        $admin = User::factory()->create();
        $order = $this->modelOrder();

        // Trop tôt : rien
        $this->artisan('eden:impayes')->assertSuccessful();
        Mail::assertNotSent(OrderMail::class, fn ($m) => $m->kind === 'rappel');

        // Après 24 h : un rappel, une seule fois
        $this->travel(25)->hours();
        $this->artisan('eden:impayes')->assertSuccessful();
        $this->artisan('eden:impayes')->assertSuccessful();
        Mail::assertSent(OrderMail::class, fn ($m) => $m->kind === 'rappel' && $m->hasTo('moussa@example.com'), 1);
        $this->assertNotNull($order->fresh()->reminded_at);
        $this->assertSame(1, $admin->fresh()->notifications()->where('data->kind', 'order.unpaid')->count());

        // Après 7 jours : annulée
        $this->travel(7)->days();
        $this->artisan('eden:impayes')->assertSuccessful();
        $this->assertSame('annule', $order->fresh()->status);
        $this->assertStringContainsString('automatiquement', $order->fresh()->notes);
    }

    public function test_settings_can_disable_both(): void
    {
        Setting::put('unpaid_reminder_hours', null);
        Setting::put('unpaid_cancel_days', null);
        $order = $this->modelOrder();

        $this->travel(30)->days();
        $this->artisan('eden:impayes')->assertSuccessful();
        $this->assertSame('en_attente', $order->fresh()->status);
        $this->assertNull($order->fresh()->reminded_at);
        Mail::assertNothingSent();
    }

    public function test_training_payment_reminder_is_logged_on_the_registration(): void
    {
        $training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
        $registration = Registration::create(['training_id' => $training->id, 'name' => 'Awa Ba', 'phone' => '770000000', 'participants' => 1, 'status' => 'nouveau']);
        $order = Orders::forRegistration($registration, 20000);

        $this->travel(2)->days();
        $this->artisan('eden:impayes')->assertSuccessful();

        // Pas d'e-mail : l'équipe est prévenue de relancer par WhatsApp
        Mail::assertNotSent(OrderMail::class, fn ($m) => $m->kind === 'rappel');
        $this->assertNotNull($order->fresh()->reminded_at);
        $this->assertTrue($registration->activities()->where('body', 'like', '%relancez par WhatsApp%')->exists());

        $this->travel(6)->days();
        $this->artisan('eden:impayes')->assertSuccessful();
        $this->assertSame('annule', $order->fresh()->status);
        $this->assertSame('nouveau', $registration->fresh()->status);
        $this->assertTrue($registration->activities()->where('body', 'like', 'Lien de paiement % annulé%')->exists());
    }
}
