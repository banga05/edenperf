<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Pole;
use App\Models\Post;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Training;
use App\Support\Icons;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Textes et images des pages du site public, enregistrés dans la table settings.
 * Les valeurs par défaut sont dans config/eden.php (clé « settings »).
 */
class PageContentController extends Controller
{
    public const PAGES = [
        'accueil' => ['key' => 'home', 'title' => "Page d'accueil", 'text' => 'Bandeau, sections, « Pourquoi nous », méthode, appel final.', 'icon' => 'layout', 'url' => 'home'],
        'clients' => ['key' => 'clients', 'title' => 'Logos clients', 'text' => 'Bandeau « Ils nous font confiance » de l\'accueil.', 'icon' => 'users', 'url' => 'home'],
        'contact' => ['key' => 'contact_page', 'title' => 'Page Contact', 'text' => 'Titre, introduction, photo, titre du formulaire.', 'icon' => 'mail', 'url' => 'contact'],
        'publications' => ['key' => 'blog_page', 'title' => 'Page Publications', 'text' => "Titre et introduction du blog, titre du bloc sur l'accueil.", 'icon' => 'book', 'url' => 'blog.index'],
        'realisations' => ['key' => 'projects_page', 'title' => 'Page Réalisations', 'text' => 'Titre et introduction du portfolio.', 'icon' => 'briefcase', 'url' => 'projects'],
        'mentions-legales' => ['key' => 'legal_page', 'title' => 'Mentions légales', 'text' => 'Texte complet de la page.', 'icon' => 'book', 'url' => 'legal'],
        'confidentialite' => ['key' => 'privacy_page', 'title' => 'Politique de confidentialité', 'text' => 'Texte complet de la page.', 'icon' => 'shield', 'url' => 'privacy'],
        'referencement' => ['key' => 'seo', 'title' => 'Référencement Google', 'text' => 'Titre et description par défaut, image de partage.', 'icon' => 'search', 'url' => 'home'],
    ];

    public function index(): View
    {
        return view('admin.pages.index', ['pages' => self::PAGES]);
    }

    public function edit(string $page): View
    {
        $def = self::PAGES[$page] ?? abort(404);

        return view('admin.pages.'.$page, [
            'page' => $page,
            'def' => $def,
            'values' => Setting::get($def['key'], []),
            'overview' => $page === 'referencement' ? $this->seoOverview() : [],
        ]);
    }

    /**
     * Bilan Google de chaque page publiée : titre et description tels que Google les reçoit,
     * avec le lien pour les corriger. Mêmes règles de repli que les vues publiques.
     */
    private function seoOverview(): array
    {
        $row = fn (string $name, ?string $title, ?string $desc, string $url, string $edit, string $can) => [
            'name' => $name, 'title' => (string) $title, 'desc' => (string) $desc, 'url' => $url, 'edit' => $edit, 'can' => $can,
        ];

        return [
            'Pôles' => Pole::where('is_published', true)->orderBy('position')->get()
                ->map(fn ($p) => $row($p->name, $p->meta_title ?: $p->name, $p->meta_description ?: $p->excerpt,
                    route('pole.show', $p->slug), route('admin.poles.edit', $p), 'poles-gerer'))->all(),
            'Formations' => Training::published()->get()
                ->map(fn ($t) => $row($t->title, $t->meta_title ?: $t->title.' — Formation à Dakar', $t->meta_description ?: $t->summary,
                    route('trainings.show', $t), route('admin.trainings.edit', $t), 'formations-gerer'))->all(),
            'Réalisations' => Project::visible()->get()
                ->map(fn ($p) => $row($p->title, $p->meta_title ?: $p->title, $p->meta_description ?: $p->summary,
                    route('projects.show', $p), route('admin.projects.edit', $p), 'realisations-gerer'))->all(),
            'Publications' => Post::published()->latest('published_at')->get()
                ->map(fn ($p) => $row($p->title, $p->meta_title ?: $p->title, $p->meta_description ?: $p->excerpt,
                    route('blog.show', $p), route('admin.posts.edit', $p), 'publications-gerer'))->all(),
            'Modèles gratuits' => Download::visible()->get()
                ->map(fn ($d) => $row($d->title, $d->meta_title ?: $d->title.' — Modèle gratuit', $d->meta_description ?: $d->summary,
                    route('downloads.show', $d), route('admin.downloads.edit', $d), 'modeles-gerer'))->all(),
        ];
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $def = self::PAGES[$page] ?? abort(404);
        $current = Setting::get($def['key'], []);

        $value = match ($page) {
            'accueil' => $this->home($request, $current),
            'clients' => $this->clients($request),
            'contact' => $this->contact($request, $current),
            'publications' => $request->validate(['title' => ['required', 'string', 'max:160'], 'lead' => ['nullable', 'string', 'max:600'], 'home_title' => ['required', 'string', 'max:120']]),
            'realisations' => $request->validate(['title' => ['required', 'string', 'max:160'], 'lead' => ['nullable', 'string', 'max:600']]),
            'mentions-legales', 'confidentialite' => $request->validate(['body' => ['required', 'string', 'max:30000']]),
            'referencement' => $this->seo($request, $current),
        };

        Setting::put($def['key'], $value);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Enregistré. Le site est à jour.');
    }

