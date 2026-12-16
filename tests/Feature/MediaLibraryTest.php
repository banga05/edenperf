<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
        Storage::fake('public');
    }

    public function test_images_can_be_uploaded_listed_and_unused_ones_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/mediatheque')->assertOk()->assertSee('Aucune image pour l');

        $this->post('/admin/mediatheque', ['files' => [
            UploadedFile::fake()->image('Bureau Dakar.jpg', 2400, 1600),
            UploadedFile::fake()->image('equipe.png', 300, 300),
        ]])->assertSessionHasNoErrors()->assertSessionHas('success', '2 images ajoutées à la médiathèque.');

        $files = Storage::disk('public')->files('mediatheque');
        $this->assertCount(2, $files);
        $big = collect($files)->first(fn ($f) => str_starts_with(basename($f), 'bureau-dakar-'));
        $this->assertStringEndsWith('.webp', $big);
        $this->assertSame(1920, getimagesize(Storage::disk('public')->path($big))[0]); // réduite

        // Insérée dans un article : marquée « utilisée » et protégée contre la suppression
        $post = Post::first();
        $post->update(['body' => $post->body."\n\n![Nos bureaux](/storage/{$big})"]);
        $this->get('/admin/mediatheque')->assertOk()->assertSee('Article « '.$post->title.' »')->assertSee('Non utilisée');
        $this->delete('/admin/mediatheque', ['path' => $big])->assertSessionHasErrors('media');
        Storage::disk('public')->assertExists($big);

        // L'image s'affiche dans l'article publié
        if ($post->status() === 'publie') {
            $this->get(route('blog.show', $post))->assertSee('<img loading="lazy" decoding="async" src="/storage/'.$big.'" alt="Nos bureaux"', false);
        }

        $unused = collect($files)->first(fn ($f) => $f !== $big);
        $this->delete('/admin/mediatheque', ['path' => $unused])->assertSessionHas('success', 'Image supprimée.');
        Storage::disk('public')->assertMissing($unused);

        // Chemins hors médiathèque refusés
        $this->delete('/admin/mediatheque', ['path' => '../.env'])->assertNotFound();
    }

    public function test_picker_returns_json_and_accepts_uploads_from_the_editor(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/admin/mediatheque', ['files' => [UploadedFile::fake()->image('capture.png', 800, 600)]])
            ->assertOk()->assertJsonPath('0.folder', 'Médiathèque');
        $this->getJson('/admin/mediatheque/choisir')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.src', fn ($src) => str_starts_with($src, '/storage/mediatheque/capture-'));

        $this->postJson('/admin/mediatheque', ['files' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->assertUnprocessable();

        $this->get('/admin/publications/create')->assertOk()->assertSee('data-media-picker', false);
    }

    public function test_permissions(): void
    {
        $commercial = User::factory()->create(['role_id' => Role::where('slug', 'commercial')->value('id')]);
        $this->actingAs($commercial)->get('/admin/mediatheque')->assertForbidden();
        $this->getJson('/admin/mediatheque/choisir')->assertForbidden();
        $this->postJson('/admin/mediatheque', ['files' => [UploadedFile::fake()->image('x.png')]])->assertForbidden();

        $redacteur = User::factory()->create(['role_id' => Role::where('slug', 'redacteur')->value('id')]);
        $this->actingAs($redacteur)->get('/admin/mediatheque')->assertOk();
    }
}
