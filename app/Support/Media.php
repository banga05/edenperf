<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Images du site : soit fournies avec le site (« images/... » dans public/),
 * soit envoyées depuis le back-office (disque « public » → /storage/...).
 */
class Media
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/') ? asset($path) : Storage::disk('public')->url($path);
    }

    /** Enregistre une image envoyée et supprime l'ancienne si elle venait du back-office. */
    public static function replace(UploadedFile $file, string $folder, ?string $old = null): string
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $path = $file->storeAs($folder, $name.'-'.Str::lower(Str::random(6)).'.'.$file->extension(), 'public');
        self::delete($old);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