    private function home(Request $request, array $current): array
    {
        $icons = Rule::in(array_keys(Icons::CHOICES));
        $text = fn (int $max, bool $required = false) => [$required ? 'required' : 'nullable', 'string', 'max:'.$max];

        $data = $request->validate([
            'hero_badge' => $text(120), 'hero_title' => $text(160, true), 'hero_highlight' => $text(60), 'hero_lead' => $text(600, true),
            'hero_cta' => $text(60, true), 'hero_cta2' => $text(60),
            'hero_points' => ['nullable', 'array', 'max:4'], 'hero_points.*' => $text(60),
            'clients_title' => $text(80), 'clients_text' => $text(120),
            'hero_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hero_image_2_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_hero_image_2' => ['nullable', 'boolean'],
            'audience_eyebrow' => $text(60), 'audience_title' => $text(160), 'audience_lead' => $text(600),
            'audience_items' => ['nullable', 'array', 'max:6'], 'audience_items.*.title' => $text(80), 'audience_items.*.text' => $text(300),
            'audience_items.*.pole' => ['nullable', Rule::in(array_keys(Poles::all()))], 'audience_items.*.image' => ['nullable', 'string', 'max:255'],
            'audience_items.*.image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'services_eyebrow' => $text(60), 'services_title' => $text(160, true), 'services_highlight' => $text(60), 'services_lead' => $text(600),
            'why_eyebrow' => $text(60), 'why_title' => $text(160, true), 'why_lead' => $text(800), 'why_badge' => $text(60),
            'why_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'why_items' => ['nullable', 'array', 'max:6'], 'why_items.*.icon' => ['nullable', $icons], 'why_items.*.title' => $text(120), 'why_items.*.text' => $text(600),
            'method_eyebrow' => $text(60), 'method_title' => $text(160, true), 'method_lead' => $text(600),
            'method_steps' => ['nullable', 'array', 'max:6'], 'method_steps.*.icon' => ['nullable', $icons], 'method_steps.*.title' => $text(120), 'method_steps.*.text' => $text(600),
            'testimonials_eyebrow' => $text(60), 'testimonials_title' => $text(160, true), 'testimonials_lead' => $text(600),
            'faq_title' => $text(160, true), 'faq_lead' => $text(600),
            'cta_title' => $text(160, true), 'cta_text' => $text(600),
        ], [], [
            'hero_title' => 'grand titre', 'hero_lead' => 'texte du bandeau', 'hero_cta' => 'bouton principal',
            'services_title' => 'titre des pôles', 'why_title' => 'titre « Pourquoi nous »', 'method_title' => 'titre de la méthode',
            'testimonials_title' => 'titre des témoignages', 'faq_title' => 'titre de la FAQ', 'cta_title' => 'titre de l\'appel final',
            'why_image_file' => 'photo',
        ]);

        $data['hero_points'] = array_values(array_filter(array_map('trim', $data['hero_points'] ?? [])));
        foreach (['why_items', 'method_steps'] as $list) {
            $data[$list] = collect($data[$list] ?? [])->filter(fn ($i) => filled($i['title'] ?? null))
                ->map(fn ($i) => ['icon' => $i['icon'] ?? 'check', 'title' => trim($i['title']), 'text' => trim($i['text'] ?? '')])
                ->values()->all();
        }

        // Photos du bandeau
        foreach (['hero_image', 'hero_image_2'] as $key) {
            $data[$key] = $current[$key] ?? null;
            if ($request->hasFile($key.'_file')) {
                $data[$key] = Media::replace($request->file($key.'_file'), 'pages', $data[$key]);
            }
            unset($data[$key.'_file']);
        }
        if ($request->boolean('remove_hero_image_2')) {
            Media::delete($data['hero_image_2']);
            $data['hero_image_2'] = '';
        }
        unset($data['remove_hero_image_2']);

        // « Pour qui ? » : une photo par carte (on ne garde que des images déjà connues)
        $knownImages = collect($current['audience_items'] ?? [])->pluck('image')
            ->merge(collect(config('eden.settings.home.audience_items', []))->pluck('image'))->filter()->all();
        $items = [];
        foreach ($data['audience_items'] ?? [] as $i => $item) {
            if (! filled($item['title'] ?? null)) {
                continue;
            }
            $image = in_array($item['image'] ?? null, $knownImages, true) ? $item['image'] : null;
            if ($request->hasFile("audience_items.$i.image_file")) {
                $image = Media::replace($request->file("audience_items.$i.image_file"), 'pages', $image);
            }
            $items[] = ['image' => $image, 'title' => trim($item['title']), 'text' => trim($item['text'] ?? ''), 'pole' => $item['pole'] ?? null];
        }
        $data['audience_items'] = $items;

        $data['why_image'] = $current['why_image'] ?? null;
        if ($request->hasFile('why_image_file')) {
            $data['why_image'] = Media::replace($request->file('why_image_file'), 'pages', $data['why_image']);
        }
        unset($data['why_image_file']);

        return array_map(fn ($v) => $v ?? '', $data);
    }

