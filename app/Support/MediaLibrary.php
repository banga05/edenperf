<?php

namespace App\Support;

use App\Http\Controllers\Admin\PageContentController;
use App\Models\Download;
use App\Models\Pole;
use App\Models\Post;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\Training;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Médiathèque : toutes les images envoyées depuis le back-office (disque « public »),
 * avec l'endroit où chacune est utilisée. Pas de table : la liste est lue sur le disque,
 * elle reste donc toujours à jour, quel que soit l'écran qui a envoyé l'image.
 */
class MediaLibrary
{
    /** Dossier des images envoyées directement dans la médiathèque. */
    public const FOLDER = 'mediatheque';

    /** Dossier => libellé (dossiers créés par les différents écrans du back-office). */
    public const FOLDERS = [
        'mediatheque' => 'Médiathèque',
        'publications' => 'Publications',
        'realisations' => 'Réalisations',
        'poles' => 'Pôles',
        'formations' => 'Formations',
        'pages' => 'Pages du site',
        'clients' => 'Logos clients',
        'modeles' => 'Modèles gratuits',
    ];

    /** Photos de l'équipe : gérées depuis les comptes, pas dans la médiathèque. */
    private const HIDDEN = ['equipe', Media::VARIANTS];

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * Images du disque, la plus récente d'abord.
     *
     * @return Collection<int, array{path: string, name: string, folder: string, folder_label: string, url: string, src: string, size: int, width: ?int, height: ?int, modified: int}>
     */
    public static function files(): Collection
    {
        $disk = Storage::disk('public');

        return collect($disk->allFiles())
            ->filter(fn (string $p) => in_array(strtolower(pathinfo($p, PATHINFO_EXTENSION)), self::EXTENSIONS, true))
            ->reject(fn (string $p) => in_array(Str::before($p, '/'), self::HIDDEN, true) || str_starts_with(basename($p), '.'))
            ->map(function (string $p) use ($disk) {
                $folder = str_contains($p, '/') ? Str::before($p, '/') : '';
                $size = @getimagesize($disk->path($p)) ?: [null, null];

                return [
                    'path' => $p,
                    'name' => basename($p),
                    'folder' => $folder,
                    'folder_label' => self::FOLDERS[$folder] ?? ($folder ?: 'Autres'),
                    'url' => $disk->url($p),
                    'src' => '/storage/'.$p, // adresse relative : valable en local comme en ligne
                    'size' => (int) $disk->size($p),
                    'width' => $size[0],
                    'height' => $size[1],
                    'modified' => (int) $disk->lastModified($p),
                ];
            })
            ->sortByDesc('modified')
            ->values();
    }

    /** Le chemin désigne-t-il une image de la médiathèque (et pas un fichier quelconque) ? */
    public static function isLibraryPath(string $path): bool
    {
        return ! str_contains($path, '..')
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true)
            && ! in_array(Str::before($path, '/'), self::HIDDEN, true)
            && Storage::disk('public')->exists($path);
    }

    /**
     * Où chaque image est utilisée : chemin => [[label, url de modification]].
     *
     * @return array<string, array<int, array{label: string, url: string}>>
     */
    public static function usages(): array
    {
        $uses = [];
        $add = function (?string $path, string $label, string $url) use (&$uses) {
            if ($path && ! in_array($label, array_column($uses[$path] ?? [], 'label'), true)) {
                $uses[$path][] = ['label' => $label, 'url' => $url];
            }
        };
        // Images insérées dans un texte (Markdown) : « /storage/dossier/image.webp », adresse complète ou non
        $inText = fn (?string $text) => $text && preg_match_all('#/storage/([A-Za-z0-9._/-]+)#', $text, $m) ? $m[1] : [];

        foreach (Post::query()->get(['id', 'slug', 'title', 'cover', 'body']) as $post) {
            $url = route('admin.posts.edit', $post);
            foreach ([$post->cover, ...$inText($post->body)] as $path) {
                $add($path, 'Article « '.$post->title.' »', $url);
            }
        }
        foreach (Project::query()->get(['id', 'slug', 'title', 'cover', 'cover_mobile', 'gallery', 'body']) as $project) {
            $url = route('admin.projects.edit', $project);
            foreach ([$project->cover, $project->cover_mobile, ...array_column($project->gallery ?? [], 'image'), ...$inText($project->body)] as $path) {
                $add($path, 'Réalisation « '.$project->title.' »', $url);
            }
        }
        foreach (Training::query()->get(['id', 'slug', 'title', 'cover', 'description']) as $training) {
            $url = route('admin.trainings.edit', $training);
            foreach ([$training->cover, ...$inText($training->description)] as $path) {
                $add($path, 'Formation « '.$training->title.' »', $url);
            }
        }
        foreach (Pole::query()->get() as $pole) {
            $add($pole->image, 'Pôle « '.$pole->name.' »', route('admin.poles.edit', $pole));
        }
        foreach (Testimonial::query()->get(['id', 'name', 'logo']) as $testimonial) {
            $add($testimonial->logo, 'Témoignage de '.$testimonial->name, route('admin.testimonials.edit', $testimonial));
        }
        foreach (Download::query()->get() as $download) {
            $url = route('admin.downloads.edit', $download);
            foreach ([$download->image, ...$inText($download->body)] as $path) {
                $add($path, 'Modèle « '.$download->title.' »', $url);
            }
        }

        // Réglages (pages du site, image de partage, logos clients…) : toutes les valeurs texte, à tout niveau
        $pages = collect(PageContentController::PAGES)->mapWithKeys(fn ($def, $slug) => [$def['key'] => [$def['title'], route('admin.pages.edit', $slug)]]);
        foreach (Setting::query()->get(['key', 'value']) as $setting) {
            [$label, $url] = $pages[$setting->key] ?? ['Paramètres', route('admin.settings.edit')];
            $values = is_array($setting->value) ? $setting->value : [$setting->value];
            array_walk_recursive($values, function ($value) use ($add, $inText, $label, $url) {
                if (! is_string($value) || $value === '') {
                    return;
                }
                $direct = preg_match('#^[\w/.-]+\.(jpe?g|png|webp|gif)$#i', $value) ? [$value] : [];
                foreach ([...$direct, ...$inText($value)] as $path) {
                    $add($path, $label, $url);
                }
            });
        }

        return $uses;
    }

    public static function humanSize(int $bytes): string
    {
        return $bytes >= 1_048_576
            ? number_format($bytes / 1_048_576, 1, ',', ' ').' Mo'
            : max(1, (int) round($bytes / 1024)).' Ko';
    }
}
