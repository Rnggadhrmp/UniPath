<?php

namespace App\Services;

use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class LostFoundMedia
{
    public const LABELS = ['brand' => 'Merek', 'color' => 'Warna', 'features' => 'Ciri-ciri khusus'];

    public static function enabled(): bool
    {
        return Schema::hasColumn('lost_found_items', 'item_media');
    }

    public static function rules(): array
    {
        if (! self::enabled()) {
            return array_fill_keys(['photos', ...array_keys(self::LABELS)], ['prohibited']);
        }

        return [
            'brand' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:60'],
            'features' => ['nullable', 'string', 'max:300'],
            'photos' => ['sometimes', 'array', 'list', 'max:3', 'prohibits:photo'],
            'photos.*' => ['bail', 'required', 'file', 'max:5120', 'extensions:jpg,jpeg,png,webp',
                'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
        ];
    }

    public static function paths(array $image): array
    {
        $stem = 'lost-found/gallery/'.$image['key'];
        return [$stem.'.'.$image['ext'], $stem.'-thumb.'.$image['ext']];
    }

    // Decode and re-encode pixels. Never copy client filenames, EXIF or embedded payloads.
    private function encode(UploadedFile $file, array &$written, bool $legacy): array
    {
        $size = @getimagesize($file->getPathname());
        if (! $size || $file->getSize() > 5242880 || max($size[0], $size[1]) > 4096
            || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
            || $file->getMimeType() !== $size['mime']) {
            throw ValidationException::withMessages(['photos' => 'Periksa format, ukuran dan dimensi foto.']);
        }
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages(['photos' => 'Foto rusak atau tidak dapat dibaca.']);
        }
        if ($size['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getPathname())['Orientation'] ?? 1;
            if (in_array($orientation, [2, 4, 5, 7])) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) { 3, 4 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
            if ($angle) {
                $source = imagerotate($source, $angle, 0);
            }
        }
        $ext = $legacy ? substr($size['mime'], 6) : (function_exists('imagewebp') ? 'webp' : 'jpeg');
        $image = ['id' => (string) Str::uuid(), 'key' => bin2hex(random_bytes(20)), 'ext' => $ext];
        foreach (self::paths($image) as $i => $path) {
            if ($legacy && $i) {
                break;
            }
            $scale = min(1, ($i ? 360 : 1600) / max(imagesx($source), imagesy($source)));
            $w = max(1, (int) round(imagesx($source) * $scale));
            $h = max(1, (int) round(imagesy($source) * $scale));
            $out = imagecreatetruecolor($w, $h);
            imagefill($out, 0, 0, 0xffffff);
            imagecopyresampled($out, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));
            ob_start();
            try {
                $ok = match ($ext) {
                    'webp' => imagewebp($out, null, 82),
                    'png' => imagepng($out),
                    default => imagejpeg($out, null, 85),
                };
                $bytes = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $written[] = $path;
            if (! $ok || ! $bytes || ! Storage::disk('local')->put($path, $bytes)) {
                throw ValidationException::withMessages(['photos' => 'Foto gagal disimpan. Silakan coba kembali.']);
            }
        }

        return $image;
    }

    public function submit(LostFoundWorkflow $workflow, User $user, array $data, ?string $submission = null): LostFoundItem
    {
        $written = [];
        $images = [];
        $fields = array_filter(Arr::only($data, array_keys(self::LABELS)), fn ($value) => filled($value));
        try {
            $legacy = isset($data['photo']);
            foreach ($legacy ? [$data['photo']] : ($data['photos'] ?? []) as $file) {
                $images[] = $this->encode($file, $written, $legacy);
            }
            $media = $legacy ? array_filter(compact('fields')) : array_filter(compact('fields', 'images'));
            $item = $workflow->submitItem($user, $data, $legacy ? $written[0] : null,
                $legacy ? 'image/'.$images[0]['ext'] : null, $submission, $media);
            if (! $legacy && $images && $item->gallery(false) !== $images) {
                // An idempotent portal retry returned the previously committed report.
                Storage::disk('local')->delete($written);
            }

            return $item;
        } catch (Throwable $e) {
            if ($written) {
                Storage::disk('local')->delete($written);
            }
            if ($e instanceof \Error || $e instanceof \League\Flysystem\FilesystemException) {
                throw ValidationException::withMessages(['photos' => 'Pemrosesan foto gagal. Silakan coba lagi.']);
            }
            throw $e;
        }
    }
}