    private function clients(Request $request): array
    {
        $request->validate([
            'clients' => ['nullable', 'array', 'max:12'],
            'clients.*.name' => ['nullable', 'string', 'max:120'],
            'clients.*.logo' => ['nullable', 'string', 'max:255'],
            'clients.*.logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], ['clients.*.logo_file' => 'logo']);

        $before = collect(Setting::get('clients', []))->pluck('logo')->filter()->all();
        $out = [];
        foreach (array_values($request->input('clients', [])) as $i => $client) {
            $logo = $client['logo'] ?? null;
            if ($file = $request->file("clients.$i.logo_file")) {
                $logo = Media::replace($file, 'clients', null, 600);
            }
            if (blank($client['name'] ?? null) && blank($logo)) {
                continue;
            }
            $out[] = ['name' => trim((string) ($client['name'] ?? '')), 'logo' => $logo];
        }

        // Supprime les fichiers de logos retirés (envoyés depuis le back-office uniquement)
        foreach (array_diff($before, array_column($out, 'logo')) as $old) {
            Media::delete($old);
        }

        return $out;
    }

    private function contact(Request $request, array $current): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'lead' => ['nullable', 'string', 'max:600'],
            'form_title' => ['required', 'string', 'max:120'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [], ['image_file' => 'photo', 'form_title' => 'titre du formulaire']);

        $data['image'] = $current['image'] ?? null;
        if ($request->hasFile('image_file')) {
            $data['image'] = Media::replace($request->file('image_file'), 'pages', $data['image']);
        } elseif ($request->boolean('remove_image')) {
            Media::delete($data['image']);
            $data['image'] = null;
        }
        unset($data['image_file']);

        return $data;
    }

    private function seo(Request $request, array $current): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:300'],
            'og_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [], ['title' => 'titre', 'description' => 'description', 'og_image_file' => 'image de partage']);

        $data['og_image'] = $current['og_image'] ?? null;
        if ($request->hasFile('og_image_file')) {
            $data['og_image'] = Media::replace($request->file('og_image_file'), 'pages', $data['og_image'], 1200, 'jpg');
        }
        unset($data['og_image_file']);

        return $data;
    }
}
