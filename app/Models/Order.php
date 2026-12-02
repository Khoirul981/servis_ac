<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number',
    'masjid_id',
    'technician_id',
    'status',
    'service_date',
    'service_time',
    'ac_count',
    'base_amount',
    'additional_amount',
    'additional_notes',
    'payment_method',
    'payment_proof',
    'paid_at',
    'dkm_complaint',
])]
class Order extends Model
{
    use HasFactory;

    public const STATUS_PESANAN_BARU = 'pesanan_baru';
    public const STATUS_DIJADWALKAN = 'dijadwalkan';
    public const STATUS_DIKERJAKAN = 'dikerjakan';
    public const STATUS_PEKERJAAN_SELESAI = 'pekerjaan_selesai';
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_MENUNGGU_BAYAR = 'menunggu_bayar';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_BATAL = 'batal';

    /**
     * Get the masjid for this order.
     *
     * @return BelongsTo<Masjid, $this>
     */
    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    /**
     * Get the assigned technician.
     *
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * Get the photos attached to this order.
     *
     * @return HasMany<OrderPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(OrderPhoto::class);
    }

    /**
     * Get the spare parts / additional items attached to this order.
     *
     * @return HasMany<OrderSparepart, $this>
     */
    public function spareparts(): HasMany
    {
        return $this->hasMany(OrderSparepart::class);
    }

    /**
     * Get the multi-item AC service categories attached to this order.
     *
     * @return HasMany<OrderServiceItem, $this>
     */
    public function serviceItems(): HasMany
    {
        return $this->hasMany(OrderServiceItem::class);
    }

    /**
     * Hitung ulang total biaya tambahan dan ringkasan catatan dari seluruh suku cadang.
     */
    public function recalculateSpareparts(): void
    {
        $this->load('spareparts');
        $total = (float) $this->spareparts->sum('subtotal');
        $notes = $this->spareparts->map(function ($item) {
            $qtyText = $item->quantity > 1 ? "{$item->quantity}x " : '';
            return "{$item->item_name} ({$qtyText}Rp " . number_format($item->price, 0, ',', '.') . ")";
        })->implode(', ');

        $this->update([
            'additional_amount' => $total,
            'additional_notes' => $notes ?: null,
        ]);
    }

    /**
     * Cek apakah pesanan telah lunas / diverifikasi dibayar oleh admin.
     */
    public function isPaid(): bool
    {
        return ! is_null($this->paid_at) || $this->status === self::STATUS_SELESAI;
    }

    /**
     * Label status pembayaran (Belum Dibayar vs Sudah Dibayar).
     */
    public function paymentStatusLabel(): string
    {
        return $this->isPaid() ? 'Sudah Dibayar' : 'Belum Dibayar';
    }

