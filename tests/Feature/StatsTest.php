<?php

namespace Tests\Feature;

use App\Models\QuoteRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    private function quote(array $attributes = []): QuoteRequest
    {
        return QuoteRequest::create([
            'pole' => 'sites-web', 'name' => 'Awa Ndiaye', 'phone' => '+221770000000',
            'source_url' => 'https://edenperf.com/contact', ...$attributes,
        ]);
    }

    public function test_stats_page_shows_revenue_conversion_and_sources(): void
    {
        $admin = User::factory()->create();
        $this->quote(['status' => 'gagne', 'amount' => 450000]);
        $this->quote(['status' => 'perdu']);
        $this->quote(['status' => 'devis_envoye', 'amount' => 200000]);
        $this->quote();

        $this->actingAs($admin)->get('/admin/statistiques')->assertOk()
            ->assertSee('Statistiques commerciales')
            ->assertSee("450\u{202F}000\u{00A0}F\u{00A0}CFA", false)
            ->assertSee("200\u{202F}000\u{00A0}F\u{00A0}CFA", false)
            ->assertSee('50 %')
            ->assertSee('Page Contact');

        $this->actingAs($admin)->get('/admin/statistiques?periode=30j')->assertOk()->assertSee('Par semaine');
    }

    public function test_amount_is_saved_from_the_quote_page_and_logged(): void
    {
        $admin = User::factory()->create();
        $quote = $this->quote();

        $this->actingAs($admin)->patch("/admin/demandes/{$quote->id}/montant", ['amount' => '1 250 000'])->assertSessionHasNoErrors();
        $this->assertSame(1250000, $quote->fresh()->amount);
        $this->assertTrue($quote->activities()->where('body', 'like', 'Montant du devis%')->exists());

        $this->actingAs($admin)->patch("/admin/demandes/{$quote->id}/montant", ['amount' => ''])->assertSessionHasNoErrors();
        $this->assertNull($quote->fresh()->amount);
    }

    public function test_stats_require_quote_or_registration_rights(): void
    {
        $redacteur = User::factory()->create(['role_id' => Role::where('slug', 'redacteur')->value('id')]);
        $this->actingAs($redacteur)->get('/admin/statistiques')->assertForbidden();

        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->actingAs($commercial)->get('/admin/statistiques')->assertOk()->assertDontSee('Inscriptions de la période');
    }
}
