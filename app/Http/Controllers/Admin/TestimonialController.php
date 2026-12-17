<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(): View
    {
        return view('admin.testimonials.index', [
            // Avis clients à valider en premier
            'testimonials' => Testimonial::query()
                ->orderByRaw("CASE WHEN source = 'client' AND is_published = 0 THEN 0 ELSE 1 END")
                ->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['is_published' => true, 'rating' => 5])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Testimonial::create($this->validated($request, new Testimonial));

        return redirect()->route('admin.testimonials.index')->with('success', 'Témoignage ajouté.');
    }

    public function edit(Testimonial $testimonial): View
    {
        return view('admin.testimonials.form', ['testimonial' => $testimonial]);
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update($this->validated($request, $testimonial));

        return redirect()->route('admin.testimonials.index')->with('success', 'Témoignage enregistré.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        Media::delete($testimonial->logo);
        $testimonial->delete();

        return redirect()->route('admin.testimonials.index')->with('success', 'Témoignage supprimé.');
    }

    private function validated(Request $request, Testimonial $testimonial): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:150'],
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'quote' => ['required', 'string', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], ['name' => 'nom', 'role' => 'fonction', 'quote' => 'témoignage', 'rating' => 'note', 'logo_file' => 'logo / photo']);

        $data['position'] = (int) ($data['position'] ?? 0);
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('logo_file')) {
            $data['logo'] = Media::replace($request->file('logo_file'), 'clients', $testimonial->logo, 600);
        } elseif ($request->boolean('remove_logo')) {
            Media::delete($testimonial->logo);
            $data['logo'] = null;
        }
        unset($data['logo_file']);

        return $data;
    }
}
