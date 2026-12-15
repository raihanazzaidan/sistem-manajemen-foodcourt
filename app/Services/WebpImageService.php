<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WebpImageService
{
    /**
     * Mengonversi file gambar menjadi format WebP
     *
     * @throws ValidationException
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        int $quality = 82,
        int $maxDimension = 1600,
        string $disk = 'public',
        string $fieldName = 'foto',
        ?string $prefix = null
    ): string {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('Ekstensi PHP GD dengan dukungan WebP belum aktif di server.');
        }

        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                $fieldName => ['File gambar tidak dapat dibaca oleh server.'],
            ]);
        }

        $binary = file_get_contents($realPath);

        if ($binary === false) {
            throw ValidationException::withMessages([
                $fieldName => ['Gagal membaca isi file gambar yang diunggah.'],
            ]);
        }

        $image = @imagecreatefromstring($binary);

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages([
                $fieldName => ['Format gambar tidak didukung atau file rusak.'],
            ]);
        }

        $image = $this->normalizeOrientation($image, $realPath, $file->getMimeType());
        $image = $this->prepareTrueColorAlpha($image);
        $image = $this->resizeProportionally($image, $maxDimension);

        $tempOutput = tempnam(sys_get_temp_dir(), 'webp_');

        if ($tempOutput === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk konversi WebP.');
        }

        try {
            $encoded = imagewebp($image, $tempOutput, max(1, min(100, $quality)));

            if (! $encoded) {
                throw new RuntimeException('Proses konversi gambar ke format WebP gagal.');
            }

            $webpBinary = file_get_contents($tempOutput);

            if ($webpBinary === false) {
                throw new RuntimeException('Gagal membaca hasil konversi gambar WebP.');
            }

            $baseName = $prefix !== null && $prefix !== ''
                ? $prefix.'-'.Str::lower(Str::random(12))
                : (string) Str::ulid();

            $cleanDirectory = trim($directory, '/');
            $storagePath = "{$cleanDirectory}/{$baseName}.webp";

            $stored = Storage::disk($disk)->put($storagePath, $webpBinary);

            if (! $stored) {
                throw new RuntimeException('Gagal menyimpan file gambar WebP ke penyimpanan.');
            }

            return $storagePath;
        } finally {
            if (is_file($tempOutput)) {
                @unlink($tempOutput);
            }
        }
    }

    protected function normalizeOrientation(GdImage $image, string $realPath, ?string $mimeType): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        if (! in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/tiff'], true)) {
            return $image;
        }

        $exif = @exif_read_data($realPath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    protected function prepareTrueColorAlpha(GdImage $image): GdImage
    {
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    protected function resizeProportionally(GdImage $image, int $maxDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($maxDimension <= 0 || ($width <= $maxDimension && $height <= $maxDimension)) {
            return $image;
        }

        if ($width >= $height) {
            $newWidth = $maxDimension;
            $newHeight = max(1, (int) round(($height / $width) * $maxDimension));
        } else {
            $newHeight = $maxDimension;
            $newWidth = max(1, (int) round(($width / $height) * $maxDimension));
        }

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        if (! $resized instanceof GdImage) {
            return $image;
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }
}
