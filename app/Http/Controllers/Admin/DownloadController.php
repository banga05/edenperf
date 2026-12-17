<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Modèles gratuits à télécharger (back-office → Contenu du site → Modèles gratuits). */
class DownloadController extends Controller
{
    /** Types de fichiers acceptés. */
    public const MIMES = 'xlsx,xlsm,xls,pdf,zip,docx,pptx';

    public function index(): View
    {
        return view('admin.downloads.index', [
            'downloads' => Download::query()->withCount([
                'leads',
                'leads as new_leads_count' => fn ($q) => $q->where('status', 'nouveau'),
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paye'),
                'orders as pending_orders_count' => fn ($q) => $q->where('status', 'en_attente'),
            ])->orderBy('position')->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.downloads.form', ['download' => new Download(['is_published' => true, 'pole' => 'dashboards'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $download = Download::create($this->validated($request, new Download));

        return redirect()->route('admin.downloads.edit', $download)->with('success', 'Modèle créé.');
    }

    /** Télécharger le fichier du modèle depuis le back-office (disque privé). Non compté dans les statistiques. */
    public function file(Download $download): StreamedResponse
    {
        abort_unless($download->file_path && Storage::disk('local')->exists($download->file_path), 404, 'Fichier introuvable : envoyez-le à nouveau.');

        return Storage::disk('local')->download($download->file_path, $download->file_name ?: basename($download->file_path));
    }

    public function edit(Download $download): View
    {
        return view('admin.downloads.form', [
            'download' => $download->loadCount('leads'),
        ]);
    }

    public function update(Request $request, Download $download): RedirectResponse
    {
        $download->update($this->validated($request, $download));

        return redirect()->route('admin.downloads.edit', $download)->with('success', 'Modèle enregistré.');
    }

    public function destroy(Download $download): RedirectResponse
    {
        Media::delete($download->image);
        if ($download->file_path) {
            Storage::disk(Download::DISK)->delete($download->file_path);
        }
        // Les prospects restent dans les demandes (le lien vers le modèle est simplement retiré)
        $download->delete();

        return redirect()->route('admin.downloads.index')->with('success', 'Modèle supprimé.');
    }

    private function validated(Request $request, Download $download): array
    {
        $request->merge([
            'slug' => Str::slug($request->input('slug') ?: $request->input('title')),
            // « 5 000 », « 5000 F » → 5000 ; vide ou 0 = gratuit
            'price' => preg_replace('/\D/', '', (string) $request->input('price')) ?: null,
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('downloads', 'slug')->ignore($download->id), Rule::notIn(['fichier'])],
            'pole' => ['nullable', Rule::in(array_keys(Poles::all()))],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:50000'],
            'features_text' => ['nullable', 'string', 'max:5000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            // Fichier obligatoire pour mettre en ligne (vérifié plus bas)
            'file' => ['nullable', 'file', 'mimes:'.self::MIMES, 'max:20480'],
        ], [
            'file.mimes' => 'Le fichier doit être un Excel (.xlsx, .xlsm, .xls), un PDF, un Word, un PowerPoint ou un ZIP.',
            'file.max' => 'Le fichier ne doit pas dépasser 20 Mo.',
        ], [
            'title' => 'titre', 'price' => 'prix', 'slug' => 'adresse (slug)', 'summary' => 'résumé', 'body' => 'description',
            'image_file' => 'image', 'file' => 'fichier',
        ]);

        $data['features'] = collect(preg_split(self::LIST_LINES, (string) ($data['features_text'] ?? '')))->map(fn ($l) => trim($l, " \t-•"))->filter()->values()->all();
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['price'] = ($data['price'] ?? 0) > 0 ? (int) $data['price'] : null;
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('image_file')) {
            $data['image'] = Media::replace($request->file('image_file'), 'modeles', $download->image);
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $original = $file->getClientOriginalName();
            $name = (Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'modele').'.'.Str::lower($file->getClientOriginalExtension());
            $data['file_path'] = $file->storeAs(Download::FOLDER, Str::lower(Str::random(8)).'-'.$name, Download::DISK);
            $data['file_name'] = $name;
            $data['file_size'] = $file->getSize();
            if ($download->file_path) {
                Storage::disk(Download::DISK)->delete($download->file_path);
            }
        }

        if ($data['is_published'] && empty($data['file_path']) && ! $download->file_path) {
            $data['is_published'] = false;
            session()->flash('warning', 'Ajoutez le fichier à télécharger pour pouvoir mettre ce modèle en ligne : il reste masqué pour le moment.');
        }

        unset($data['features_text'], $data['image_file'], $data['file']);

        return $data;
    }
}
