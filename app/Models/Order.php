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
    'payer_name',
    'payer_relation',
    'paid_at',
    'dkm_complaint',
    'contact_role',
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
     * Katalog sesi jam kedatangan standar dalam menit sejak tengah malam.
     *
     * @var array<int, array{start: int, end: int}>
     */
    public const SERVICE_SLOTS = [
        0 => ['start' => 510, 'end' => 690],   // Pagi (08:30 - 11:30 WIB)
        1 => ['start' => 780, 'end' => 900],   // Siang Ba'da Dzuhur (13:00 - 15:00 WIB)
        2 => ['start' => 960, 'end' => 1050],  // Sore Ba'da Ashar (16:00 - 17:30 WIB)
    ];

    /**
     * Ubah teks `service_time` menjadi rentang menit [start, end].
     *
     * Mendukung format sesi ("Pagi (08:30 - 11:30 WIB)") maupun jam tunggal
     * legacy ("09:00 WIB", "13:30 WIB") yang dipetakan ke sesi standar yang memuatnya.
     *
     * @return array{start: int, end: int}|null
     */
    public static function parseServiceWindow(?string $serviceTime): ?array
    {
        $text = trim((string) $serviceTime);
        if ($text === '' || str_contains(strtolower($text), 'fleksibel')) {
            return null;
        }

        if (preg_match('/(\d{1,2})[:.](\d{2})\s*[-–—]\s*(\d{1,2})[:.](\d{2})/', $text, $matches)) {
            $start = ((int) $matches[1] * 60) + (int) $matches[2];
            $end = ((int) $matches[3] * 60) + (int) $matches[4];

            return ['start' => $start, 'end' => max($start, $end)];
        }

        if (preg_match('/(\d{1,2})[:.](\d{2})/', $text, $matches)) {
            $point = ((int) $matches[1] * 60) + (int) $matches[2];
            foreach (self::SERVICE_SLOTS as $slot) {
                if ($point >= $slot['start'] && $point <= $slot['end']) {
                    return $slot;
                }
            }

            return ['start' => $point, 'end' => $point];
        }

        return null;
    }

    /**
     * Apakah dua rentang waktu servis saling tumpang tindih.
     *
     * @param  array{start: int, end: int}|null  $first
     * @param  array{start: int, end: int}|null  $second
     */
    public static function serviceWindowsOverlap(?array $first, ?array $second): bool
    {
        if ($first === null || $second === null) {
            return false;
        }

        return $first['start'] <= $second['end'] && $second['start'] <= $first['end'];
    }

    /**
     * Indeks sesi standar untuk sebuah teks `service_time` (null bila di luar sesi standar).
     */
    public static function serviceSlotIndex(?string $serviceTime): ?int
    {
        $window = self::parseServiceWindow($serviceTime);
        if ($window === null) {
            return null;
        }

        foreach (self::SERVICE_SLOTS as $index => $slot) {
            if ($window['start'] === $slot['start'] && $window['end'] === $slot['end']) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Rentang waktu servis pesanan ini.
     *
     * @return array{start: int, end: int}|null
     */
    public function serviceWindow(): ?array
    {
        return self::parseServiceWindow($this->service_time);
    }

    /**
     * Cari pesanan aktif lain milik teknisi yang jadwalnya bentrok dengan tanggal & jam target.
     */
    public static function findScheduleConflict(int $technicianId, string $serviceDate, string $serviceTime, int $excludeOrderId = 0): ?self
    {
        $targetWindow = self::parseServiceWindow($serviceTime);

        $candidates = self::with('masjid')
            ->where('technician_id', $technicianId)
            ->when($excludeOrderId > 0, fn ($query) => $query->where('id', '!=', $excludeOrderId))
            ->whereIn('status', [self::STATUS_DIJADWALKAN, self::STATUS_DIKERJAKAN])
            ->whereDate('service_date', $serviceDate)
            ->get();

        if ($targetWindow === null) {
            return $candidates->first(
                fn (self $candidate) => trim((string) $candidate->service_time) === trim($serviceTime)
            );
        }

        return $candidates->first(
            fn (self $candidate) => self::serviceWindowsOverlap($targetWindow, $candidate->serviceWindow())
        );
    }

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
     * Get chronological audit activity logs associated with this order.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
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
     * Hitung ulang jumlah AC, biaya awal, dan ringkasan layanan dari seluruh item servis.
     */
    public function recalculateServiceItems(): void
    {
        $this->load('serviceItems');

        $totalAcCount = (int) $this->serviceItems->sum('quantity');
        $baseAmount = (float) $this->serviceItems->sum('subtotal');
        $complaintSummary = $this->serviceItems->map(function (OrderServiceItem $item): string {
            $roomText = $item->room_name ? " [{$item->room_name}]" : '';

            return "{$item->quantity}x {$item->ac_type} ({$item->service_category}{$roomText})";
        })->implode(', ');

        $this->update([
            'ac_count' => $totalAcCount,
            'base_amount' => $baseAmount,
            'dkm_complaint' => $complaintSummary !== '' ? $complaintSummary : $this->dkm_complaint,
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
     * Cek apakah foto "Sebelum" (sebelum servis) sudah diunggah.
     */
    public function hasSebelumPhoto(): bool
    {
        return $this->photos()->where('photo_type', 'sebelum')->exists();
    }

    /**
     * Cek apakah foto "Sesudah" (sesudah servis) sudah diunggah.
     */
    public function hasSesudahPhoto(): bool
    {
        return $this->photos()->where('photo_type', 'sesudah')->exists();
    }

    /**
     * Cek apakah kedua foto wajib (sebelum DAN sesudah) sudah diunggah.
     */
    public function hasRequiredPhotos(): bool
    {
        return $this->hasSebelumPhoto() && $this->hasSesudahPhoto();
    }

    /**
     * Validasi apakah bukti pembayaran memenuhi syarat berdasarkan metode pembayaran.
     * Cash memerlukan foto bukti serah terima (handover proof).
     * Transfer/QRIS opsional tapi direkomendasikan.
     */
    public function validatePaymentProofRequirements(string $paymentMethod, ?string $paymentProof = null): array
    {
        $errors = [];

        if ($paymentMethod === 'cash') {
            if (empty($paymentProof)) {
                $errors[] = 'Pembayaran tunai (cash) wajib melampirkan foto bukti serah terima uang (foto kedua tangan memegang uang) sebagai bukti handover.';
            }
        }

        return $errors;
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
        $digits = $this->normalizedPicWaDigits();
        $dateText = $this->service_date
            ? $this->service_date->locale('id')->translatedFormat('l, d F Y')
            : 'sesuai jadwal';
        $timeText = $this->service_time ?? 'Fleksibel';
        $salutation = $this->masjid?->picSalutation() ?? 'Pengurus';
        $masjidName = $this->masjid->name ?? 'Masjid';

        $message = "Assalamualaikum Wr. Wb. {$salutation},\n\n"
            . "Kami dari Admin *Herlink Servis AC Masjid* ingin mengonfirmasi pesanan servis AC berikut:\n"
            . "- No. Order: *{$this->order_number}*\n"
            . "- Masjid: *{$masjidName}*\n"
            . "- Jadwal: *{$dateText}* ({$timeText})\n"
            . "- Jumlah: *{$this->ac_count} Unit AC*\n\n"
            . "Apakah pesanan dan jadwal tersebut sudah sesuai agar kami segera menugaskan teknisi?";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Buat URL WhatsApp yang jelas dari teknisi lapangan ke pengurus DKM.
     */
    public function waTechnicianUrl(string $technicianName): string
    {
        $digits = $this->normalizedPicWaDigits();
        $salutation = $this->masjid?->picSalutation() ?? 'Pengurus';
        $masjidName = $this->masjid->name ?? 'Masjid';
        $techName = trim($technicianName) !== '' ? trim($technicianName) : 'Teknisi';
        $dateText = $this->service_date
            ? $this->service_date->locale('id')->translatedFormat('l, d F Y')
            : 'sesuai jadwal';
        $timeText = trim((string) ($this->service_time ?? ''));
        $scheduleText = $timeText !== '' ? "{$dateText} - {$timeText}" : $dateText;

        if ($this->status === self::STATUS_DIKERJAKAN) {
            $message = "Assalamualaikum Wr. Wb. {$salutation},\n\n"
                . "Saya {$techName}, teknisi dari *Herlink Servis AC Masjid* yang sedang menangani pengerjaan servis AC di *{$masjidName}* (No. Order: *{$this->order_number}*).\n\n"
                . "Mohon izin berkoordinasi terkait pengerjaan servis AC di lokasi. Terima kasih.";
        } else {
            $message = "Assalamualaikum Wr. Wb. {$salutation},\n\n"
                . "Saya {$techName}, teknisi dari *Herlink Servis AC Masjid*.\n"
                . "Terkait pesanan servis AC di *{$masjidName}* (No. Order: *{$this->order_number}*, jadwal: *{$scheduleText}*), saya ingin mengonfirmasi kedatangan teknisi ke lokasi.\n\n"
                . "Apakah lokasi masjid sudah siap kami datangi sesuai jadwal tersebut? Terima kasih.";
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Normalisasi nomor WhatsApp pengurus masjid ke format 628...
     */
    private function normalizedPicWaDigits(): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) ($this->masjid->pic_phone ?? '')) ?? '';
        if (str_starts_with($digits, '08')) {
            return '628' . substr($digits, 2);
        }

        return $digits;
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
     * Tentukan nama query parameter `tab` di Meja Operasional Admin sesuai status pesanan saat ini.
     */
    public function adminDashboardTab(): string
    {
        return match ($this->status) {
            self::STATUS_DIJADWALKAN, self::STATUS_DIKERJAKAN => 'berjalan',
            self::STATUS_PEKERJAAN_SELESAI, self::STATUS_MENUNGGU_VERIFIKASI, self::STATUS_MENUNGGU_BAYAR => 'verifikasi_bukti',
            self::STATUS_SELESAI, self::STATUS_BATAL => self::STATUS_SELESAI,
            default => self::STATUS_PESANAN_BARU,
        };
    }

    /**
     * Attributes cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_date' => 'date:Y-m-d',
            'paid_at' => 'datetime',
            'base_amount' => 'decimal:2',
            'additional_amount' => 'decimal:2',
            'ac_count' => 'integer',
        ];
    }
}
