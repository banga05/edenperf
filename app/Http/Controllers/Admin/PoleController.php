<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Pole;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Testimonial;
use App\Support\Icons;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PoleController extends Controller
{
    /** Adresses déjà utilisées par d'autres pages du site. */
    private const RESERVED_SLUGS = ['admin', 'up', 'contact', 'realisations', 'merci', 'mentions-legales',
        'politique-de-confidentialite', 'sitemap', 'robots', 'demande-de-devis', 'storage', 'build', 'images',
        'publications', 'formations', 'modeles-gratuits', 'devis', 'avis', 'commande', 'paiement', 'attestation', 'facture'];

    public function index(): View
    {
        $poles = Pole::query()->orderBy('position')->orderBy('id')->get();
        $counts = QuoteRequest::query()->selectRaw('pole, count(*) as total')->groupBy('pole')->pluck('total', 'pole');

        return view('admin.poles.index', compact('poles', 'counts'));
    }

    public function create(): View
    {
        return view('admin.poles.form', ['pole' => new Pole([
            'is_published' => false,
            'icon' => 'sparkles',
            'color' => 'blue',
            'cta_label' => 'Demander un devis gratuit',
            'offers_title' => 'Ce que nous proposons',
            'form_title' => 'Demandez votre devis',
            'offers' => [['icon' => 'check', 'title' => '', 'text' => '']],
            'process' => [
                ['title' => 'Échange', 'text' => 'Un premier échange pour comprendre votre besoin.'],
                ['title' => 'Devis', 'text' => 'Une proposition claire, sans frais cachés.'],
                ['title' => 'Réalisation', 'text' => 'Nous avançons avec vous, étape par étape.'],
            ],
            'form' => [],
            'position' => (int) Pole::max('position') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, new Pole);
        $data['key'] = $this->uniqueKey($data['short'] ?: $data['name']);
        $pole = Pole::create($data);

        return redirect()->route('admin.poles.edit', $pole)->with('success', 'Pôle créé. Il est '.($pole->is_published ? 'visible' : 'masqué').' sur le site.');
    }

    public function edit(Pole $pole): View
    {
        return view('admin.poles.form', ['pole' => $pole]);
    }

    public function update(Request $request, Pole $pole): RedirectResponse
    {
        $pole->update($this->validated($request, $pole));

        return redirect()->route('admin.poles.edit', $pole)->with('success', 'Pôle enregistré. Le site est à jour.');
    }

    public function destroy(Pole $pole): RedirectResponse
    {
        // Les contenus rattachés deviennent « généraux » ; les demandes reçues gardent la trace du pôle.
        Faq::where('pole', $pole->key)->update(['pole' => null, 'is_published' => false]);
        Testimonial::where('pole', $pole->key)->update(['pole' => null]);
        Project::where('pole', $pole->key)->update(['pole' => null]);
        Media::delete($pole->image);
        $pole->delete();

        return redirect()->route('admin.poles.index')->with('success', 'Pôle supprimé.');
    }

    private function validated(Request $request, Pole $pole): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $icons = array_keys(Icons::CHOICES);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short' => ['required', 'string', 'max:40'],
            'slug' => ['required', 'string', 'max:120', Rule::notIn(self::RESERVED_SLUGS), Rule::unique('poles', 'slug')->ignore($pole->id)],
            'icon' => ['required', Rule::in($icons)],
            'color' => ['required', Rule::in(array_keys(Pole::COLORS))],
            'illustration' => ['nullable', Rule::in(array_keys(Pole::ILLUSTRATIONS))],
            'excerpt' => ['required', 'string', 'max:300'],
            'headline' => ['required', 'string', 'max:160'],
            'tagline' => ['required', 'string', 'max:600'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'offers_title' => ['nullable', 'string', 'max:160'],
            'offers' => ['nullable', 'array', 'max:12'],
            'offers.*.icon' => ['nullable', Rule::in($icons)],
            'offers.*.title' => ['nullable', 'string', 'max:120'],
            'offers.*.text' => ['nullable', 'string', 'max:600'],
            'process' => ['nullable', 'array', 'max:8'],
            'process.*.title' => ['nullable', 'string', 'max:120'],
            'process.*.text' => ['nullable', 'string', 'max:600'],
            'form_title' => ['nullable', 'string', 'max:160'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'form' => ['nullable', 'array', 'max:10'],
            'form.*.name' => ['nullable', 'string', 'max:60'],
            'form.*.label' => ['nullable', 'string', 'max:120'],
            'form.*.type' => ['nullable', Rule::in(array_keys(Pole::FIELD_TYPES))],
            'form.*.options_text' => ['nullable', 'string', 'max:3000'],
            'form.*.required' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.not_in' => 'Cette adresse est déjà utilisée par une autre page du site.',
        ], [
            'name' => 'nom du pôle', 'short' => 'nom court', 'slug' => 'adresse de la page', 'excerpt' => 'résumé',
            'headline' => 'grand titre', 'tagline' => 'texte d\'introduction', 'image_file' => 'photo',
        ]);

        $data['offers'] = collect($data['offers'] ?? [])
            ->filter(fn ($o) => filled($o['title'] ?? null))
            ->map(fn ($o) => ['icon' => $o['icon'] ?? 'check', 'title' => trim($o['title']), 'text' => trim($o['text'] ?? '')])
            ->values()->all();

        $data['process'] = collect($data['process'] ?? [])
            ->filter(fn ($s) => filled($s['title'] ?? null))
            ->map(fn ($s) => ['title' => trim($s['title']), 'text' => trim($s['text'] ?? '')])
            ->values()->all();

        $data['form'] = $this->formFields($data['form'] ?? [], $pole->form ?? []);
        $data['illustration'] = ($data['illustration'] ?? null) ?: null;
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('image_file')) {
            $data['image'] = Media::replace($request->file('image_file'), 'poles', $pole->image);
        } elseif ($request->boolean('remove_image')) {
            Media::delete($pole->image);
            $data['image'] = null;
        }
        unset($data['image_file']);

        return $data;
    }

    /** Transforme les champs saisis (libellé + choix ligne par ligne) en définition de formulaire. */
    private function formFields(array $fields, array $previous): array
    {
        $previous = collect($previous)->keyBy('name');
        $out = [];
        $used = ['name', 'phone', 'email', 'company', 'message', 'pole', 'consent', 'form', 'website'];

        foreach (array_values($fields) as $i => $field) {
            $label = trim((string) ($field['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $type = $field['type'] ?? 'select';

            $name = $field['name'] ?: Str::slug($label, '_');
            $name = Str::limit(preg_replace('/[^a-z0-9_]/', '', Str::lower($name)) ?: 'champ', 40, '');
            $candidate = $name;
            $n = 2;
            while (in_array($candidate, $used, true)) {
                $candidate = $name.'_'.$n++;
            }
            $used[] = $candidate;

            $definition = [
                'name' => $candidate,
                'label' => $label,
                'type' => $type,
                'required' => (bool) ($field['required'] ?? false),
            ];

            if (in_array($type, ['select', 'checkboxes'], true)) {
                $options = [];
                foreach (preg_split('/\r?\n/', (string) ($field['options_text'] ?? '')) as $line) {
                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }
                    // même libellé qu'avant → même identifiant (les anciennes demandes restent lisibles)
                    $known = array_search($line, Pole::optionsMap($previous->get($candidate)['options'] ?? []), true);
                    $key = $known !== false ? $known : (Str::slug($line, '_') ?: 'choix');
                    $k = $key;
                    $m = 2;
                    while (isset($options[$k])) {
                        $k = $key.'_'.$m++;
                    }
                    $options[$k] = $line;
                }
                if (! $options) {
                    continue; // une liste sans choix n'a pas de sens
                }
                $definition['options'] = Pole::optionsList($options);
            }
            if ($type === 'number') {
                $definition['min'] = 0;
                $definition['max'] = 100000;
            }

            $out[] = $definition;
        }

        return $out;
    }

    private function uniqueKey(string $base): string
    {
        $key = Str::limit(Str::slug($base, '_'), 24, '') ?: 'pole';
        $candidate = $key;
        $n = 2;
        while (Pole::where('key', $candidate)->exists() || $candidate === 'general') {
            $candidate = $key.'_'.$n++;
        }

        return $candidate;
    }
}