    /**
     * Label metode pembayaran dalam Bahasa Indonesia.
     */
    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cash' => 'Tunai (Cash)',
            default => $this->payment_method ? ucfirst($this->payment_method) : '-',
        };
    }

    /**
     * URL foto bukti pembayaran/transfer jika ada.
     */
    public function paymentProofUrl(): ?string
    {
        if (! $this->payment_proof) {
            return null;
        }

        return str_starts_with($this->payment_proof, 'http')
            ? $this->payment_proof
            : asset('storage/' . $this->payment_proof);
    }

    /**
     * Calculate grand total (base + additional).
     */
    public function grandTotal(): float
    {
        return (float) ($this->base_amount + $this->additional_amount);
    }

    /**
     * Cek apakah pekerjaan fisik servis di lokasi telah dikonfirmasi selesai.
     */
    public function isWorkCompleted(): bool
    {
        return in_array($this->status, [
            self::STATUS_PEKERJAAN_SELESAI,
            self::STATUS_MENUNGGU_VERIFIKASI,
            self::STATUS_MENUNGGU_BAYAR,
            self::STATUS_SELESAI,
        ]);
    }

    /**
     * Get human-friendly Indonesian status label.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PESANAN_BARU => 'Pesanan Masuk',
            self::STATUS_DIJADWALKAN => 'Dijadwalkan',
            self::STATUS_DIKERJAKAN => 'Sedang Dikerjakan',
            self::STATUS_PEKERJAAN_SELESAI => 'Pekerjaan Selesai (Nunggu Bukti)',
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi Admin',
            self::STATUS_MENUNGGU_BAYAR => 'Menunggu Pembayaran',
            self::STATUS_SELESAI => 'Selesai & Lunas',
            self::STATUS_BATAL => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    /**
     * Buat URL WhatsApp konfirmasi pesanan ke nomor DKM yang terdaftar.
     */
    public function waVerificationUrl(): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) ($this->masjid->pic_phone ?? '')) ?? '';
        if (str_starts_with($digits, '08')) {
            $digits = '628' . substr($digits, 2);
        }

        $dateText = $this->service_date
            ? $this->service_date->locale('id')->translatedFormat('l, d F Y')
            : 'sesuai jadwal';
        $timeText = $this->service_time ?? 'Fleksibel';
        $picName = $this->masjid->pic_name ?? 'Pengurus';
        $masjidName = $this->masjid->name ?? 'Masjid';

        $message = "Assalamualaikum Wr. Wb. Pak {$picName},\n\n"
            . "Kami dari Admin *Herlink Servis AC Masjid* ingin mengonfirmasi pesanan servis AC berikut:\n"
            . "- No. Order: *{$this->order_number}*\n"
            . "- Masjid: *{$masjidName}*\n"
            . "- Jadwal: *{$dateText}* ({$timeText})\n"
            . "- Jumlah: *{$this->ac_count} Unit AC*\n\n"
            . "Apakah pesanan dan jadwal tersebut sudah sesuai agar kami segera menugaskan teknisi?";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Tentukan lencana kepercayaan otomatis untuk memudahkan verifikasi Admin.
     *
     * @return array{level: string, label: string, classes: string, description: string}
     */
    public function trustBadge(): array
    {
        $hasSubmitterMismatch = str_contains((string) $this->additional_notes, '[Catatan pemesan:');
        $priorCompleted = max(
            0,
            (int) ($this->masjid?->completed_orders_count ?? 0) - ($this->status === self::STATUS_SELESAI ? 1 : 0)
        );
        $priorCancelled = max(
            0,
            (int) ($this->masjid?->cancelled_orders_count ?? 0) - ($this->status === self::STATUS_BATAL ? 1 : 0)
        );

        if ($hasSubmitterMismatch) {
            return [
                'level' => 'mismatch',
                'label' => 'Data Berbeda • Cek WA',
                'classes' => 'bg-[#FEE2E2] text-[#B91C1C] border-[#FCA5A5]',
                'description' => 'Pemesan mengisi alamat, nama, atau nomor WA berbeda dari data masjid terdaftar.',
            ];
        }

        if ($priorCompleted > 0) {
            return [
                'level' => 'trusted',
                'label' => "Masjid Langganan ({$priorCompleted}x)",
                'classes' => 'bg-[#DCFCE7] text-[#15803D] border-[#86EFAC]',
                'description' => 'Masjid ini sudah memiliki riwayat servis selesai dan lunas sebelumnya.',
            ];
        }

        if ($priorCancelled > 0) {
            return [
                'level' => 'warning',
                'label' => "Pernah Batal ({$priorCancelled}x) • Cek WA",
                'classes' => 'bg-[#FEE2E2] text-[#B91C1C] border-[#FCA5A5]',
                'description' => 'Masjid ini belum pernah selesai servis dan memiliki riwayat pesanan dibatalkan.',
            ];
        }

        return [
            'level' => 'new',
            'label' => 'Masjid Baru • Perlu Cek',
            'classes' => 'bg-[#FEF7E6] text-[#925E12] border-[#C68B2C]/60',
            'description' => 'Pesanan pertama dari masjid ini. Disarankan konfirmasi WA sebelum kirim teknisi.',
        ];
    }

    /**
     * Attributes cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'paid_at' => 'datetime',
            'base_amount' => 'decimal:2',
            'additional_amount' => 'decimal:2',
            'ac_count' => 'integer',
        ];
    }
}
