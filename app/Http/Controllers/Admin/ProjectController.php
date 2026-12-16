<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::query()->orderByDesc('is_featured')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', ['project' => new Project(['is_published' => true, 'pole' => 'web'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($this->validated($request, new Project));

        return redirect()->route('admin.projects.edit', $project)->with('success', 'Réalisation créée.');
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->validated($request, $project));

        return redirect()->route('admin.projects.edit', $project)->with('success', 'Réalisation enregistrée.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Media::delete($project->cover);
        Media::delete($project->cover_mobile);
        foreach ($project->gallery ?? [] as $shot) {
            Media::delete($shot['image'] ?? null);
        }
        $project->delete();

        return redirect()->route('admin.projects.index')->with('success', 'Réalisation supprimée.');
    }

    private function validated(Request $request, Project $project): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('projects', 'slug')->ignore($project->id)],
            'client' => ['nullable', 'string', 'max:255'],
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:50000'],
            'features_text' => ['nullable', 'string', 'max:5000'],
            'tags_text' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url', 'max:255'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_mobile_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'stats' => ['nullable', 'array', 'max:4'],
            'stats.*.value' => ['nullable', 'string', 'max:20'],
            'stats.*.label' => ['nullable', 'string', 'max:80'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*.image' => ['nullable', 'string', 'max:255'],
            'gallery.*.image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery.*.caption' => ['nullable', 'string', 'max:160'],
            'gallery.*.kind' => ['nullable', Rule::in(['ordinateur', 'telephone'])],
        ], [], [
            'title' => 'titre', 'slug' => 'adresse (slug)', 'summary' => 'résumé', 'body' => 'texte',
            'url' => 'adresse du site', 'year' => 'année', 'cover_file' => 'image principale', 'cover_mobile_file' => 'image secondaire',
        ]);

        $data['features'] = collect(preg_split(self::LIST_LINES, (string) ($data['features_text'] ?? '')))->map(fn ($l) => trim($l, " \t-•"))->filter()->values()->all();
        $data['tags'] = collect(explode(',', (string) ($data['tags_text'] ?? '')))->map(fn ($t) => trim($t))->filter()->values()->all();
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('cover_file')) {
            $data['cover'] = Media::replace($request->file('cover_file'), 'realisations', $project->cover);
        }
        if ($request->hasFile('cover_mobile_file')) {
            $data['cover_mobile'] = Media::replace($request->file('cover_mobile_file'), 'realisations', $project->cover_mobile);
        }

        // Chiffres clés : seulement les lignes complètes
        $data['stats'] = collect($data['stats'] ?? [])
            ->map(fn ($s) => ['value' => trim((string) ($s['value'] ?? '')), 'label' => trim((string) ($s['label'] ?? ''))])
            ->filter(fn ($s) => $s['value'] !== '' && $s['label'] !== '')->values()->all();

        // Galerie : on ne garde que des images déjà rattachées à ce projet (ou envoyées maintenant)
        $known = collect($project->gallery ?? [])->pluck('image')->filter()->all();
        $gallery = [];
        foreach ($data['gallery'] ?? [] as $i => $shot) {
            $image = in_array($shot['image'] ?? null, $known, true) ? $shot['image'] : null;
            if ($request->hasFile("gallery.$i.image_file")) {
                $image = Media::replace($request->file("gallery.$i.image_file"), 'realisations', $image);
            }
            if ($image) {
                $gallery[] = ['image' => $image, 'caption' => trim((string) ($shot['caption'] ?? '')), 'kind' => $shot['kind'] ?? 'ordinateur'];
            }
        }
        foreach (array_diff($known, array_column($gallery, 'image')) as $removed) {
            Media::delete($removed);
        }
        $data['gallery'] = $gallery;

        unset($data['features_text'], $data['tags_text'], $data['cover_file'], $data['cover_mobile_file']);

        return $data;
    }
}
