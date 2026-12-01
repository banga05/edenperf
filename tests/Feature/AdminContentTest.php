<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PageContentController;
use App\Models\Faq;
use App\Models\Pole;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_pole_and_page_screens_render(): void
    {
        $this->get('/admin/poles')->assertOk()->assertSee('Sites & applications web');
        $this->get('/admin/poles/create')->assertOk();
        $this->get('/admin/poles/'.Pole::first()->id.'/edit')->assertOk();
        $this->get('/admin/pages')->assertOk();
        foreach (array_keys(PageContentController::PAGES) as $page) {
            $this->get("/admin/pages/{$page}")->assertOk();
        }
        $this->get('/admin/pages/inconnue')->assertNotFound();
    }

    public function test_a_new_pole_can_be_created_with_its_own_quote_form(): void
    {
        Storage::fake('public');
        Mail::fake();

        $this->post('/admin/poles', [
            'name' => 'Maintenance informatique',
            'short' => 'Maintenance',
            'slug' => '',
            'icon' => 'wrench',
            'color' => 'orange',
            'excerpt' => 'Entretien et dépannage de vos ordinateurs et réseaux.',
            'headline' => 'Un parc informatique qui ne vous lâche jamais',
            'tagline' => 'Contrats de maintenance et dépannage rapide à Dakar.',
            'image_file' => UploadedFile::fake()->image('atelier.jpg', 1200, 800),
            'offers' => [['icon' => 'wrench', 'title' => 'Dépannage', 'text' => 'Intervention rapide.'], ['icon' => 'check', 'title' => '', 'text' => 'ignoré']],
            'process' => [['title' => 'Diagnostic', 'text' => 'Gratuit.']],
            'form' => [
                ['name' => '', 'label' => 'Nombre de postes', 'type' => 'number', 'required' => '1'],
                ['name' => '', 'label' => 'Type de besoin', 'type' => 'select', 'required' => '0', 'options_text' => "Dépannage\nContrat annuel"],
            ],
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $pole = Pole::where('slug', 'maintenance-informatique')->sole();
        $this->assertSame('maintenance', $pole->key);
        $this->assertCount(1, $pole->offers);
        $this->assertSame('nombre_de_postes', $pole->form[0]['name']);
        $this->assertSame(['depannage' => 'Dépannage', 'contrat_annuel' => 'Contrat annuel'], Pole::optionsMap($pole->form[1]['options']));
        Storage::disk('public')->assertExists($pole->image);

        // Visible sur le site : page, menu, accueil, sitemap
        $this->get('/maintenance-informatique')->assertOk()->assertSee('Un parc informatique qui ne vous lâche jamais')->assertSee('Nombre de postes');
        $this->get('/')->assertSee('Maintenance informatique');
        $this->get('/sitemap.xml')->assertSee('/maintenance-informatique');

        // Son formulaire de devis fonctionne, avec ses propres questions
        $this->post('/demande-de-devis', ['pole' => 'maintenance', 'name' => 'Ibou', 'phone' => '770000000', 'consent' => '1', 'details' => ['type_de_besoin' => 'depannage']])
            ->assertSessionHasErrors('details.nombre_de_postes');
        $this->post('/demande-de-devis', ['pole' => 'maintenance', 'name' => 'Ibou', 'phone' => '770000000', 'consent' => '1', 'details' => ['nombre_de_postes' => 12, 'type_de_besoin' => 'depannage']])
            ->assertRedirect(route('thanks'));
        $this->assertSame(['Nombre de postes' => '12', 'Type de besoin' => 'Dépannage'], QuoteRequest::sole()->readableDetails());
    }

    public function test_existing_pole_can_be_edited_and_hidden(): void
    {
        $pole = Pole::where('key', 'formations')->sole();
        $payload = [
            'name' => $pole->name, 'short' => $pole->short, 'slug' => 'formation-pro', 'icon' => $pole->icon, 'color' => $pole->color,
            'excerpt' => $pole->excerpt, 'headline' => 'Nouveau grand titre des formations', 'tagline' => $pole->tagline,
            'offers' => $pole->offers, 'process' => $pole->process,
            'form' => collect($pole->form)->map(fn ($f) => $f + ['options_text' => implode("\n", Pole::optionsMap($f['options'] ?? []))])->all(),
            'is_published' => '1',
        ];

        $this->put("/admin/poles/{$pole->id}", $payload)->assertSessionHasNoErrors();
        $this->get('/formations-informatiques')->assertNotFound();
        $this->get('/formation-pro')->assertOk()->assertSee('Nouveau grand titre des formations');
        $this->assertSame(Pole::optionsMap($pole->form[0]['options']), Pole::optionsMap($pole->fresh()->form[0]['options']), 'choix conservés, dans le même ordre');
        $this->assertSame(['pack_office', 'excel_dashboards', 'algo_prog', 'web', 'bdd', 'autre'], array_keys(Pole::optionsMap($pole->fresh()->form[0]['options'])));

        $this->put("/admin/poles/{$pole->id}", ['is_published' => '0'] + $payload)->assertSessionHasNoErrors();
        $this->get('/formation-pro')->assertNotFound();
        $this->get('/')->assertDontSee('Nouveau grand titre des formations');
    }

    public function test_reserved_addresses_are_refused(): void
    {
        $this->post('/admin/poles', ['name' => 'Contact', 'short' => 'Contact', 'slug' => 'contact', 'icon' => 'mail', 'color' => 'blue', 'excerpt' => 'x', 'headline' => 'x', 'tagline' => 'x'])
            ->assertSessionHasErrors('slug');
    }

    public function test_deleting_a_pole_keeps_quotes_and_hides_its_faqs(): void
    {
        $pole = Pole::where('key', 'dashboards')->sole();
        QuoteRequest::create(['pole' => 'dashboards', 'name' => 'A', 'phone' => '770000000']);

        $this->delete("/admin/poles/{$pole->id}")->assertRedirect(route('admin.poles.index'));

        $this->assertModelMissing($pole);
        $this->assertSame(1, QuoteRequest::count());
        $this->assertSame(0, Faq::where('pole', 'dashboards')->count());
        $this->get('/dashboards-excel-pme')->assertNotFound();
    }

    public function test_home_page_texts_and_clients_are_editable(): void
    {
        Storage::fake('public');
        $home = Setting::get('home');
        $home['hero_title'] = 'Votre partenaire numérique à Dakar';
        $home['hero_highlight'] = 'numérique';
        $home['why_items'] = [['icon' => 'bolt', 'title' => 'Réactivité', 'text' => 'Réponse rapide.']];

        $this->put('/admin/pages/accueil', $home)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<span class="text-gradient">numérique</span>', false)->assertSee('Réactivité');

        $this->put('/admin/pages/clients', ['clients' => [
            ['name' => 'Nouveau client', 'logo' => '', 'logo_file' => UploadedFile::fake()->image('logo.png', 200, 200)],
        ]])->assertSessionHasNoErrors();
        $this->assertSame('Nouveau client', Setting::get('clients')[0]['name']);
        $this->get('/')->assertSee('Nouveau client');
    }

    public function test_home_audience_cards_and_hero_photos_are_editable(): void
    {
        Storage::fake('public');

        // Valeurs par défaut : photos et cartes « Pour qui ? » affichées
        $this->get('/')->assertOk()->assertSee('images/photos/accueil-reunion.jpg')
            ->assertSee('Commerçants &amp; boutiques', false)->assertSee('pour-formation.jpg');

        $home = Setting::get('home');
        $home['audience_items'] = [
            ['image' => 'images/photos/pour-commercants.jpg', 'title' => 'Pharmacies', 'text' => 'Stocks et ventes.', 'pole' => 'dashboards'],
            ['image' => '../../.env', 'title' => 'Écoles', 'text' => 'Gestion scolaire.', 'pole' => 'web', 'image_file' => UploadedFile::fake()->image('ecole.jpg', 800, 1000)],
            ['title' => '', 'text' => 'Carte vide ignorée'],
        ];
        $home['hero_image_file'] = UploadedFile::fake()->image('equipe.jpg', 1200, 900);
        unset($home['hero_image'], $home['hero_image_2']);

        $this->put('/admin/pages/accueil', $home)->assertSessionHasNoErrors();

        $saved = Setting::get('home');
        $this->assertCount(2, $saved['audience_items']);
        $this->assertSame('images/photos/pour-commercants.jpg', $saved['audience_items'][0]['image']);
        $this->assertStringStartsWith('pages/', $saved['audience_items'][1]['image']); // chemin saisi ignoré, photo envoyée gardée
        $this->assertStringStartsWith('pages/', $saved['hero_image']);
        $this->assertSame('images/photos/accueil-entrepreneuse.jpg', $saved['hero_image_2']);
        Storage::disk('public')->assertExists($saved['hero_image']);

        $this->get('/')->assertSee('Pharmacies')->assertSee('Écoles');

        // Titre vide : section masquée
        $home = Setting::get('home');
        $home['audience_title'] = '';
        $this->put('/admin/pages/accueil', $home)->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Pharmacies');
    }

    public function test_legal_page_markdown_uses_company_settings(): void
    {
        $this->put('/admin/pages/mentions-legales', ['body' => "## Éditeur\n\n{raison_sociale}, NINEA {ninea}."])->assertSessionHasNoErrors();
        $this->get('/mentions-legales')->assertSee('Eden Performances SARL, NINEA 008722911.');
    }
}
