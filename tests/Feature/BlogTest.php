<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Support\Site;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    public function test_blog_pages_render_with_seeded_articles(): void
    {
        $post = Post::where('slug', 'tableau-de-bord-excel-5-indicateurs-pme')->sole();

        $this->get('/publications')->assertOk()->assertSee(Site::fr($post->title));
        $this->get('/publications/categorie/excel-tableaux-de-bord')->assertOk()->assertSee(Site::fr($post->title));
        $this->get('/publications/'.$post->slug)->assertOk()
            ->assertSee('Sommaire')
            ->assertSee('id="1-le-chiffre-daffaires-compare"', false)
            ->assertSee('"@type":"BlogPosting"', false);
        $this->get('/')->assertSee('Dernières publications')->assertSee(Site::fr($post->title));
        $this->get('/sitemap.xml')->assertSee('/publications/'.$post->slug);
    }

    public function test_drafts_and_scheduled_posts_are_hidden(): void
    {
        $draft = Post::create(['title' => 'Brouillon secret', 'slug' => 'brouillon-secret', 'excerpt' => 'x', 'body' => 'x']);
        $scheduled = Post::create(['title' => 'Article du futur', 'slug' => 'article-du-futur', 'excerpt' => 'x', 'body' => 'x', 'published_at' => now()->addWeek()]);

        $this->get('/publications/brouillon-secret')->assertNotFound();
        $this->get('/publications/article-du-futur')->assertNotFound();
        $this->get('/publications')->assertDontSee('Brouillon secret')->assertDontSee('Article du futur');
        $this->get('/sitemap.xml')->assertDontSee('brouillon-secret')->assertDontSee('article-du-futur');

        $this->travel(8)->days();
        $this->get('/publications/article-du-futur')->assertOk();
        $this->assertSame('brouillon', $draft->status());
    }

    public function test_admin_can_write_schedule_and_publish_a_post(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $category = PostCategory::first();

        $this->get('/admin/publications')->assertOk();
        $this->get('/admin/publications/create')->assertOk();
        $this->get('/admin/publications/categories')->assertOk();

        $this->post('/admin/publications', [
            'title' => 'Comment vendre sur WhatsApp',
            'excerpt' => 'Les bonnes pratiques.',
            'body' => "## Catalogue\n\nCréez un catalogue.\n\n## Réponses rapides\n\nGagnez du temps.",
            'post_category_id' => $category->id,
            'pole' => 'web',
            'status' => 'programme',
            'publish_date' => now('Africa/Dakar')->addDays(2)->format('Y-m-d\TH:i'),
            'cover_file' => UploadedFile::fake()->image('cover.jpg', 1600, 1000),
        ])->assertSessionHasNoErrors();

        $post = Post::where('slug', 'comment-vendre-sur-whatsapp')->sole();
        $this->assertSame('programme', $post->status());
        Storage::disk('public')->assertExists($post->cover);
        $this->get('/publications/comment-vendre-sur-whatsapp')->assertNotFound();

        $this->put("/admin/publications/{$post->slug}", [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'body' => $post->body, 'status' => 'publie',
        ])->assertSessionHasNoErrors();
        $this->assertSame('publie', $post->fresh()->status());
        $this->get('/publications/comment-vendre-sur-whatsapp')->assertOk()->assertSee('Réponses rapides');

        $this->post('/admin/publications', ['title' => 'Sans date', 'excerpt' => 'x', 'body' => 'x', 'status' => 'programme', 'publish_date' => ''])
            ->assertSessionHasErrors('publish_date');
    }

    public function test_categories_can_be_managed(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/publications/categories', ['name' => 'Conseils WhatsApp'])->assertSessionHasNoErrors();
        $category = PostCategory::where('slug', 'conseils-whatsapp')->sole();

        $this->put("/admin/publications/categories/{$category->id}", ['name' => 'WhatsApp Business', 'slug' => '', 'position' => 1])->assertSessionHasNoErrors();
        $this->assertSame('whatsapp-business', $category->fresh()->slug);

        $post = Post::first();
        $post->update(['post_category_id' => $category->id]);
        $this->delete("/admin/publications/categories/{$category->id}")->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->post_category_id);
    }
}
