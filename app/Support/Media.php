<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Images du site : soit fournies avec le site (« images/... » dans public/),
 * soit envoyées depuis le back-office (disque « public » → /storage/...).
 *
 * Les images envoyées sont réduites automatiquement (côté le plus long ≤ $maxSize px)
 * et converties en WebP (ou JPEG pour l'image de partage des réseaux sociaux).
 * En cas de souci (format inattendu, image trop grande pour la mémoire), le fichier
 * d'origine est gardé tel quel : l'envoi ne doit jamais échouer à cause de ça.
 */
class Media
{
    /** Taille maximale par défaut (px, côté le plus long). */
    public const MAX_SIZE = 1920;

    /** Au-delà (en pixels), on ne tente pas de traiter l'image (mémoire du serveur limitée). */
    private const MAX_PIXELS = 40_000_000;

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/') ? asset($path) : Storage::disk('public')->url($path);
    }

    /**
     * Enregistre une image envoyée (réduite et compressée) et supprime l'ancienne si elle venait du back-office.
     *
     * @param  string  $format  « webp » (par défaut) ou « jpg » (images de partage : mieux reconnues par WhatsApp/Facebook)
     */
    public static function replace(UploadedFile $file, string $folder, ?string $old = null, int $maxSize = self::MAX_SIZE, string $format = 'webp'): string
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $base = $folder.'/'.$name.'-'.Str::lower(Str::random(6));

        $optimized = self::optimize($file, $maxSize, $format);
        if ($optimized !== null) {
            $path = $base.'.'.$format;
            Storage::disk('public')->put($path, $optimized);
        } else {
            $path = $file->storeAs($folder, basename($base).'.'.$file->extension(), 'public');
        }

        self::delete($old);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Contenu de l'image réduite et compressée, ou null pour garder l'original. */
    private static function optimize(UploadedFile $file, int $maxSize, string $format): ?string
    {
        if (! function_exists('imagecreatefromstring') || ($format === 'webp' && ! function_exists('imagewebp'))) {
            return null;
        }

        try {
            $info = @getimagesize($file->getRealPath());
            if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                return null;
            }
            [$width, $height] = $info;
            if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
                return null;
            }

            $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
            if (! $image) {
                return null;
            }

            // Photos de téléphone : remettre dans le bon sens.
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
                    3 => 180, 6 => -90, 8 => 90, default => 0,
                };
                if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0))) {
                    imagedestroy($image);
                    $image = $rotated;
                }
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $ratio = min(1, $maxSize / max($width, $height));
            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));

            $canvas = imagecreatetruecolor($newWidth, $newHeight);
            if ($format === 'jpg') {
                imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // pas de transparence en JPEG
            } else {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            }
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);

            ob_start();
            $ok = $format === 'jpg' ? imagejpeg($canvas, null, 82) : imagewebp($canvas, null, 80);
            $data = ob_get_clean();
            imagedestroy($canvas);

            if (! $ok || ! $data) {
                return null;
            }

            // Déjà petite et bien compressée : inutile de la réenregistrer plus lourde.
            if ($ratio === 1 && strlen($data) >= $file->getSize() && self::extensionOf($info[2]) === $format) {
                return null;
            }

            return $data;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private static function extensionOf(int $type): string
    {
        return match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_WEBP => 'webp',
            default => 'png',
        };
    }
}
