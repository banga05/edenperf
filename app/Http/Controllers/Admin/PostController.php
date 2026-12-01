<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('statut');
        $search = trim((string) $request->query('q'));
        $category = $request->integer('categorie') ?: null;

        $posts = Post::query()->with('category')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')
                ->orWhere('excerpt', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%')))
            ->when($category, fn ($q) => $q->where('post_category_id', $category))
            ->when($status === 'brouillon', fn ($q) => $q->whereNull('published_at'))
            ->when($status === 'programme', fn ($q) => $q->where('published_at', '>', now()))
            ->when($status === 'publie', fn ($q) => $q->published())
            ->orderByRaw('published_at is null desc')->latest('published_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'status' => $status,
            'search' => $search,
            'category' => $category,
            'categories' => PostCategory::query()->orderBy('position')->orderBy('name')->get(['id', 'name']),
            'counts' => [
                '' => Post::count(),
                'publie' => Post::published()->count(),
                'programme' => Post::where('published_at', '>', now())->count(),
                'brouillon' => Post::whereNull('published_at')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.posts.form', ['post' => new Post, 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = Post::create($this->validated($request, new Post) + ['user_id' => $request->user()->id]);

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->message($post, 'créé'));
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.form', ['post' => $post, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $post->update($this->validated($request, $post));

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->message($post, 'enregistré'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        Media::delete($post->cover);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Article supprimé.');
    }

    private function categories()
    {
        return PostCategory::query()->orderBy('position')->orderBy('name')->get();
    }

    private function message(Post $post, string $verb): string
    {
        return match ($post->status()) {
            'brouillon' => "Article {$verb} en brouillon (non visible sur le site).",
            'programme' => "Article {$verb} : il sera publié le ".$post->published_at->timezone('Africa/Dakar')->translatedFormat('j F Y à H:i').'.',
            default => "Article {$verb} et en ligne.",
        };
    }

    private function validated(Request $request, Post $post): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('posts', 'slug')->ignore($post->id)],
            'post_category_id' => ['nullable', 'exists:post_categories,id'],
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'excerpt' => ['required', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:100000'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::in(['brouillon', 'publie', 'programme'])],
            'publish_date' => ['nullable', 'required_if:status,programme', 'date_format:Y-m-d\TH:i'],
        ], [
            'publish_date.required_if' => 'Indiquez la date de publication programmée.',
        ], [
            'title' => 'titre', 'slug' => 'adresse', 'excerpt' => 'résumé', 'body' => 'texte de l\'article',
            'cover_file' => 'image de couverture', 'publish_date' => 'date de publication',
        ]);

        // Statut → date de publication (heure de Dakar)
        $data['published_at'] = match ($data['status']) {
            'brouillon' => null,
            'programme' => Carbon::createFromFormat('Y-m-d\TH:i', $data['publish_date'], 'Africa/Dakar')->utc(),
            'publie' => $post->published_at && $post->published_at->isPast() ? $post->published_at : now(),
        };
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('cover_file')) {
            $data['cover'] = Media::replace($request->file('cover_file'), 'publications', $post->cover);
        } elseif ($request->boolean('remove_cover')) {
            Media::delete($post->cover);
            $data['cover'] = null;
        }

        unset($data['status'], $data['publish_date'], $data['cover_file']);

        return $data;
    }
}
