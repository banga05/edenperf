<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Media;
use App\Support\MediaLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Médiathèque (back-office → Contenu du site → Médiathèque) : toutes les images du site,
 * envoi de nouvelles images, copie de l'adresse, suppression des images inutilisées.
 * Le sélecteur « Insérer une image » des textes (articles, réalisations, modèles) utilise picker() et store().
 */
class MediaController extends Controller
{
    /** Peuvent choisir / envoyer une image depuis un texte, sans gérer toute la médiathèque. */
    private const INSERT_ABILITIES = ['mediatheque-gerer', 'publications-gerer', 'realisations-gerer', 'modeles-gerer'];

    public function index(): View
    {
        $usages = MediaLibrary::usages();
        $files = MediaLibrary::files()->map(fn ($f) => $f + ['uses' => $usages[$f['path']] ?? []]);

        return view('admin.media.index', [
            'files' => $files,
            'totalSize' => $files->sum('size'),
        ]);
    }

    /** Liste JSON pour le sélecteur « Insérer une image ». */
    public function picker(): JsonResponse
    {
        abort_unless(Gate::any(self::INSERT_ABILITIES), 403);

        return response()->json(MediaLibrary::files()->map(fn ($f) => [
            'name' => $f['name'], 'url' => $f['url'], 'src' => $f['src'], 'folder' => $f['folder_label'],
        ])->values());
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless(Gate::any(self::INSERT_ABILITIES), 403);

        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'files.required' => 'Choisissez au moins une image.',
            'files.max' => '20 images au maximum par envoi.',
            'files.*.image' => 'Seules les images sont acceptées (JPG, PNG ou WebP).',
            'files.*.mimes' => 'Seules les images JPG, PNG ou WebP sont acceptées.',
            'files.*.max' => 'Une image dépasse 5 Mo.',
        ]);

        $saved = [];
        foreach ($request->file('files') as $file) {
            $path = Media::replace($file, MediaLibrary::FOLDER);
            $saved[] = $path;
            Audit::log('created', label: basename($path), module: 'Médiathèque');
        }

        if ($request->expectsJson()) {
            $disk = Storage::disk('public');

            return response()->json(array_map(fn ($p) => [
                'name' => basename($p), 'url' => $disk->url($p), 'src' => '/storage/'.$p, 'folder' => MediaLibrary::FOLDERS[MediaLibrary::FOLDER],
            ], $saved));
        }

        $n = count($saved);

        return back()->with('success', $n > 1 ? "$n images ajoutées à la médiathèque." : 'Image ajoutée à la médiathèque.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $path = (string) $request->input('path');
        abort_unless(MediaLibrary::isLibraryPath($path), 404);

        $uses = MediaLibrary::usages()[$path] ?? [];
        if ($uses) {
            return back()->withErrors(['media' => 'Cette image est encore utilisée ('.implode(', ', array_column($uses, 'label')).') : retirez-la d\'abord de ces pages.']);
        }

        Media::delete($path);
        Audit::log('deleted', label: basename($path), module: 'Médiathèque');

        return back()->with('success', 'Image supprimée.');
    }
}
