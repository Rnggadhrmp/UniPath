<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class StudentPhoto
{
    public function disk()
    {
        return Storage::disk('local');
    }

    private function safe(string $path): bool
    {
        $dir = dirname($this->disk()->path($path));

        return ! is_link(dirname($dir)) && ! is_link($dir) && ! is_link($this->disk()->path($path));
    }

    public function owned(User $user, ?string $path): bool
    {
        return $path && preg_match('#^student-avatars/'.$user->id.'/[a-f0-9]{48}\.jpg$#D', $path) && $this->safe($path) && $this->disk()->exists($path);
    }

    public function encode(UploadedFile $file): string
    {
        $image = function_exists('imagecreatefromstring') ? @imagecreatefromstring($file->get()) : false;
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'Gambar tidak dapat dibaca. Pilih JPG atau PNG lain.']);
        }
        $scale = min(1, 768 / max(imagesx($image), imagesy($image)));
        $w = max(1, (int) (imagesx($image) * $scale));
        $h = max(1, (int) (imagesy($image) * $scale));
        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));
        ob_start();
        try {
            imagejpeg($canvas, null, 90);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $bytes) {
            throw ValidationException::withMessages(['photo' => 'Gambar tidak dapat diproses.']);
        }

        return $bytes;
    }

    public function store(string $path, string $jpeg): void
    {
        if (! $this->safe($path) || ! $this->disk()->put($path, $jpeg, 'private')) {
            throw new \RuntimeException('Penyimpanan foto tidak tersedia.');
        }
    }

    public function cleanup(User $user, ?string $path): void
    {
        try {
            if ($this->owned($user, $path) && ! User::withTrashed()->where('avatar_path', $path)->exists()) {
                if (! $this->disk()->delete($path)) {
                    logger()->warning('Foto profil lama belum terhapus.');
                }
            }
        } catch (\Throwable) {
            logger()->warning('Pembersihan foto profil tertunda.');
        }
    }
}
