<?php

namespace Tests\Feature;

use App\Mail\DownloadLink;
use App\Mail\NewQuoteRequest;
use App\Models\Download;
use App\Models\QuoteRequest;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function makeDownload(array $attributes = []): Download
    {
        Storage::disk('local')->put('modeles/abc-ventes.xlsx', 'contenu excel');

        return Download::create($attributes + [
            'title' => 'Tableau de bord des ventes', 'slug' => 'tableau-de-bord-ventes', 'pole' => 'dashboards',
            'summary' => 'Suivez vos ventes mois par mois.', 'features' => ['Chiffre d\'affaires mensuel'],
            'file_path' => 'modeles/abc-ventes.xlsx', 'file_name' => 'tableau-ventes.xlsx', 'file_size' => 84000,
            'is_published' => true,
        ]);
    }

    public function test_public_pages_list_and_show_the_template(): void
    {
        $download = $this->makeDownload();

        $this->get('/modeles-gratuits')->assertOk()->assertSee($download->title);
        $this->get('/modeles-gratuits/tableau-de-bord-ventes')->assertOk()->assertSee('Recevoir le modèle')->assertSee('Excel · 82 Ko');
        $this->get('/dashboards-excel-pme')->assertOk()->assertSee('Un modèle gratuit à télécharger')->assertSee($download->title);
        $this->get('/sitemap.xml')->assertSee('/modeles-gratuits/tableau-de-bord-ventes');
    }

    public function test_hidden_or_fileless_template_is_not_reachable(): void
    {
        $this->makeDownload(['is_published' => false]);
        $this->get('/modeles-gratuits/tableau-de-bord-ventes')->assertNotFound();

        Download::query()->update(['is_published' => true, 'file_path' => null]);
        $this->get('/modeles-gratuits/tableau-de-bord-ventes')->assertNotFound();
        $this->get('/dashboards-excel-pme')->assertDontSee('Un modèle gratuit à télécharger');
    }

    public function test_form_creates_a_lead_and_gives_a_personal_link(): void
    {
        Mail::fake();
        $download = $this->makeDownload();

        $this->post('/modeles-gratuits/tableau-de-bord-ventes', [
            'name' => 'Awa Ndiaye', 'phone' => '77 123 45 67', 'email' => 'awa@example.com', 'consent' => '1',
        ])->assertRedirect('/modeles-gratuits/tableau-de-bord-ventes#telecharger');

        $lead = QuoteRequest::sole();
        $this->assertSame($download->id, $lead->download_id);
        $this->assertSame('dashboards', $lead->pole);
        $this->assertSame('nouveau', $lead->status);
        $this->assertArrayHasKey('Modèle gratuit', $lead->readableDetails());

        Mail::assertSent(DownloadLink::class, fn ($m) => $m->hasTo('awa@example.com'));
        Mail::assertSent(NewQuoteRequest::class);

        // Le lien s'affiche juste après le formulaire
        $this->get('/modeles-gratuits/tableau-de-bord-ventes')->assertSee('Merci Awa')->assertSee('Télécharger le modèle');
    }

    public function test_email_is_required(): void
    {
        $this->makeDownload();

        $this->post('/modeles-gratuits/tableau-de-bord-ventes', ['name' => 'Awa', 'phone' => '771234567', 'consent' => '1'])
            ->assertSessionHasErrors('email');
        $this->assertSame(0, QuoteRequest::count());
    }

    public function test_signed_link_serves_the_file_and_records_the_download(): void
    {
        $download = $this->makeDownload();
        $lead = QuoteRequest::create(['pole' => 'dashboards', 'download_id' => $download->id, 'name' => 'Awa', 'phone' => '771234567', 'status' => 'nouveau']);

        $this->get(route('downloads.file', ['download' => $download->id, 'lead' => $lead->id]))->assertForbidden();

        $this->get($download->signedUrl($lead))->assertOk()->assertDownload('tableau-ventes.xlsx');
        $this->assertNotNull($lead->fresh()->downloaded_at);
        $this->assertSame(1, $download->fresh()->downloads_count);
        $this->assertSame('download', $lead->activities()->sole()->type);

        // Lien d'un autre modèle : refusé
        $other = Download::create(['title' => 'Autre', 'slug' => 'autre', 'summary' => 'x', 'file_path' => 'modeles/abc-ventes.xlsx', 'is_published' => true]);
        $url = URL::temporarySignedRoute('downloads.file', now()->addDay(), ['download' => $other->id, 'lead' => $lead->id]);
        $this->get($url)->assertNotFound();
    }

    public function test_admin_can_create_a_template_with_its_file(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/modeles')->assertOk()->assertSee('Aucun modèle gratuit');
        $this->get('/admin/modeles/create')->assertOk();

        $this->post('/admin/modeles', [
            'title' => 'Suivi de trésorerie', 'summary' => 'Encaissements et décaissements.', 'pole' => 'dashboards',
            'features_text' => "Solde par semaine\n- Alertes", 'is_published' => '1',
            'file' => UploadedFile::fake()->create('Trésorerie PME.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ])->assertRedirect('/admin/modeles/suivi-de-tresorerie/edit');

        $download = Download::sole();
        $this->assertTrue($download->is_published);
        $this->assertSame(['Solde par semaine', 'Alertes'], $download->features);
        $this->assertSame('tresorerie-pme.xlsx', $download->file_name);
        Storage::disk('local')->assertExists($download->file_path);

        $this->get('/admin/modeles')->assertOk()->assertSee('Suivi de trésorerie');
        $this->get('/admin/modeles/suivi-de-tresorerie/edit')->assertOk()->assertSee('tresorerie-pme.xlsx');
    }

    public function test_list_pasted_with_spaces_instead_of_line_breaks_is_split(): void
    {
        $this->actingAs(User::factory()->create());
        $download = $this->makeDownload();

        $this->put('/admin/modeles/'.$download->slug, [
            'title' => $download->title, 'slug' => $download->slug, 'summary' => $download->summary, 'is_published' => '1',
            'features_text' => "Chiffre d'affaires par mois".str_repeat(' ', 40)."Top 10 des produits\r\nGraphiques  automatiques",
        ])->assertRedirect();

        $this->assertSame(["Chiffre d'affaires par mois", 'Top 10 des produits', 'Graphiques  automatiques'], $download->fresh()->features);
    }

    public function test_template_without_file_stays_hidden(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/modeles', ['title' => 'Sans fichier', 'summary' => 'x', 'is_published' => '1'])
            ->assertSessionHas('warning');
        $this->assertFalse(Download::sole()->is_published);

        $this->patch('/admin/visibilite/modeles/'.Download::sole()->id)->assertSessionHas('warning');
        $this->assertFalse(Download::sole()->is_published);
    }

    public function test_quotes_list_filters_template_leads(): void
    {
        $this->actingAs(User::factory()->create());
        $download = $this->makeDownload();
        QuoteRequest::create(['pole' => 'dashboards', 'download_id' => $download->id, 'name' => 'Prospect Modèle', 'phone' => '771234567', 'status' => 'nouveau']);
        QuoteRequest::create(['pole' => 'web', 'name' => 'Client Site', 'phone' => '771234568', 'status' => 'nouveau']);

        $this->get('/admin/demandes?modele=tous')->assertOk()->assertSee('Prospect Modèle')->assertDontSee('Client Site');
        $this->get('/admin/demandes?modele='.$download->id)->assertOk()->assertSee('Prospect Modèle');
        $this->get('/admin/demandes/'.QuoteRequest::first()->id)->assertOk()->assertSee('Tableau de bord des ventes');
    }

    public function test_team_downloads_the_model_file_from_the_back_office(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('modeles/tdb.xlsx', 'contenu');
        $download = Download::create([
            'title' => 'Tableau de bord', 'slug' => 'tableau-de-bord-test', 'summary' => 'Résumé.',
            'file_path' => 'modeles/tdb.xlsx', 'file_name' => 'Tableau-de-bord.xlsx', 'is_published' => true,
        ]);

        $this->get('/admin/modeles/'.$download->slug.'/fichier')->assertRedirect();
        $this->actingAs(User::factory()->create())
            ->get('/admin/modeles/'.$download->slug.'/fichier')
            ->assertOk()->assertDownload('Tableau-de-bord.xlsx');
        $this->assertSame(0, (int) $download->fresh()->downloads_count);
    }
}
