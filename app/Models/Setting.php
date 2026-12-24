<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Kunci pengaturan untuk mode demo (menampilkan daftar akun uji coba di halaman login).
     */
    public const KEY_DEMO_MODE = 'demo_mode';

    /**
     * Ambil nilai pengaturan (mengembalikan default bila belum pernah disimpan).
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    /**
     * Simpan / perbarui nilai pengaturan.
     */
    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Apakah mode demo aktif (default mengikuti config('app.demo_mode')).
     */
    public static function demoMode(): bool
    {
        $value = static::get(self::KEY_DEMO_MODE);

        if ($value === null) {
            return (bool) config('app.demo_mode', true);
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Aktif / nonaktifkan mode demo.
     */
    public static function setDemoMode(bool $enabled): void
    {
        static::set(self::KEY_DEMO_MODE, $enabled ? 'true' : 'false');
    }
}