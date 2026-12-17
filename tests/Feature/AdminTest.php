<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SettingController;
use App\Models\Faq;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->create(['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-solide']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $this->get('/admin/demandes')->assertRedirect('/admin/connexion');
        $this->get('/admin/connexion')->assertOk()->assertSee('Back-office');
    }

    public function test_login_with_wrong_password_fails_and_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/connexion', ['email' => 'admin@example.com', 'password' => 'faux'])
                ->assertSessionHasErrors(['email' => 'E-mail ou mot de passe incorrect.']);
        }
        $this->post('/admin/connexion', ['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-solide'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $this->post('/admin/connexion', ['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-solide'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/admin/deconnexion')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_all_admin_pages_render(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Awa Diop', 'phone' => '771234567', 'details' => ['project_type' => 'vitrine']]);
        $this->actingAs($this->admin);

        foreach ([
            '/admin', '/admin/demandes', '/admin/demandes?statut=nouveau&pole=web&q=Awa', "/admin/demandes/{$quote->id}",
            '/admin/realisations', '/admin/realisations/create', '/admin/realisations/'.Project::first()->slug.'/edit',
            '/admin/temoignages', '/admin/temoignages/create', '/admin/temoignages/'.Testimonial::first()->id.'/edit',
            '/admin/faq', '/admin/faq/create', '/admin/faq/'.Faq::first()->id.'/edit',
            '/admin/parametres', '/admin/mon-compte',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get("/admin/demandes/{$quote->id}")->assertSee('Site vitrine')->assertSee('https://wa.me/221771234567', false);
    }

    public function test_seo_page_lists_every_published_page_with_its_google_title(): void
    {
        $project = Project::first();
        $project->update(['meta_title' => 'Titre Google de la réalisation']);
        $this->actingAs($this->admin);

        $this->get('/admin/pages/referencement')->assertOk()
            ->assertSee('Toutes vos pages')
            ->assertSee('Titre Google de la réalisation')
            ->assertSee(route('admin.projects.edit', $project).'#google', false)
            ->assertSee('data-seo-live="title"', false);
    }

    public function test_quote_status_and_notes_can_be_updated_then_deleted(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Awa', 'phone' => '771234567']);
        $this->actingAs($this->admin);

        $this->patch("/admin/demandes/{$quote->id}", ['status' => 'devis_envoye'])
            ->assertSessionHasNoErrors();
        $this->assertSame('devis_envoye', $quote->fresh()->status);
        $this->assertSame('Statut : Nouveau → Devis envoyé.', $quote->activities()->first()->body);

        $this->patch("/admin/demandes/{$quote->id}", ['status' => 'inconnu'])->assertSessionHasErrors('status');

        $this->delete("/admin/demandes/{$quote->id}")->assertRedirect(route('admin.quotes.index'));
        $this->assertModelMissing($quote);
    }

    public function test_project_can_be_created_with_image_and_shown_on_site(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $this->post('/admin/realisations', [
            'title' => 'Boutique en ligne Test',
            'summary' => 'Une boutique en ligne pour un commerçant de Dakar.',
            'body' => "## Le besoin\n\nVendre en ligne.",
            'features_text' => "Catalogue\n- Paiement Wave",
            'tags_text' => 'E-commerce, Wave',
            'pole' => 'web',
            'is_published' => '1',
            'cover_file' => UploadedFile::fake()->image('capture.jpg', 1600, 900),
        ])->assertSessionHasNoErrors();

        $project = Project::where('slug', 'boutique-en-ligne-test')->sole();
        $this->assertSame(['Catalogue', 'Paiement Wave'], $project->features);
        $this->assertSame(['E-commerce', 'Wave'], $project->tags);
        Storage::disk('public')->assertExists($project->cover);

        $this->get('/realisations/boutique-en-ligne-test')->assertOk()->assertSee('Vendre en ligne.')->assertDontSee('Le système en images');
    }

    public function test_project_key_figures_and_gallery(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);
        $project = Project::first();
        $base = ['title' => $project->title, 'summary' => $project->summary, 'slug' => $project->slug, 'pole' => $project->pole, 'is_published' => '1'];

        $this->put("/admin/realisations/{$project->slug}", $base + [
            'stats' => [['value' => '400', 'label' => 'commandes par mois'], ['value' => '', 'label' => 'ligne incomplète ignorée']],
            'gallery' => [
                ['caption' => 'Écran cuisine', 'kind' => 'ordinateur', 'image_file' => UploadedFile::fake()->image('cuisine.png', 1600, 900)],
                ['caption' => 'Menu sur téléphone', 'kind' => 'telephone', 'image_file' => UploadedFile::fake()->image('menu.png', 390, 844)],
                ['caption' => 'Sans image : ignorée', 'kind' => 'ordinateur', 'image' => 'realisations/inconnue.webp'],
            ],
        ])->assertSessionHasNoErrors();

        $project->refresh();
        $this->assertSame([['value' => '400', 'label' => 'commandes par mois']], $project->stats);
        $this->assertCount(2, $project->gallery);
        [$kitchen, $menu] = $project->gallery;
        Storage::disk('public')->assertExists([$kitchen['image'], $menu['image']]);
        $this->assertSame('telephone', $menu['kind']);

        $this->get("/realisations/{$project->slug}")->assertOk()
            ->assertSee('commandes par mois')->assertSee('Le système en images')->assertSee('Écran cuisine')->assertSee('Menu sur téléphone');
        $this->get('/admin/mediatheque')->assertSee('Réalisation « '.$project->title.' »');

        // Capture retirée de la galerie : fichier supprimé
        $this->put("/admin/realisations/{$project->slug}", $base + ['gallery' => [$kitchen]])->assertSessionHasNoErrors();
        $this->assertCount(1, $project->fresh()->gallery);
        Storage::disk('public')->assertMissing($menu['image']);
        Storage::disk('public')->assertExists($kitchen['image']);
    }

    public function test_settings_update_changes_the_public_site(): void
    {
        $this->actingAs($this->admin);
        $values = Setting::values();

        $payload = collect(SettingController::FIELDS)->keys()->mapWithKeys(fn ($k) => [$k => $values[$k]])->all();
        $payload['phone'] = '+221 77 999 99 99';
        $payload['stats'] = [
            ['value' => '7', 'suffix' => ' ans', 'label' => 'à vos côtés'],
            ['value' => '40', 'suffix' => '+', 'label' => 'projets'],
            ['value' => '200', 'suffix' => '+', 'label' => 'formés'],
            ['value' => '100', 'suffix' => ' %', 'label' => 'engagés'],
        ];

        $this->put('/admin/parametres', $payload)->assertSessionHasNoErrors();

        $this->get('/')->assertSee('+221 77 999 99 99')->assertSee('à vos côtés');
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/mon-compte/mot-de-passe', ['password' => 'nouveau-mot-de-passe', 'password_confirmation' => 'nouveau-mot-de-passe'])
            ->assertSessionHasErrors('current_password');
        $this->put('/admin/mon-compte/mot-de-passe', ['current_password' => 'faux', 'password' => 'nouveau-mot-de-passe', 'password_confirmation' => 'nouveau-mot-de-passe'])
            ->assertSessionHasErrors('current_password');
        $this->put('/admin/mon-compte/mot-de-passe', ['current_password' => 'un-mot-de-passe-solide', 'password' => 'nouveau-mot-de-passe', 'password_confirmation' => 'nouveau-mot-de-passe'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nouveau-mot-de-passe', $this->admin->fresh()->password));
    }

    public function test_profile_identity_update_and_login_history(): void
    {
        $this->post('/admin/connexion', ['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-solide'], ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull($this->admin->fresh()->last_login_at);

        $this->get('/admin/mon-compte')->assertOk()->assertSee('Chrome sur Windows')->assertSee('Cet appareil');

        $this->put('/admin/mon-compte', ['name' => 'Banga Admin', 'email' => 'banga@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('banga@example.com', $this->admin->fresh()->email);

        $this->post('/admin/mon-compte/deconnecter-appareils', ['logout_password' => 'faux'])->assertSessionHasErrors('logout_password');
        $this->post('/admin/mon-compte/deconnecter-appareils', ['logout_password' => 'un-mot-de-passe-solide'])->assertSessionHasNoErrors();
    }

    public function test_dashboard_shows_activity_and_todo_list(): void
    {
        QuoteRequest::create(['pole' => 'web', 'name' => 'Awa Diop', 'phone' => '771234567']);
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk()
            ->assertSee('Activité des 8 dernières semaines')
            ->assertSee('Awa Diop')
            ->assertSee('1 nouvelle(s) demande(s)', false)
            ->assertSee('Contenu du site');
    }
}
