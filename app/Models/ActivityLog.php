<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'user_id',
    'actor_name',
    'actor_role',
    'order_id',
    'order_number',
    'category',
    'action',
    'subject_label',
    'title',
    'description',
    'meta',
])]
class ActivityLog extends Model
{
    use HasFactory;

    public const CATEGORY_SERVICE = 'service';

    public const CATEGORY_SPAREPART = 'sparepart';

    public const CATEGORY_PAYMENT = 'payment';

    public const CATEGORY_STATUS = 'status';

    public const CATEGORY_MASTER = 'master';

    public const CATEGORY_AUTH = 'auth';

    /**
     * Daftar label kategori aktivitas yang tersedia untuk filter log.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        self::CATEGORY_SERVICE => 'Penyesuaian Layanan',
        self::CATEGORY_SPAREPART => 'Suku Cadang',
        self::CATEGORY_PAYMENT => 'Pembayaran',
        self::CATEGORY_STATUS => 'Status & Jadwal',
        self::CATEGORY_MASTER => 'Data Master',
        self::CATEGORY_AUTH => 'Autentikasi',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    /**
     * Relasi ke pengguna (petugas) yang melakukan aksi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke pesanan terkait (opsional, null untuk log data master).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Label kategori yang mudah dibaca di antarmuka Admin.
     */
    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Aktivitas';
    }

    /**
     * Kelas badge warna sesuai kategori aktivitas.
     */
    public function categoryBadgeClass(): string
    {
        return match ($this->category) {
            self::CATEGORY_SERVICE, self::CATEGORY_SPAREPART => 'bg-[#FEF7E6] text-[#925E12] border-[#C68B2C]/60',
            self::CATEGORY_PAYMENT => 'bg-[#DCFCE7] text-[#15803D] border-[#86EFAC]',
            self::CATEGORY_MASTER => 'bg-[#F3E8FF] text-[#6B21A8] border-[#D8B4FE]',
            default => 'bg-[#EBF2EE] text-[#164236] border-[#164236]/25',
        };
    }

    /**
     * Label peran pelaku yang ramah dibaca.
     */
    public function roleLabel(): string
    {
        return match ($this->actor_role) {
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_TECHNICIAN => 'Teknisi',
            default => 'Sistem',
        };
    }

    /**
     * Format ringkas log aktivitas untuk kebutuhan modal timeline Alpine.js.
     *
     * @return array{id: int, category: string, category_label: string, badge_class: string, title: string, description: ?string, actor_name: string, role_label: string, time_label: string, meta: ?array<string, mixed>}
     */
    public function toModalArray(): array
    {
        return [
            'id' => (int) $this->id,
            'category' => (string) $this->category,
            'category_label' => $this->categoryLabel(),
            'badge_class' => $this->categoryBadgeClass(),
            'title' => (string) $this->title,
            'description' => $this->description,
            'actor_name' => (string) $this->actor_name,
            'role_label' => $this->roleLabel(),
            'time_label' => $this->created_at ? $this->created_at->translatedFormat('d M Y, H:i').' WIB' : '-',
            'meta' => is_array($this->meta) ? $this->meta : null,
        ];
    }

    /**
     * Catat entri audit log baru ke tabel activity_logs.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public static function record(
        string $category,
        string $action,
        string $title,
        ?string $description = null,
        ?Order $order = null,
        ?string $subjectLabel = null,
        ?array $meta = null,
        ?User $actor = null,
        ?string $orderNumberOverride = null,
    ): self {
        $resolvedActor = $actor ?? Auth::user();
        $resolvedSubject = $subjectLabel;

        if ($resolvedSubject === null || trim($resolvedSubject) === '') {
            if ($order !== null) {
                $order->loadMissing('masjid');
                $resolvedSubject = $order->masjid?->name ?? $order->order_number;
            } else {
                $resolvedSubject = 'Sistem';
            }
        }

        return self::create([
            'user_id' => $resolvedActor?->id,
            'actor_name' => $resolvedActor?->name ?? 'Sistem',
            'actor_role' => $resolvedActor?->role ?? 'system',
            'order_id' => $order?->id,
            'order_number' => $orderNumberOverride ?? $order?->order_number,
            'category' => $category,
            'action' => $action,
            'subject_label' => mb_substr($resolvedSubject, 0, 200),
            'title' => mb_substr($title, 0, 255),
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}
