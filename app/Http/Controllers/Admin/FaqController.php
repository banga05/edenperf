<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $pole = $request->query('pole');

        return view('admin.faqs.index', [
            'faqs' => Faq::query()
                ->when($pole === 'general', fn ($q) => $q->whereNull('pole'))
                ->when($pole && $pole !== 'general', fn ($q) => $q->where('pole', $pole))
                ->orderByRaw('pole is not null')->orderBy('pole')->orderBy('position')->orderBy('id')
                ->get(),
            'pole' => $pole,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.faqs.form', ['faq' => new Faq(['is_published' => true, 'pole' => $request->query('pole')])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Faq::create($this->validated($request));

        return redirect()->route('admin.faqs.index')->with('success', 'Question ajoutée.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.form', ['faq' => $faq]);
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validated($request));

        return redirect()->route('admin.faqs.index')->with('success', 'Question enregistrée.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faqs.index')->with('success', 'Question supprimée.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], ['question' => 'question', 'answer' => 'réponse']);

        $data['position'] = (int) ($data['position'] ?? 0);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
