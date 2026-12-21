<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ImageUploadService
{
    /**
     * MIME type gambar yang diizinkan untuk unggahan bukti.
     *
     * @var array<int, string>
     */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Validasi keamanan gambar di sisi server (MIME type + verifikasi GD getimagesize).
     * Mengembalikan pesan error bila tidak valid, atau null bila aman.
     */
    public static function validate(UploadedFile $file): ?string
    {
        $mimeType = $file->getMimeType();

        if (! in_array($mimeType, self::ALLOWED_MIMES, true)) {
            return 'Format file tidak didukung. Hanya diperbolehkan: JPEG, PNG, WebP.';
        }

        $imageInfo = @getimagesize($file->getRealPath());
        if ($imageInfo === false) {
            return 'File bukan gambar yang valid atau rusak.';
        }

        $gdMime = $imageInfo['mime'] ?? null;
        if ($gdMime && ! in_array($gdMime, self::ALLOWED_MIMES, true)) {
            return 'Tipe gambar tidak valid. Hanya diperbolehkan: JPEG, PNG, WebP.';
        }

        return null;
    }

    /**
     * Simpan gambar dengan nama berbasis hash acak (mencegah path traversal & tabrakan nama).
     */
    public static function store(UploadedFile $file, string $directory, string $prefix, int $orderId): string
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $filename = $prefix . '_' . $orderId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;

        return $file->storeAs($directory, $filename, 'public');
    }
}