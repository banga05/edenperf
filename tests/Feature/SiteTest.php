<?php

namespace Tests\Feature;

use App\Mail\NewQuoteRequest;
use App\Models\Pole;
use App\Models\QuoteRequest;
use App\Support\Poles;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    public function test_public_pages_are_available(): void
    {
        foreach (['/', '/creation-sites-web', '/formations-informatiques', '/dashboards-excel-pme', '/realisations',
            '/realisations/restaurant-chez-sarah', '/contact', '/mentions-legales', '/politique-de-confidentialite',
            '/sitemap.xml', '/robots.txt'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_unpublished_pole_is_hidden(): void
    {
        Pole::where('key', 'formations')->update(['is_published' => false]);
        Poles::flush();

        $this->get('/formations-informatiques')->assertNotFound();
        $this->get('/')->assertDontSee('Je veux me former');
        $this->get('/sitemap.xml')->assertDontSee('formations-informatiques');
    }

    public function test_delivery_pole_is_removed(): void
    {
        $this->get('/livraison-courses-dakar')->assertNotFound();
        $this->get('/')->assertDontSee('Livraison');
    }

    public function test_quote_request_is_saved_and_alert_is_sent(): void
    {
        Mail::fake();

        $this->post('/demande-de-devis', [
            'pole' => 'dashboards',
            'name' => 'Awa Diop',
            'phone' => '77 123 45 67',
            'email' => 'awa@example.com',
            'details' => ['domains' => ['ventes', 'stocks'], 'current_tools' => 'excel'],
            'message' => 'Suivi de deux boutiques',
            'consent' => '1',
        ])->assertRedirect(route('thanks'));

        $quote = QuoteRequest::sole();
        $this->assertSame('nouveau', $quote->status);
        $this->assertSame(['ventes', 'stocks'], $quote->details['domains']);
        $this->assertSame('https://wa.me/221771234567', $quote->whatsappUrl());
        Mail::assertSent(NewQuoteRequest::class, fn ($m) => $m->hasTo('contact@edenperf.com'));
    }

    public function test_quote_request_validation_messages_are_in_french(): void
    {
        $this->from('/dashboards-excel-pme')->post('/demande-de-devis', ['pole' => 'dashboards'])
            ->assertRedirect('/dashboards-excel-pme')
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.', 'details.domains' => 'Merci de faire un choix.']);

        $this->assertDatabaseCount('quote_requests', 0);
    }

    public function test_hidden_pole_and_honeypot_are_rejected(): void
    {
        $payload = ['name' => 'X', 'phone' => '771234567', 'consent' => '1'];

        $this->post('/demande-de-devis', $payload + ['pole' => 'livraison'])->assertSessionHasErrors('pole');
        $this->post('/demande-de-devis', ['pole' => 'general', 'message' => 'spam', 'website' => 'http://spam'] + $payload)
            ->assertRedirect(route('thanks'));

        $this->assertDatabaseCount('quote_requests', 0);
    }

    public function test_contact_form_skips_pole_specific_fields(): void
    {
        Mail::fake();

        $this->post('/demande-de-devis', [
            'form' => 'contact', 'pole' => 'web', 'name' => 'Moussa', 'phone' => '+221 70 000 00 00',
            'message' => 'Bonjour, je veux un site.', 'consent' => '1',
        ])->assertRedirect(route('thanks'));

        $this->assertDatabaseHas('quote_requests', ['pole' => 'web', 'name' => 'Moussa']);
    }

    public function test_brand_is_added_to_title_only_when_it_fits(): void
    {
        $this->get('/contact')->assertSee('<title>Contact et demande de devis | Eden Performances</title>', false);

        $project = \App\Models\Project::create([
            'title' => 'Un très long titre de réalisation qui dépasse déjà largement la limite',
            'slug' => 'long-titre',
            'summary' => 'Résumé.',
            'is_published' => true,
        ]);

        $this->get('/realisations/'.$project->slug)
            ->assertSee('<title>'.e($project->title).'</title>', false);
    }

    public function test_project_uses_its_own_google_title_and_description(): void
    {
        $project = \App\Models\Project::create([
            'title' => 'Titre affiché sur la page du projet', 'slug' => 'projet-seo', 'summary' => 'Résumé de la carte.',
            'meta_title' => 'Titre court pour Google', 'meta_description' => 'Description pour Google.', 'is_published' => true,
        ]);

        $this->get('/realisations/'.$project->slug)
            ->assertSee('<title>Titre court pour Google | Eden Performances</title>', false)
            ->assertSee('content="Description pour Google."', false)
            ->assertSee('Titre affiché sur la page du projet');
    }
}
