<?php

namespace App\Services;

class AcPricingService
{
    /**
     * Dapatkan seluruh kategori keluhan / jenis servis.
     *
     * @return array<string, array{name: string, desc: string, rates: array<string, int>, default_rate: int}>
     */
    public static function getCategories(): array
    {
        return config('ac_pricing.categories', []);
    }

    /**
     * Pilihan range PK untuk formulir pemesanan publik.
     *
     * @return array<string, string>
     */
    public static function getPkRangeOptions(): array
    {
        return config('ac_pricing.pk_ranges', [
            '< 1 PK' => '< 1 PK',
            '1 - 5 PK' => '1 - 5 PK',
            '> 5 PK' => '> 5 PK',
        ]);
    }

    /**
     * Apakah nilai PK berupa label range (mis. "< 1 PK", "1 - 5 PK", "> 5 PK").
     */
    public static function isPkRange(?string $pk): bool
    {
        return self::normalizePkRange($pk) !== null;
    }

    /**
     * Normalisasi label range PK; null bila bukan label range.
     */
    public static function normalizePkRange(?string $pk): ?string
    {
        if ($pk === null) {
            return null;
        }

        $clean = strtoupper(trim(preg_replace('/\s+/', ' ', $pk) ?? ''));
        $clean = str_replace(['–', '—'], '-', $clean);

        if (preg_match('/^<\s*1\s*PK$/', $clean)) {
            return '< 1 PK';
        }
        if (preg_match('/^1\s*-\s*5\s*PK$/', $clean)) {
            return '1 - 5 PK';
        }
        if (preg_match('/^>\s*5\s*PK$/', $clean)) {
            return '> 5 PK';
        }

        return null;
    }

    /**
     * Petakan kapasitas PK detail (0.5 PK, 2 PK, 5 PK, dst.) ke range PK.
     */
    public static function pkRangeFor(?string $pk): string
    {
        $normalizedRange = self::normalizePkRange($pk);
        if ($normalizedRange !== null) {
            return $normalizedRange;
        }

        $clean = strtoupper(trim((string) $pk));
        if ($clean === '') {
            return '1 - 5 PK';
        }

        $value = null;
        if (preg_match('/(\d+)\s*\/\s*(\d+)/', $clean, $fraction) && (int) $fraction[2] > 0) {
            $value = (int) $fraction[1] / (int) $fraction[2];
        } else {
            $decimal = str_replace(',', '.', $clean);
            if (preg_match('/(\d+(?:\.\d+)?)/', $decimal, $matches)) {
                $value = (float) $matches[1];
            }
        }

        if ($value === null) {
            return '1 - 5 PK';
        }
        if ($value < 1) {
            return '< 1 PK';
        }
        if ($value <= 5) {
            return '1 - 5 PK';
        }

        return '> 5 PK';
    }

    /**
     * Standarisasi string PK agar cocok dengan matriks tarif.
     */
    public static function normalizePk(?string $pk): string
    {
        if (empty($pk)) {
            return '1 PK';
        }

        $normalizedRange = self::normalizePkRange($pk);
        if ($normalizedRange !== null) {
            return $normalizedRange;
        }

        $clean = strtoupper(trim($pk));

        if (str_contains($clean, '0.5') || str_contains($clean, '1/2') || str_contains($clean, 'SETENGAH')) {
            return '0.5 PK';
        }
        if (str_contains($clean, '0.75') || str_contains($clean, '3/4')) {
            return '0.75 PK';
        }
        if (str_contains($clean, '1.5') || str_contains($clean, '1 1/2')) {
            return '1.5 PK';
        }
        if (str_contains($clean, '2.5') || str_contains($clean, '2 1/2')) {
            return '2.5 PK';
        }
        if (str_contains($clean, '2') && !str_contains($clean, '2.5')) {
            return '2 PK';
        }
        if (str_contains($clean, '3')) {
            return '3 PK';
        }
        if (str_contains($clean, '5')) {
            return '5 PK';
        }

        return '1 PK';
    }

    /**
     * Hitung tarif per unit berdasarkan Kategori Servis dan Kapasitas PK.
     */
    public static function getRate(string $category, ?string $pk = null): float
    {
        $categories = self::getCategories();
        $normalizedPk = self::normalizePk($pk);

        if (! isset($categories[$category])) {
            // Coba cari kecocokan sebagian
            foreach ($categories as $catKey => $catData) {
                if (str_contains(strtolower($category), strtolower($catKey)) || str_contains(strtolower($catKey), strtolower($category))) {
                    $category = $catKey;
                    break;
                }
            }
        }

        $catData = $categories[$category] ?? ($categories['Cuci Rutin'] ?? null);

        if (! $catData) {
            return 75000.0;
        }

        $rates = $catData['rates'] ?? [];

        return (float) ($rates[$normalizedPk] ?? $catData['default_rate'] ?? 75000);
    }
}
