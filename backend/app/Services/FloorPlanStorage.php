<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Floor;
use Illuminate\Support\Facades\Storage;

class FloorPlanStorage
{
    public const DIRECTORY = 'admin-floorplans';

    public function uploadBlocker(Building $building, Floor $floor): ?string
    {
        if ($building->isLegacyNavigationArchive()) {
            return 'Denah arsip hanya dapat dilihat.';
        }

        if ($floor->navigationNodes()->withTrashed()->exists()) {
            return 'Lantai memiliki data graf. Tinjau kesesuaian denah dan geometri graf melalui alur peninjauan navigasi sebelum mengganti gambar.';
        }

        if ($floor->is_active) {
            return 'Unggah atau penggantian hanya tersedia untuk lantai nonaktif. Tinjau status lantai melalui alur pengelolaan navigasi.';
        }

        return null;
    }

    public function rasterMetadata(?string $path): ?array
    {
        if (! $path || preg_match('~[\\\\:\x00-\x1f]|(?:^|/)\.\.?(?:/|$)|^/~', $path)) {
            return null;
        }

        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        $file = realpath($disk->path($path));

        if ($root === false || $file === false || ! str_starts_with($file, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $image = @getimagesize($file);
        if (! $image || ! in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return ['width' => $image[0], 'height' => $image[1], 'mime' => $image['mime'], 'file' => $file];
    }

    public function isSupportedByPublicGraph(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '' || str_contains($path, "\0")) {
            return false;
        }

        $normalized = strtolower(str_replace('\\', '/', $path));
        if (str_starts_with($normalized, '/') || preg_match('/^[a-z]:/', $normalized)
            || in_array('..', explode('/', $normalized), true)) {
            return false;
        }

        if ($this->isAdminPrivatePath($path)) {
            return preg_match('~^admin-floorplans/[0-9a-f-]{36}\.(png|jpg|webp)$~D', $path)
                && $this->rasterMetadata($path) !== null;
        }

        $disk = Storage::disk('local');

        return $disk->exists($path)
            && in_array($disk->mimeType($path), ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'], true);
    }

    public function isAdminPrivatePath(?string $path): bool
    {
        return is_string($path)
            && str_starts_with(strtolower(str_replace('\\', '/', $path)), self::DIRECTORY.'/');
    }

    public function discardIfUnused(?string $path): void
    {
        if ($path === null || ! preg_match('~^admin-floorplans/[0-9a-f-]{36}\.(png|jpg|webp)$~D', $path)) {
            return;
        }

        try {
            if (! Floor::withTrashed()->where('floorplan_path', $path)->exists()) {
                if (! Storage::disk('local')->delete($path)) {
                    logger()->warning('Berkas denah lama atau sementara gagal dibersihkan.');
                }
            }
        } catch (\Throwable) {
            logger()->warning('Pembersihan denah ditunda karena referensi berkas tidak dapat diperiksa.');
        }
    }
}
