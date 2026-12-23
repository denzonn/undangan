<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Upload foto/musik di disk 'public' (storage/app/public/uploads). Nama file acak, ekstensi ditentukan
 * dari isi file (bukan nama asli). Nilai yang disimpan di data undangan = URL relatif /storage/uploads/<nama>.
 */
class Uploads
{
    const PREFIX = '/storage/uploads/';
    const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    const MIME_TYPE = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp3' => 'audio/mpeg'];

    /** URL internal yang valid ($kind: 'audio' = mp3 saja, 'image' = gambar saja, null = salah satunya). */
    public static function isInternal(string $u, ?string $kind = null): bool
    {
        $re = match ($kind) {'audio' => 'mp3', 'image' => 'jpg|png|webp', default => 'jpg|png|webp|mp3'};

        return (bool) preg_match('#^' . self::PREFIX . '[a-f0-9]{32}\.(' . $re . ')$#', $u);
    }

    /** Simpan file yang SUDAH lolos validasi; kembalikan URL relatif. */
    public static function store(UploadedFile $f, string $kind): string
    {
        $ext = $kind === 'audio' ? 'mp3' : (self::MIME_EXT[$f->getMimeType()] ?? 'jpg');
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        Storage::disk('public')->putFileAs('uploads', $f, $name);

        return self::PREFIX . $name;
    }

    public static function delete(string $u): void
    {
        if (self::isInternal($u)) {
            Storage::disk('public')->delete('uploads/' . basename($u));
        }
    }

    /** Semua URL internal di satu nilai data (satu URL atau beberapa baris). */
    public static function in(mixed $v): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $v)), fn ($u) => self::isInternal($u)));
    }
}
