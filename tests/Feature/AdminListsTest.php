<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Pole;
use App\Models\Post;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\User;
use App\Support\Poles;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminListsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_visibility_can_be_toggled_from_lists(): void
    {
        foreach (['poles' => Pole::first(), 'formations' => Training::first(), 'realisations' => Project::first(), 'temoignages' => Testimonial::first(), 'faq' => Faq::first()] as $type => $record) {
            $before = (bool) $record->is_published;
            $this->patch("/admin/visibilite/{$type}/{$record->id}")->assertRedirect()->assertSessionHas('success');
            $this->assertSame(! $before, (bool) $record->fresh()->is_published, $type);
        }

        // Pôle masqué : retiré du cache des pôles visibles
        $pole = Pole::first();
        $this->assertSame((bool) $pole->is_published, array_key_exists($pole->key, Poles::published()));

        $this->patch('/admin/visibilite/inconnu/1')->assertNotFound();
        $this->patch('/admin/visibilite/faq/999999')->assertNotFound();
    }

    public function test_redesigned_lists_and_forms_render(): void
    {
        foreach ([
            '/admin/formations', '/admin/formations/create', '/admin/formations/'.Training::first()->slug.'/edit',
            '/admin/poles', '/admin/poles/create', '/admin/poles/'.Pole::first()->id.'/edit',
            '/admin/publications', '/admin/publications/create', '/admin/publications/'.Post::first()->slug.'/edit',
            '/admin/realisations', '/admin/realisations/create', '/admin/realisations/'.Project::first()->slug.'/edit',
            '/admin/temoignages', '/admin/temoignages/create', '/admin/temoignages/'.Testimonial::first()->id.'/edit',
            '/admin/faq', '/admin/faq?pole=web', '/admin/faq/create', '/admin/faq/'.Faq::first()->id.'/edit',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_registration_status_can_be_changed_from_the_list(): void
    {
        $training = Training::first();
        $session = $training->sessions()->create(['starts_on' => now()->addWeek(), 'seats' => 5, 'format' => 'presentiel', 'is_open' => true]);
        $reg = \App\Models\Registration::create(['training_id' => $training->id, 'training_session_id' => $session->id, 'name' => 'Fatou Sarr', 'phone' => '771112233', 'participants' => 1, 'status' => 'nouveau']);
        $reg->forceFill(['remind_at' => now()->addDay()])->save();
        \App\Models\Registration::create(['training_id' => $training->id, 'name' => 'Autre', 'phone' => '770000000', 'participants' => 1, 'status' => 'nouveau']);

        $this->get('/admin/inscriptions')->assertOk()->assertSee('Sessions à venir')->assertSee('Fatou Sarr');
        // Filtre de session : compteurs limités à la session
        $this->get('/admin/inscriptions?session='.$session->id)->assertOk()->assertSee('Liste Excel')->assertSee('Toutes <span class="opacity-60">1</span>', false);

        $this->patch("/admin/inscriptions/{$reg->id}/statut", ['status' => 'paye'])->assertRedirect()->assertSessionHas('success');
        $reg->refresh();
        $this->assertSame('paye', $reg->status);
        $this->assertNull($reg->remind_at); // statut final : relance retirée
        $this->assertTrue($reg->activities()->where('body', 'Statut : Nouvelle → Payée.')->exists());

        $this->patch("/admin/inscriptions/{$reg->id}/statut", ['status' => 'inconnu'])->assertSessionHasErrors('status');
    }

    public function test_quote_status_can_be_changed_from_the_list(): void
    {
        $quote = \App\Models\QuoteRequest::create(['pole' => 'web', 'name' => 'Awa Ndiaye', 'phone' => '771234567', 'company' => 'Boutique Awa', 'message' => 'Je veux un site vitrine']);
        $quote->forceFill(['remind_at' => now()->addDay()])->save();
        \App\Models\QuoteRequest::create(['pole' => 'dashboards', 'name' => 'Autre', 'phone' => '770000000']);

        $this->get('/admin/demandes')->assertOk()->assertSee('Par service')->assertSee('Awa Ndiaye')->assertSee('Je veux un site vitrine');
        // Filtre de pôle : compteurs limités au pôle
        $this->get('/admin/demandes?pole=web')->assertOk()->assertSee('Toutes <span class="opacity-60">1</span>', false)->assertDontSee('>Autre<', false);

        $this->patch("/admin/demandes/{$quote->id}/statut", ['status' => 'gagne'])->assertRedirect()->assertSessionHas('success');
        $quote->refresh();
        $this->assertSame('gagne', $quote->status);
        $this->assertNull($quote->remind_at);
        $this->assertTrue($quote->activities()->where('body', 'Statut : Nouveau → Gagné.')->exists());

        $this->patch("/admin/demandes/{$quote->id}/statut", ['status' => 'inconnu'])->assertSessionHasErrors('status');
    }

    public function test_posts_can_be_searched_and_filtered(): void
    {
        $post = Post::first();
        $this->get('/admin/publications?q='.urlencode($post->title))->assertOk()->assertSee($post->title);
        $this->get('/admin/publications?q=zzzintrouvablezzz')->assertOk()->assertSee('Aucun article ne correspond');
        $this->get('/admin/publications?statut=brouillon')->assertOk();
    }
}
