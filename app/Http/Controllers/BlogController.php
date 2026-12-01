<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Poles;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return $this->listing(null);
    }

    public function category(PostCategory $category): View
    {
        return $this->listing($category);
    }

    public function show(Post $post): View
    {
        abort_unless($post->isPublished(), 404);
        $post->load('category', 'author');

        $related = Post::published()->with('category')
            ->whereKeyNot($post->getKey())
            ->orderByRaw('post_category_id = ? desc', [$post->post_category_id ?? 0])
            ->latest('published_at')
            ->take(3)->get();

        return view('pages.blog.show', [
            'post' => $post,
            'content' => $post->rendered(),
            'related' => $related,
            'pole' => Poles::published()[$post->pole] ?? null,
        ]);
    }

    private function listing(?PostCategory $category): View
    {
        $posts = Post::published()->with('category')
            ->when($category, fn ($q) => $q->where('post_category_id', $category->id))
            ->orderByDesc('is_featured')->latest('published_at')
            ->paginate(9);

        return view('pages.blog.index', [
            'posts' => $posts,
            'category' => $category,
            'categories' => PostCategory::query()->whereHas('posts', fn ($q) => $q->published())->orderBy('position')->orderBy('name')->get(),
        ]);
    }
}
