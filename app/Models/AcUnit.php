<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['masjid_id', 'room_name', 'ac_type', 'brand', 'quantity'])]
class AcUnit extends Model
{
    use HasFactory;

    /**
     * Daftar pilihan kapasitas / PK standar unit AC.
     *
     * @var array<string, string>
     */
    public const CAPACITY_OPTIONS = [
        '0.5 PK' => '0.5 PK (1/2 PK)',
        '0.75 PK' => '0.75 PK (3/4 PK)',
        '1 PK' => '1 PK',
        '1.5 PK' => '1.5 PK',
        '2 PK' => '2 PK',
        '2.5 PK' => '2.5 PK',
        '3 PK' => '3 PK',
        '5 PK' => '5 PK (Standing / Cassette)',
    ];

    /**
     * Get the masjid that owns the AC unit.
     *
     * @return BelongsTo<Masjid, $this>
     */
    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    /**
     * Attributes cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}
