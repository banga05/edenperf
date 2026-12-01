<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.posts.categories', [
            'categories' => PostCategory::query()->withCount('posts')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PostCategory::create($this->validated($request, new PostCategory));

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function update(Request $request, PostCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('success', 'Catégorie enregistrée.');
    }

    public function destroy(PostCategory $category): RedirectResponse
    {
        $category->delete(); // les articles restent, sans catégorie

        return back()->with('success', 'Catégorie supprimée. Ses articles sont conservés, sans catégorie.');
    }

    private function validated(Request $request, PostCategory $category): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('post_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], ['name' => 'nom', 'slug' => 'adresse']);
        $data['position'] = (int) ($data['position'] ?? 0);

        return $data;
    }
}
