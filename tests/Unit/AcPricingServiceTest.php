<?php

namespace Tests\Unit;

use App\Services\AcPricingService;
use Tests\TestCase;

class AcPricingServiceTest extends TestCase
{
    /**
     * Tarif Cuci Rutin untuk tiap kapasitas PK sesuai matriks config.
     */
    public function test_cuci_rutin_rates_per_pk(): void
    {
        $this->assertEquals(65000.0, AcPricingService::getRate('Cuci Rutin', '1 PK'));
        $this->assertEquals(75000.0, AcPricingService::getRate('Cuci Rutin', '1.5 PK'));
        $this->assertEquals(130000.0, AcPricingService::getRate('Cuci Rutin', '5 PK'));
    }

    /**
     * Kategori berat (Mati Total) memberi tarif lebih tinggi dari Cuci Rutin.
     */
    public function test_heavy_category_rates_are_higher(): void
    {
        $this->assertEquals(100000.0, AcPricingService::getRate('Mati Total / Rusak', '1 PK'));
        $this->assertEquals(200000.0, AcPricingService::getRate('Mati Total / Rusak', '5 PK'));
    }

    /**
     * Normalisasi beragam penulisan PK menghasilkan kapasitas yang sama.
     */
    public function test_normalize_pk_handles_variants(): void
    {
        $this->assertSame('0.5 PK', AcPricingService::normalizePk('1/2 PK'));
        $this->assertSame('0.75 PK', AcPricingService::normalizePk('3/4 PK'));
        $this->assertSame('2 PK', AcPricingService::normalizePk('2 PK'));
        $this->assertSame('1 PK', AcPricingService::normalizePk(null));
        $this->assertSame('1 PK', AcPricingService::normalizePk('tidak dikenal'));
    }

    /**
     * Kategori tidak dikenal jatuh ke kategori default (Cuci Rutin) dengan tarif 1 PK.
     */
    public function test_unknown_category_falls_back_to_default_rate(): void
    {
        $this->assertEquals(65000.0, AcPricingService::getRate('Kategori Aneh', '1 PK'));
    }
}