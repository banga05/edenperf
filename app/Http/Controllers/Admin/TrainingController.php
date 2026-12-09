<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Training;
use App\Support\Icons;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(): View
    {
        return view('admin.trainings.index', [
            'trainings' => Training::query()->withCount([
                'registrations as new_registrations_count' => fn ($q) => $q->where('status', 'nouveau'),
            ])->with('upcomingSessions')->orderByDesc('is_featured')->orderBy('position')->orderBy('title')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.trainings.form', ['training' => new Training([
            'is_published' => true, 'icon' => 'academic', 'level' => 'tous',
            'pole' => array_key_exists('formations', Poles::all()) ? 'formations' : null,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $training = Training::create($this->validated($request, new Training));

        return redirect()->route('admin.trainings.edit', $training)->with('success', 'Formation créée. Ajoutez maintenant ses sessions (dates) ci-dessous.');
    }

    public function edit(Training $training): View
    {
        $training->load(['sessions' => fn ($q) => $q->withSum(['registrations as taken' => fn ($r) => $r->whereNotIn('status', ['annule', 'attente'])], 'participants')->orderByDesc('starts_on')]);

        return view('admin.trainings.form', ['training' => $training]);
    }

    public function update(Request $request, Training $training): RedirectResponse
    {
        $training->update($this->validated($request, $training));

        return redirect()->route('admin.trainings.edit', $training)->with('success', 'Formation enregistrée.');
    }

    public function destroy(Training $training): RedirectResponse
    {
        if ($training->registrations()->exists()) {
            return back()->withErrors(['training' => 'Cette formation a des inscriptions : masquez-la plutôt (décochez « Visible sur le site ») pour garder l\'historique.']);
        }
        Media::delete($training->cover);
        $training->delete();

        return redirect()->route('admin.trainings.index')->with('success', 'Formation supprimée.');
    }

    private function validated(Request $request, Training $training): array
    {
        $request->merge([
            'slug' => Str::slug($request->input('slug') ?: $request->input('title')),
            'price' => preg_replace('/\D/', '', (string) $request->input('price')) ?: null,
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('trainings', 'slug')->ignore($training->id)],
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'summary' => ['required', 'string', 'max:400'],
            'description' => ['nullable', 'string', 'max:50000'],
            'objectives_text' => ['nullable', 'string', 'max:5000'],
            'audience' => ['nullable', 'string', 'max:500'],
            'prerequisites' => ['nullable', 'string', 'max:500'],
            'level' => ['nullable', Rule::in(array_keys(Training::LEVELS))],
            'duration' => ['nullable', 'string', 'max:60'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'price_note' => ['nullable', 'string', 'max:120'],
            'icon' => ['required', Rule::in(array_keys(Icons::CHOICES))],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'title' => 'titre', 'slug' => 'adresse', 'summary' => 'résumé', 'price' => 'prix', 'cover_file' => 'image',
        ]);

        $data['objectives'] = collect(preg_split(self::LIST_LINES, (string) ($data['objectives_text'] ?? '')))
            ->map(fn ($l) => trim($l, " \t-•"))->filter()->values()->all();
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('cover_file')) {
            $data['cover'] = Media::replace($request->file('cover_file'), 'formations', $training->cover);
        } elseif ($request->boolean('remove_cover')) {
            Media::delete($training->cover);
            $data['cover'] = null;
        }
        unset($data['objectives_text'], $data['cover_file']);

        return $data;
    }
}
