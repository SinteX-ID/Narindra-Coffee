<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImageUploadService
{
    public const MAX_DIMENSION = 800;

    private const ALLOWED_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Simpan gambar yang sudah di-resize dan dikompres memakai GD.
     * Path relatif terhadap disk "public".
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        $mime = $mime === 'image/jpg' ? 'image/jpeg' : $mime;
        $path = $file->getRealPath();

        if (! array_key_exists($extension, self::ALLOWED_TYPES)) {
            throw new InvalidArgumentException('Ekstensi gambar tidak didukung.');
        }

        if (self::ALLOWED_TYPES[$extension] !== $mime) {
            throw new InvalidArgumentException('Jenis file tidak sesuai dengan ekstensinya.');
        }

        if (! $path || ! is_file($path)) {
            throw new InvalidArgumentException('File gambar tidak valid.');
        }

        $info = @getimagesize($path);

        if (! is_array($info) || ($info['mime'] ?? null) !== $mime) {
            throw new InvalidArgumentException('Isi file bukan gambar yang dikenal.');
        }

        $source = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default => throw new InvalidArgumentException('Format gambar tidak didukung.'),
        };

        if ($source === false) {
            throw new InvalidArgumentException('Gagal membaca gambar.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if ($width < 1 || $height < 1) {
            imagedestroy($source);
            throw new InvalidArgumentException('Ukuran gambar tidak valid.');
        }

        $scale = min(1, self::MAX_DIMENSION / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $relativePath = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$extension;
        $temporary = tempnam(sys_get_temp_dir(), 'narindra-img-');

        if ($temporary === false) {
            imagedestroy($source);
            imagedestroy($canvas);
            throw new InvalidArgumentException('Gagal membuat berkas sementara.');
        }

        match ($extension) {
            'png' => imagepng($canvas, $temporary, 6),
            'webp' => imagewebp($canvas, $temporary, 80),
            default => imagejpeg($canvas, $temporary, 82),
        };

        Storage::disk('public')->put($relativePath, (string) file_get_contents($temporary));

        imagedestroy($source);
        imagedestroy($canvas);
        @unlink($temporary);

        return $relativePath;
    }

    public function delete(?string $relativePath): void
    {
        if ($relativePath) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
