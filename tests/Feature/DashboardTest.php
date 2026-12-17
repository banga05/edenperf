<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    public function test_dashboard_lists_unpaid_orders_reviews_to_check_and_cash_of_the_month(): void
    {
        $training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
        $registration = Registration::create([
            'training_id' => $training->id, 'name' => 'Awa Ndiaye', 'phone' => '770000000', 'participants' => 1, 'status' => 'confirme',
        ]);
        Order::create(['registration_id' => $registration->id, 'item_name' => $training->title, 'amount' => 30000, 'name' => 'Awa Ndiaye', 'phone' => '770000000', 'status' => 'en_attente']);
        Order::create(['item_name' => 'Modèle stock', 'amount' => 15000, 'name' => 'Moussa Diop', 'phone' => '771111111', 'status' => 'paye', 'paid_at' => now()]);
        Testimonial::create(['name' => 'Fatou Sow', 'quote' => 'Très bonne formation, merci.', 'rating' => 5, 'source' => 'client', 'is_published' => false]);

        $this->actingAs(User::factory()->create())->get('/admin')->assertOk()
            ->assertSee('Paiement en attente')->assertSee('Awa Ndiaye')
            ->assertSee('Avis à valider')->assertSee('Fatou Sow')
            ->assertSee('Encaissé')->assertSee('15'.html_entity_decode('&#8239;').'000', false)
            ->assertSee('1 paiement(s) en attente');

        // Commercial : commandes, pas de témoignages
        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->actingAs($commercial)->get('/admin')->assertOk()
            ->assertSee('Paiement en attente')->assertDontSee('Fatou Sow');
    }
}
