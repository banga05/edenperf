<?php

namespace Tests\Feature;

use App\Mail\ReviewRequest;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\User;
use App\Support\Reviews;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private Training $training;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Mail::fake();
        $this->training = Training::where('slug', 'excel-tableaux-de-bord-pme')->sole();
    }

    private function registration(array $attrs = []): Registration
    {
        $session = $this->training->sessions()->create([
            'starts_on' => today()->subDays(5), 'ends_on' => today()->subDays(2), 'format' => 'presentiel', 'seats' => 5, 'is_open' => true,
        ]);

        return Registration::create($attrs + [
            'training_id' => $this->training->id, 'training_session_id' => $session->id, 'name' => 'Awa Ndiaye',
            'phone' => '770000000', 'email' => 'awa@example.com', 'participants' => 1, 'status' => 'paye',
        ]);
    }

    public function test_review_is_requested_automatically_once_after_the_session(): void
    {
        $paid = $this->registration();
        $this->registration(['status' => 'nouveau', 'email' => 'autre@example.com']);

        $this->artisan('eden:avis')->assertSuccessful();
        $this->artisan('eden:avis')->assertSuccessful();

        Mail::assertSent(ReviewRequest::class, 1);
        Mail::assertSent(ReviewRequest::class, fn ($m) => $m->hasTo('awa@example.com'));
        $this->assertNotNull($paid->fresh()->review_requested_at);
    }

    public function test_client_leaves_a_review_that_stays_hidden_until_validated(): void
    {
        $registration = $this->registration();
        $admin = User::factory()->create();
        $url = Reviews::url($registration);

        $this->get('/avis/formation/'.$registration->id)->assertForbidden();
        $this->get($url)->assertOk()->assertSee('comment ça s’est passé', false);
        $action = $this->actionFrom($url);

        $this->from($url)->post($action, ['rating' => 5, 'quote' => 'trop court', 'name' => 'Awa', 'consent' => '1'])
            ->assertSessionHasErrors('quote');

        $this->post($action, [
            'rating' => 5, 'quote' => 'Formation très concrète, j\'utilise déjà mon tableau de bord.', 'name' => 'Awa N.', 'role' => 'Gérante', 'consent' => '1',
        ])->assertRedirectContains('/avis/formation/'.$registration->id.'?expires=');

        $review = Testimonial::where('source', 'client')->sole();
        $this->assertTrue($review->fromClient());
        $this->assertFalse($review->is_published);
        $this->assertSame($this->training->id, $review->training_id);
        $this->assertSame('formations', $review->pole);
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->where('data->kind', 'review.new')->count());

        // Second envoi impossible, page de remerciement
        $this->get($url)->assertOk()->assertSee('Votre avis est bien reçu');
        $this->post($action, ['rating' => 1, 'quote' => 'Un autre avis pour tricher sur la note.', 'name' => 'X', 'consent' => '1']);
        $this->assertSame(1, Testimonial::where('source', 'client')->count());

        // Masqué tant que non validé, puis visible sur la page de la formation avec la note
        $this->get('/formations/'.$this->training->slug)->assertDontSee('Formation très concrète');
        $review->update(['is_published' => true]);
        $this->get('/formations/'.$this->training->slug)->assertSee('Formation très concrète')->assertSee('"aggregateRating"', false);
    }

    public function test_team_requests_a_review_for_a_won_quote(): void
    {
        $quote = QuoteRequest::create(['pole' => 'web', 'name' => 'Moussa Diop', 'phone' => '770000000', 'email' => 'moussa@example.com', 'status' => 'gagne']);
        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);

        $this->actingAs($commercial)->get('/admin/demandes/'.$quote->id)->assertOk()->assertSee('Avis client');
        $this->post('/admin/avis/projet/'.$quote->id.'/demander')->assertRedirect();
        Mail::assertSent(ReviewRequest::class, fn ($m) => $m->hasTo('moussa@example.com'));

        // Pas le droit pour une inscription
        $registration = $this->registration();
        $this->post('/admin/avis/formation/'.$registration->id.'/demander')->assertForbidden();
    }

    /** Adresse d'envoi du formulaire (signée) lue dans la page. */
    private function actionFrom(string $url): string
    {
        preg_match('/<form method="POST" action="([^"]+)"/', $this->get($url)->getContent(), $m);

        return html_entity_decode($m[1]);
    }
}
