<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageUploadService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;

class AdminController extends Controller
{
    private const MINUTES_PER_AC_UNIT = 40;

    /**
     * Papan Operasional Meja Admin (4 Tab Utama).
     */
    public function dashboard(Request $request): View
    {
        $activeTab = $request->query('tab', Order::STATUS_PESANAN_BARU);
        $search = trim((string) $request->query('search', ''));

        // Counter untuk masing-masing tab
        $counts = [
            'pesanan_baru' => Order::where('status', Order::STATUS_PESANAN_BARU)->count(),
            'berjalan' => Order::whereIn('status', [Order::STATUS_DIJADWALKAN, Order::STATUS_DIKERJAKAN])->count(),
            'verifikasi_bukti' => Order::whereIn('status', [
                Order::STATUS_PEKERJAAN_SELESAI,
                Order::STATUS_MENUNGGU_VERIFIKASI,
                Order::STATUS_MENUNGGU_BAYAR,
            ])->count(),
            'selesai' => Order::whereIn('status', [Order::STATUS_SELESAI, Order::STATUS_BATAL])->count(),
        ];

        // Query pesanan sesuai tab aktif
        $ordersQuery = Order::with([
            'masjid' => function ($query): void {
                $query->withCount([
                    'orders as completed_orders_count' => fn (Builder $q) => $q->where('status', Order::STATUS_SELESAI),
                    'orders as cancelled_orders_count' => fn (Builder $q) => $q->where('status', Order::STATUS_BATAL),
                ]);
            },
            'technician',
            'photos',
            'spareparts',
            'serviceItems',
            'activityLogs' => fn ($query) => $query->latest('id'),
        ]);

        match ($activeTab) {
            'berjalan' => $ordersQuery->whereIn('status', [Order::STATUS_DIJADWALKAN, Order::STATUS_DIKERJAKAN])
                ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 2 END', [Order::STATUS_DIKERJAKAN])
                ->orderBy('service_date'),
            'verifikasi_bukti', 'menunggu_bayar', Order::STATUS_MENUNGGU_BAYAR => $ordersQuery->whereIn('status', [
                    Order::STATUS_PEKERJAAN_SELESAI,
                    Order::STATUS_MENUNGGU_VERIFIKASI,
                    Order::STATUS_MENUNGGU_BAYAR,
                ])
                ->orderByRaw(
                    'CASE WHEN status = ? THEN 1 WHEN status = ? THEN 2 ELSE 3 END',
                    [Order::STATUS_MENUNGGU_VERIFIKASI, Order::STATUS_PEKERJAAN_SELESAI],
                )
                ->latest('updated_at'),
            Order::STATUS_SELESAI => $ordersQuery->whereIn('status', [Order::STATUS_SELESAI, Order::STATUS_BATAL])
                ->latest('paid_at'),
            default => $ordersQuery->where('status', Order::STATUS_PESANAN_BARU)
                ->latest('created_at'),
        };

        $ordersQuery->when($search !== '', function (Builder $query) use ($search): void {
            $like = "%{$search}%";

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery->where('order_number', 'like', $like)
                    ->orWhere('dkm_complaint', 'like', $like)
                    ->orWhere('additional_notes', 'like', $like)
                    ->orWhereHas('masjid', function (Builder $masjidQuery) use ($like): void {
                        $masjidQuery->where('name', 'like', $like)
                            ->orWhere('address', 'like', $like)
                            ->orWhere('pic_name', 'like', $like)
                            ->orWhere('pic_phone', 'like', $like);
                    })
                    ->orWhereHas('technician', function (Builder $techQuery) use ($like): void {
                        $techQuery->where('name', 'like', $like);
                    })
                    ->orWhereHas('serviceItems', function (Builder $itemQuery) use ($like): void {
                        $itemQuery->where('room_name', 'like', $like)
                            ->orWhere('ac_type', 'like', $like)
                            ->orWhere('service_category', 'like', $like);
                    });
            });
        });

        $orders = $ordersQuery->paginate(15)->withQueryString();

        // Daftar teknisi aktif untuk dropdown penugasan
        $technicians = User::where('role', User::ROLE_TECHNICIAN)->orderBy('name')->get();

        $demoMode = Setting::demoMode();

        return view('admin.dashboard', compact('orders', 'counts', 'activeTab', 'technicians', 'demoMode'));
    }

    /**
     * Aktif / nonaktifkan Mode Demo (menampilkan daftar akun uji coba di halaman login).
     */
    public function toggleDemoMode(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');

        Setting::setDemoMode($enabled);

        return back()->with(
            'success',
            $enabled
                ? 'Mode Demo diaktifkan. Daftar akun uji coba kini tampil di halaman login.'
                : 'Mode Demo dinonaktifkan. Daftar akun uji coba disembunyikan dari halaman login.'
        );
    }

    /**
     * Penugasan Teknisi & Penetapan Jadwal (dengan Deteksi Bentrok Jadwal).
     */
    public function assignTechnician(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        // Hanya pesanan baru atau yang sudah dijadwalkan yang dapat dijadwalkan ulang.
        if (! in_array($order->status, [Order::STATUS_PESANAN_BARU, Order::STATUS_DIJADWALKAN], true)) {
            return back()->with('error', 'Pesanan ini tidak dapat dijadwalkan ulang karena statusnya sudah berjalan atau final.');
        }

        $request->validate([
            'technician_id' => ['required', 'exists:users,id'],
            'service_date' => ['required', 'date'],
            'service_time' => ['required', 'string', 'max:100'],
        ], [
            'technician_id.required' => 'Pilih salah satu teknisi lapangan.',
            'service_date.required' => 'Tentukan tanggal kedatangan teknisi.',
            'service_time.required' => 'Tentukan jam kedatangan teknisi.',
        ]);

        $technicianId = (int) $request->input('technician_id');
        $serviceDate = $request->input('service_date');
        $serviceTime = $request->input('service_time');

        // Deteksi Bentrok Jadwal: Cek apakah teknisi sudah memiliki tugas servis aktif di tanggal & jam/sesi yang sama persis
        $conflict = Order::where('technician_id', $technicianId)
            ->where('id', '!=', $order->id)
            ->whereIn('status', [Order::STATUS_DIJADWALKAN, Order::STATUS_DIKERJAKAN])
            ->whereDate('service_date', $serviceDate)
            ->where('service_time', $serviceTime)
            ->with('masjid')
            ->first();

        if ($conflict) {
            $tech = User::find($technicianId);
            $techName = $tech?->name ?? 'Teknisi terpilih';
            $masjidName = $conflict->masjid?->name ?? 'masjid lain';
            $tglIndo = Carbon::parse($serviceDate)->translatedFormat('d F Y');

            return back()->withInput()->with('error', "Jadwal Bentrok! {$techName} sudah memiliki jadwal tugas servis di {$masjidName} pada tanggal {$tglIndo} sesi {$serviceTime}. Silakan pilih sesi jam lain atau teknisi yang tersedia.");
        }

        $wasScheduled = $order->status === Order::STATUS_DIJADWALKAN;

        $order->update([
            'technician_id' => $technicianId,
            'service_date' => $serviceDate,
            'service_time' => $serviceTime,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        Activity::performedOn($order)
            ->withProperties([
                'order_number' => $order->order_number,
                'technician_id' => $technicianId,
                'technician_name' => $order->technician->name,
                'service_date' => $serviceDate,
                'service_time' => $serviceTime,
                'previous_status' => Order::STATUS_PESANAN_BARU,
                'new_status' => Order::STATUS_DIJADWALKAN,
            ])
            ->when(Auth::user(), fn ($log) => $log->causedBy(Auth::user()))
            ->log('Order technician assigned');

        return back()->with('success', "Pesanan {$order->order_number} berhasil dijadwalkan dan ditugaskan ke {$order->technician->name}.");
    }

    /**
     * API Pemeriksaan Jadwal & Ketersediaan Teknisi pada Tanggal Tertentu.
     */
    public function technicianSchedule(Request $request): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());
        $excludeOrderId = (int) $request->query('exclude_order_id', 0);

        $technicians = User::where('role', User::ROLE_TECHNICIAN)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        // Semua pekerjaan aktif (tanpa filter tanggal) untuk menghitung beban kerja teknisi.
        $activeOrders = Order::with('masjid:id,name')
            ->whereIn('status', [Order::STATUS_DIJADWALKAN, Order::STATUS_DIKERJAKAN])
            ->when($excludeOrderId > 0, fn ($q) => $q->where('id', '!=', $excludeOrderId))
            ->get(['id', 'technician_id', 'masjid_id', 'service_date', 'service_time', 'order_number']);

        $schedules = $technicians->map(function ($tech) use ($activeOrders, $date) {
            $assigned = $activeOrders->where('technician_id', $tech->id)->values();

            // Tugas untuk tanggal terpilih (dipakai deteksi bentrok sesi).
            $tasksForDate = $assigned->filter(
                fn ($o) => $o->service_date?->toDateString() === $date
            )->values();

            return [
                'id' => $tech->id,
                'name' => $tech->name,
                'phone' => $tech->phone,
                'task_count' => $assigned->count(),
                'tasks' => $tasksForDate->map(fn ($o) => [
                    'order_id' => $o->id,
                    'order_number' => $o->order_number,
                    'masjid_name' => $o->masjid?->name ?? 'Masjid',
                    'service_time' => $o->service_time,
                    'ac_count' => (int) $o->ac_count,
                    'estimated_minutes' => (int) $o->ac_count * self::MINUTES_PER_AC_UNIT,
                ]),
            ];
        });

        return response()->json([
            'date' => $date,
            'technicians' => $schedules,
        ]);
    }

    /**
     * Verifikasi Pelunasan Pembayaran & Terbitkan Kuitansi.
     * H2: Require password confirmation for admin payment verification
     */
    public function confirmPayment(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        // Verifikasi pembayaran hanya berlaku pada tahap setelah pekerjaan selesai.
        if (! in_array($order->status, [
            Order::STATUS_PEKERJAAN_SELESAI,
            Order::STATUS_MENUNGGU_VERIFIKASI,
            Order::STATUS_MENUNGGU_BAYAR,
        ], true)) {
            return back()->with('error', 'Pesanan ini belum berada pada tahap verifikasi pembayaran.');
        }

        $request->validate([
            'payment_method' => ['required', 'in:transfer,qris,cash'],
            'password' => ['required', 'string', 'current_password'], // H2: Password confirmation
        ], [
            'payment_method.required' => 'Pilih metode pembayaran yang diterima.',
            'password.required' => 'Konfirmasi kata sandi wajib diisi untuk verifikasi pembayaran.',
            'password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ]);

        $order->update([
            'status' => Order::STATUS_SELESAI,
            'payment_method' => $request->input('payment_method'),
            'paid_at' => now(),
        ]);

        Activity::performedOn($order)
            ->withProperties([
                'order_number' => $order->order_number,
                'payment_method' => $request->input('payment_method'),
                'grand_total' => $order->grandTotal(),
                'previous_status' => Order::STATUS_MENUNGGU_VERIFIKASI,
                'new_status' => Order::STATUS_SELESAI,
            ])
            ->when(Auth::user(), fn ($log) => $log->causedBy(Auth::user()))
            ->log('Payment verified');

        return redirect()->route('admin.order.receipt', $order->id)
            ->with('success', "Pembayaran untuk {$order->order_number} berhasil diverifikasi LUNAS. Kuitansi resmi siap dikirim.");
    }

    /**
     * Batalkan Pesanan (dari status pesanan_baru atau dijadwalkan).
     */
    public function cancelOrder(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        // Pesanan yang sudah final tidak dapat dibatalkan lagi.
        if (in_array($order->status, [Order::STATUS_SELESAI, Order::STATUS_BATAL], true)) {
            return back()->with('error', 'Pesanan telah berstatus final dan tidak dapat dibatalkan.');
        }

        $order->update([
            'status' => Order::STATUS_BATAL,
            'additional_notes' => trim(($order->additional_notes ?? '') . ' [Dibatalkan oleh Admin: ' . $request->input('reason', 'Atas permintaan pemesan') . ']'),
        ]);

        Activity::performedOn($order)
            ->withProperties([
                'order_number' => $order->order_number,
                'reason' => $request->input('reason', 'Atas permintaan pemesan'),
                'previous_status' => $order->getOriginal('status'),
                'new_status' => Order::STATUS_BATAL,
            ])
            ->when(Auth::user(), fn ($log) => $log->causedBy(Auth::user()))
            ->log('Order cancelled');

        return back()->with('success', "Pesanan {$order->order_number} telah dibatalkan.");
    }

    /**
     * Hapus Permanen Pesanan yang Sudah Dibatalkan (Order Fiktif/Spam), dengan opsi hapus data masjid fiktif.
     */
    public function destroyOrder(Request $request, int $id): RedirectResponse
    {
        $order = Order::with(['photos', 'masjid'])->findOrFail($id);

        if ($order->status !== Order::STATUS_BATAL) {
            return back()->with('error', "Hanya pesanan berstatus Dibatalkan yang dapat dihapus permanen.");
        }

        $orderNumber = $order->order_number;
        $masjid = $order->masjid;
        $masjidName = $masjid?->name ?? 'Pesanan Dihapus';

        foreach ($order->photos as $photo) {
            if ($photo->photo_url && Storage::disk('public')->exists($photo->photo_url)) {
                Storage::disk('public')->delete($photo->photo_url);
            }
        }

        if ($order->payment_proof && Storage::disk('public')->exists($order->payment_proof)) {
            Storage::disk('public')->delete($order->payment_proof);
        }

        $order->delete();

        $masjidDeletedNote = '';
        if ($request->boolean('delete_masjid') && $masjid && $masjid->orders()->count() === 0) {
            $deletedMasjidName = $masjid->name;
            $masjid->delete();
            $masjidDeletedNote = " Data masjid {$deletedMasjidName} yang tidak memiliki riwayat lain juga dihapus.";
        }

        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.deleted',
            title: 'Menghapus permanen pesanan dibatalkan / fiktif',
            description: trim("Nomor {$orderNumber} ({$masjidName}) dihapus permanen.{$masjidDeletedNote}"),
            subjectLabel: $masjidName,
            orderNumberOverride: $orderNumber,
        );

        return back()->with('success', "Pesanan fiktif/dibatalkan {$orderNumber} berhasil dihapus permanen.{$masjidDeletedNote}");
    }

    /**
     * Tampilan Kuitansi / Lembar Pelunasan Resmi.
     */
    public function receipt(int $id): View
    {
        $order = Order::with(['masjid', 'technician', 'photos', 'spareparts', 'serviceItems'])->findOrFail($id);

        // Susun teks pesan kuitansi ke WhatsApp DKM
        $cleanPhone = preg_replace('/[^0-9]/', '', $order->masjid->pic_phone);
        if (str_starts_with($cleanPhone, '08')) {
            $cleanPhone = '628' . substr($cleanPhone, 2);
        }

        $metodeText = self::resolvePaymentMethodLabel($order->payment_method);

        $tglBayar = $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') . ' WIB' : now()->translatedFormat('d F Y');
        $orderUrl = route('order.status', ['order_number' => $order->order_number]);

        $salutation = $order->masjid?->picSalutation() ?? 'Pengurus';
        $waText = "Assalamualaikum Wr. Wb. {$salutation},\n\n" .
            "Terima kasih atas kepercayaannya merawat AC di *{$order->masjid->name}*. Berikut bukti pelunasan resmi servis AC:\n\n" .
            "*KUITANSI RESMI HERLINK*\n" .
            "-------------------------------------\n" .
            "- *No. Kuitansi*: {$order->order_number}\n" .
            "- *Masjid*: {$order->masjid->name}\n" .
            "- *Teknisi*: " . ($order->technician->name ?? 'Tim Servis') . "\n" .
            "- *Layanan*: {$order->ac_count} Unit AC ({$order->dkm_complaint})\n" .
            "- *Biaya Servis*: Rp " . number_format($order->base_amount, 0, ',', '.') . "\n";

        if ($order->additional_amount > 0) {
            $waText .= "- *Tambahan Sparepart*: Rp " . number_format($order->additional_amount, 0, ',', '.') . " ({$order->additional_notes})\n";
        }

        $waText .= "- *TOTAL DIBAYAR*: Rp " . number_format($order->grandTotal(), 0, ',', '.') . "\n" .
            "- *Metode*: {$metodeText}\n" .
            "- *Waktu Pelunasan*: {$tglBayar}\n" .
            "- *Status*: LUNAS & SUDAH DIBAYAR\n" .
            "-------------------------------------\n\n" .
            "*Lihat Data Pesanan Anda*:\n" .
            "{$orderUrl}\n\n" .
            "Jazakumullahu khairan katsiran. Semoga AC masjid senantiasa sejuk dan membawa kenyamanan bagi para jamaah ibadah. Aamiin ya Rabbal 'Alamin.";

        $whatsappUrl = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($waText);
        $signatureData = self::getReceiptSignatureData();
        $pdfDownloadUrl = route('admin.order.receipt.pdf', $order->id);

        return view('admin.receipt', compact('order', 'whatsappUrl', 'metodeText', 'orderUrl', 'signatureData', 'pdfDownloadUrl'));
    }

    /**
     * Unduh langsung berkas PDF Kuitansi Resmi untuk Admin.
     */
    public function receiptPdf(int $id): Response
    {
        $order = Order::with(['masjid', 'technician', 'photos', 'spareparts', 'serviceItems'])->findOrFail($id);

        return self::buildReceiptPdfResponse($order);
    }

    /**
     * Bangun response unduhan PDF kuitansi 1 halaman A4 yang identik untuk Admin dan DKM.
     */
    public static function buildReceiptPdfResponse(Order $order): Response
    {
        $order->loadMissing(['masjid', 'technician', 'spareparts', 'serviceItems']);

        $metodeText = self::resolvePaymentMethodLabel($order->payment_method);
        $signatureData = self::getReceiptSignatureData();
        $logoDataUri = self::encodeImageToDataUri(public_path('images/posyantek.png'));
        $signatureDataUri = self::encodeImageToDataUri($signatureData['signature_file_path']);

        $pdf = Pdf::loadView('admin.receipt-pdf', compact(
            'order',
            'metodeText',
            'signatureData',
            'logoDataUri',
            'signatureDataUri'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Kuitansi-' . $order->order_number . '.pdf');
    }

    /**
     * Terjemahkan kode metode pembayaran menjadi label yang mudah dibaca pada kuitansi.
     */
    public static function resolvePaymentMethodLabel(?string $paymentMethod): string
    {
        return match ($paymentMethod) {
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cash' => 'Tunai (Dititipkan via Teknisi)',
            default => 'Lunas',
        };
    }

    /**
     * Ubah berkas gambar lokal menjadi data URI base64 agar ter-render keandalan penuh oleh DomPDF.
     */
    private static function encodeImageToDataUri(?string $absolutePath): ?string
    {
        if (! is_string($absolutePath) || $absolutePath === '' || ! is_file($absolutePath)) {
            return null;
        }

        $extension = strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION));

        if ($extension === 'webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $image = @imagecreatefromwebp($absolutePath);
            if ($image !== false) {
                ob_start();
                imagealphablending($image, false);
                imagesavealpha($image, true);
                imagepng($image);
                $pngData = ob_get_clean();
                imagedestroy($image);

                if (is_string($pngData) && $pngData !== '') {
                    return 'data:image/png;base64,' . base64_encode($pngData);
                }
            }
        }

        $contents = @file_get_contents($absolutePath);
        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return "data:{$mime};base64," . base64_encode($contents);
    }

    /**
     * Ambil pengaturan gambar tanda tangan & penanda tangan resmi kuitansi.
     *
     * @return array{signature_url: ?string, signature_file_path: ?string, has_uploaded_signature: bool, signer_role: string, signer_name: string}
     */
    public static function getReceiptSignatureData(): array
    {
        $settings = self::readReceiptSettings();
        $signerRole = trim((string) ($settings['signer_role'] ?? '')) ?: 'Pengelola Servis AC';
        $signerName = trim((string) ($settings['signer_name'] ?? '')) ?: 'Admin Operasional';
        $signaturePath = $settings['signature_path'] ?? null;

        if (is_string($signaturePath) && $signaturePath !== '' && Storage::disk('public')->exists($signaturePath)) {
            $version = Storage::disk('public')->lastModified($signaturePath);

            return [
                'signature_url' => asset('storage/' . $signaturePath) . '?v=' . $version,
                'signature_file_path' => Storage::disk('public')->path($signaturePath),
                'has_uploaded_signature' => true,
                'signer_role' => $signerRole,
                'signer_name' => $signerName,
            ];
        }

        $fallbackUrl = null;
        $fallbackFilePath = null;
        foreach (['ttd-admin.png', 'ttd-admin.webp', 'ttd-admin.jpg', 'ttd-admin.jpeg'] as $candidate) {
            $candidatePath = public_path('images/' . $candidate);
            if (file_exists($candidatePath)) {
                $fallbackUrl = asset('images/' . $candidate);
                $fallbackFilePath = $candidatePath;
                break;
            }
        }

        return [
            'signature_url' => $fallbackUrl,
            'signature_file_path' => $fallbackFilePath,
            'has_uploaded_signature' => false,
            'signer_role' => $signerRole,
            'signer_name' => $signerName,
        ];
    }

    /**
     * Simpan atau perbarui gambar tanda tangan & identitas penanda tangan kuitansi.
     */
    public function updateReceiptSignature(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'signer_role' => ['nullable', 'string', 'max:100'],
            'signer_name' => ['nullable', 'string', 'max:100'],
        ], [
            'signature.image' => 'File tanda tangan harus berupa gambar.',
            'signature.mimes' => 'Format gambar tanda tangan harus PNG, JPG, JPEG, atau WEBP.',
            'signature.max' => 'Ukuran gambar tanda tangan maksimal 2 MB.',
            'signer_role.max' => 'Jabatan penanda tangan maksimal 100 karakter.',
            'signer_name.max' => 'Nama penanda tangan maksimal 100 karakter.',
        ]);

        $settings = self::readReceiptSettings();

        if ($request->hasFile('signature')) {
            $oldPath = $settings['signature_path'] ?? null;
            if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $extension = $request->file('signature')->extension();
            $settings['signature_path'] = $request->file('signature')->storeAs('receipt', 'signature.' . $extension, 'public');
        }

        $settings['signer_role'] = trim((string) ($validated['signer_role'] ?? '')) ?: 'Pengelola Servis AC';
        $settings['signer_name'] = trim((string) ($validated['signer_name'] ?? '')) ?: 'Admin Operasional';

        self::writeReceiptSettings($settings);

        $imageActionNote = $request->hasFile('signature') ? ' (gambar tanda tangan baru diunggah)' : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'receipt_signature.updated',
            title: 'Memperbarui tanda tangan & penanda tangan resmi kuitansi',
            description: "Jabatan: {$settings['signer_role']} • Nama: {$settings['signer_name']}{$imageActionNote}.",
            subjectLabel: 'Pengaturan Kuitansi',
        );

        return back()->with('success', 'Pengaturan tanda tangan kuitansi berhasil disimpan.');
    }

    /**
     * Hapus gambar tanda tangan yang diunggah dari kuitansi.
     */
    public function destroyReceiptSignature(): RedirectResponse
    {
        $settings = self::readReceiptSettings();
        $oldPath = $settings['signature_path'] ?? null;

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $settings['signature_path'] = null;
        self::writeReceiptSettings($settings);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'receipt_signature.deleted',
            title: 'Menghapus gambar tanda tangan resmi kuitansi',
            description: 'Kuitansi kembali menggunakan badge Terverifikasi Lunas atau aset fallback jika tersedia.',
            subjectLabel: 'Pengaturan Kuitansi',
        );

        return back()->with('success', 'Gambar tanda tangan berhasil dihapus.');
    }

    /**
     * Baca konfigurasi tanda tangan kuitansi dari storage publik.
     *
     * @return array<string, mixed>
     */
    private static function readReceiptSettings(): array
    {
        if (! Storage::disk('public')->exists('receipt/settings.json')) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('public')->get('receipt/settings.json'), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Tulis konfigurasi tanda tangan kuitansi ke storage publik.
     *
     * @param array<string, mixed> $settings
     */
    private static function writeReceiptSettings(array $settings): void
    {
        Storage::disk('public')->put(
            'receipt/settings.json',
            json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Perbarui Kategori & Keterangan Foto Bukti Servis oleh Admin.
     * C3: Server-side MIME type verification using getMimeType() and GD getimagesize()
     */
    public function updatePhoto(Request $request, int $photo_id): RedirectResponse
    {
        $photo = OrderPhoto::findOrFail($photo_id);

        $validated = $request->validate([
            'photo_type' => ['required', 'in:sebelum,sesudah,sparepart'],
            'caption' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'file', 'max:5120'],
        ], [
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $payload = [
            'photo_type' => $validated['photo_type'],
            'caption' => $validated['caption'] ?? null,
        ];

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');

            // C3: Server-side MIME type verification
            if ($error = ImageUploadService::validate($file)) {
                return back()->withErrors(['photo' => $error])->withInput();
            }

            if ($photo->photo_url && Storage::disk('public')->exists($photo->photo_url)) {
                Storage::disk('public')->delete($photo->photo_url);
            }
            $payload['photo_url'] = ImageUploadService::store($file, 'order_photos', 'order', $photo->order_id);
        }

        $photo->update($payload);
        $photo->loadMissing('order.masjid');

        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'photo.updated',
            title: 'Admin memperbarui foto bukti servis',
            description: 'Kategori: ' . ucfirst((string) $photo->photo_type) . ($photo->caption ? " • Keterangan: {$photo->caption}" : ''),
            order: $photo->order,
        );

        return back()->with('success', 'Data foto bukti berhasil diperbarui.');
    }

    /**
     * Hapus Foto Bukti Servis oleh Admin.
     */
    public function destroyPhoto(int $photo_id): RedirectResponse
    {
        $photo = OrderPhoto::with('order.masjid')->findOrFail($photo_id);
        $order = $photo->order;
        $photoType = (string) $photo->photo_type;

        if ($photo->photo_url && Storage::disk('public')->exists($photo->photo_url)) {
            Storage::disk('public')->delete($photo->photo_url);
        }

        $photo->delete();

        if ($order !== null) {
            ActivityLog::record(
                category: ActivityLog::CATEGORY_STATUS,
                action: 'photo.deleted',
                title: 'Admin menghapus foto bukti servis',
                description: 'Kategori foto yang dihapus: ' . ucfirst($photoType) . '.',
                order: $order,
            );
        }

        return back()->with('success', 'Foto bukti servis berhasil dihapus.');
    }

    /**
     * Halaman Log Aktivitas Global (Operasional Pesanan & Data Master).
     */
    public function activityLogs(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $requestedCategory = (string) $request->query('category', 'all');
        $allowedCategories = array_merge(['all'], array_keys(ActivityLog::CATEGORIES));
        $category = in_array($requestedCategory, $allowedCategories, true) ? $requestedCategory : 'all';

        $rawCounts = ActivityLog::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categoryCounts = ['all' => (int) $rawCounts->sum()];
        foreach (array_keys(ActivityLog::CATEGORIES) as $key) {
            $categoryCounts[$key] = (int) ($rawCounts[$key] ?? 0);
        }

        $logs = ActivityLog::with('order:id,order_number,status')
            ->when($category !== 'all', function (Builder $query) use ($category): void {
                $query->where('category', $category);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = "%{$search}%";
                $query->where(function (Builder $subQuery) use ($like): void {
                    $subQuery->where('order_number', 'like', $like)
                        ->orWhere('subject_label', 'like', $like)
                        ->orWhere('actor_name', 'like', $like)
                        ->orWhere('title', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity-logs.index', compact('logs', 'search', 'category', 'categoryCounts'));
    }
}
