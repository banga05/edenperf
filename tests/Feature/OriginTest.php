<?php

namespace Tests\Feature;

use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\Origin;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class OriginTest extends TestCase
{
    use RefreshDatabase;

    private function detect(string $url, ?string $referer = null): ?array
    {
        $request = Request::create($url, 'GET', server: array_filter(['HTTP_REFERER' => $referer, 'HTTP_HOST' => 'edenperf.com']));

        return Origin::detect($request);
    }

    public function test_sources_are_recognised(): void
    {
        $this->assertSame('google', $this->detect('/creation-sites-web', 'https://www.google.com/')['origin']);
        $this->assertSame('Recherche Google', $this->detect('/', 'https://www.google.sn/')['origin_detail']);
        $this->assertSame('facebook', $this->detect('/', 'https://l.facebook.com/')['origin']);
        $this->assertSame('facebook', $this->detect('/?fbclid=abc', 'https://m.facebook.com/')['origin']);
        $this->assertSame('instagram', $this->detect('/', 'https://l.instagram.com/')['origin']);
        $this->assertSame('linkedin', $this->detect('/', 'https://www.linkedin.com/feed/')['origin']);
        $this->assertSame('email', $this->detect('/', 'https://mail.google.com/')['origin']);
        $this->assertSame('moteur', $this->detect('/', 'https://www.bing.com/')['origin']);
        $this->assertSame(['origin' => 'site', 'origin_detail' => 'exemple.sn', 'landing_url' => '/contact'], $this->detect('/contact', 'https://www.exemple.sn/page'));
        $this->assertSame('direct', $this->detect('/')['origin']);
        $this->assertNull($this->detect('/contact', 'https://edenperf.com/'));

        $utm = $this->detect('/?utm_source=whatsapp&utm_medium=statut&utm_campaign=promo-excel');
        $this->assertSame('whatsapp', $utm['origin']);
        $this->assertSame('Campagne « promo-excel » (whatsapp / statut)', $utm['origin_detail']);
        $this->assertSame('campagne', $this->detect('/?utm_source=affiche')['origin']);
    }

    public function test_origin_is_saved_with_the_quote_and_shown_in_admin(): void
    {
        $this->withoutVite();
        $this->seed(ContentSeeder::class);

        $this->get('/creation-sites-web', ['Referer' => 'https://www.google.com/'])->assertOk();
        $this->get('/contact')->assertOk(); // page interne : l'origine Google est gardée
        $this->post('/demande-de-devis', ['pole' => 'dashboards', 'name' => 'Awa Diop', 'phone' => '77 123 45 67', 'details' => ['domains' => ['ventes'], 'current_tools' => 'excel'], 'consent' => '1'])->assertRedirect();

        $quote = QuoteRequest::latest('id')->first();
        $this->assertSame('google', $quote->origin);
        $this->assertSame('/creation-sites-web', $quote->landing_url);

        $admin = User::factory()->create();
        $this->actingAs($admin)->get("/admin/demandes/{$quote->id}")->assertOk()->assertSee('Venu par')->assertSee('Recherche Google');
        $this->actingAs($admin)->get('/admin/statistiques')->assertOk()->assertSee("D'où viennent les prospects")->assertSee('Google');
    }

    public function test_a_later_direct_visit_does_not_erase_a_known_source(): void
    {
        $this->withoutVite();
        $this->seed(ContentSeeder::class);

        $this->get('/', ['Referer' => 'https://l.facebook.com/'])->assertOk();
        $this->get('/contact')->assertOk();
        $this->flushHeaders()->get('/')->assertOk();

        $this->assertSame('facebook', session(Origin::SESSION_KEY)['origin']);
    }
}
