<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicEventPoster
{
    public const DIRECTORY = 'event-posters';

    /** @var array<string, int> */
    public const EXTENSION_IMAGE_TYPES = [
        'jpg' => IMAGETYPE_JPEG,
        'jpeg' => IMAGETYPE_JPEG,
        'png' => IMAGETYPE_PNG,
        'webp' => IMAGETYPE_WEBP,
    ];

    /** @var array<int, string> */
    public const SAFE_MIME_TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    public function isAvailable(?string $path, string $diskName = 'local'): bool
    {
        return $this->resolve($path, $diskName) !== null;
    }

    /**
     * Memvalidasi path dan konten berkas poster acara publik secara ketat.
     *
     * Mengembalikan metadata kanonik aman hanya jika path datar valid berada di dalam
     * direktori event-posters pada disk privat lokal yang dikonfigurasi, bukan symlink,
     * berformat raster yang diizinkan (JPEG/PNG/WebP), cocok antara ekstensi, magic bytes,
     * dan deteksi tipe gambar, serta memiliki dimensi positif.
     *
     * @return array{storage_path: string, real_path: string, mime: string, width: int, height: int, size: int}|null
     */
    public function resolve(?string $path, string $diskName = 'local'): ?array
    {
        $extension = $this->extractSafeExtension($path);
        if ($extension === null || ! is_string($path)) {
            return null;
        }

        $disk = Storage::disk($diskName);
        if (! $disk->exists($path)) {
            return null;
        }

        $candidatePath = $disk->path($path);
        if (is_link($disk->path(self::DIRECTORY)) || is_link($candidatePath)) {
            return null;
        }

        $diskRoot = realpath($disk->path(''));
        $posterDirectory = realpath($disk->path(self::DIRECTORY));
        $resolvedFile = realpath($candidatePath);

        if ($diskRoot === false || $posterDirectory === false || $resolvedFile === false) {
            return null;
        }

        if (! is_dir($posterDirectory) || ! is_file($resolvedFile) || ! is_readable($resolvedFile)) {
            return null;
        }

        // Tolak juga junction yang menunjuk ke folder privat lain pada disk yang sama.
        $expectedDirectory = rtrim($diskRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.self::DIRECTORY;
        if ($posterDirectory !== $expectedDirectory) {
            return null;
        }

        if (! self::isWithinDirectory($posterDirectory, $resolvedFile)) {
            return null;
        }

        $size = @filesize($resolvedFile);
        if (! is_int($size) || $size <= 0) {
            return null;
        }

        $expectedType = self::EXTENSION_IMAGE_TYPES[$extension];
        if (! $this->matchesImageSignature($resolvedFile, $expectedType)) {
            return null;
        }

        $imageInfo = @getimagesize($resolvedFile);
        if (! is_array($imageInfo)) {
            return null;
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        $detectedType = $imageInfo[2] ?? null;

        if ($width <= 0 || $height <= 0 || $detectedType !== $expectedType) {
            return null;
        }

        $mime = self::SAFE_MIME_TYPES[$detectedType] ?? null;
        if ($mime === null) {
            return null;
        }

        return [
            'storage_path' => $path,
            'real_path' => $resolvedFile,
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
            'size' => $size,
        ];
    }

    /**
     * Memeriksa apakah path kandidat berada secara ketat di dalam batas direktori induk.
     * Menolak kecocokan awalan string saudara (mis. event-posters-lain/file.png).
     */
    public static function isWithinDirectory(string $directoryRealPath, string $candidateRealPath): bool
    {
        if ($directoryRealPath === '' || $candidateRealPath === '') {
            return false;
        }

        $normalizedDir = rtrim(str_replace('\\', '/', $directoryRealPath), '/');
        $normalizedCandidate = rtrim(str_replace('\\', '/', $candidateRealPath), '/');

        if (DIRECTORY_SEPARATOR === '\\') {
            $normalizedDir = strtolower($normalizedDir);
            $normalizedCandidate = strtolower($normalizedCandidate);
        }

        if ($normalizedDir === '' || $normalizedCandidate === $normalizedDir) {
            return false;
        }

        return str_starts_with($normalizedCandidate, $normalizedDir.'/');
    }

    private function extractSafeExtension(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (preg_match('/[\x00-\x1f\x7f\\\\:]/', $path) === 1 || str_contains($path, '..')) {
            return null;
        }

        if (preg_match('/\Aevent-posters\/[A-Za-z0-9][A-Za-z0-9._-]*\.(jpg|jpeg|png|webp)\z/i', $path, $matches) !== 1) {
            return null;
        }

        return strtolower($matches[1]);
    }

    private function matchesImageSignature(string $filePath, int $expectedType): bool
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $header = fread($handle, 12);
        } finally {
            fclose($handle);
        }

        if (! is_string($header)) {
            return false;
        }

        return match ($expectedType) {
            IMAGETYPE_JPEG => strlen($header) >= 3 && substr($header, 0, 3) === "\xFF\xD8\xFF",
            IMAGETYPE_PNG => strlen($header) >= 8 && substr($header, 0, 8) === "\x89PNG\r\n\x1A\n",
            IMAGETYPE_WEBP => strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP',
            default => false,
        };
    }
}
