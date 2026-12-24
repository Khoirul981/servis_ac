<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AcUnit;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\OrderServiceItem;
use App\Models\OrderSparepart;
use App\Services\AcPricingService;
use App\Services\ImageUploadService;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function __construct(private readonly ReceiptService $receiptService) {}

    /**
     * Beranda Tugas Teknisi (Mobile View).
     */
    public function index(): View
    {
        $technicianId = Auth::id();

        // Tugas aktif hari ini (dijadwalkan atau sedang dikerjakan)
        $activeOrders = Order::with(['masjid', 'serviceItems'])
            ->where('technician_id', $technicianId)
            ->whereIn('status', [Order::STATUS_DIJADWALKAN, Order::STATUS_DIKERJAKAN])
            ->orderByRaw("CASE WHEN status = 'dikerjakan' THEN 1 WHEN status = 'dijadwalkan' THEN 2 ELSE 3 END")
            ->orderBy('service_date')
            ->get();

        // Tugas yang sudah selesai dikerjakan teknisi (pekerjaan selesai, menunggu verifikasi, menunggu bayar atau selesai)
        $completedOrders = Order::with(['masjid', 'serviceItems'])
            ->where('technician_id', $technicianId)
            ->whereIn('status', [
                Order::STATUS_PEKERJAAN_SELESAI,
                Order::STATUS_MENUNGGU_VERIFIKASI,
                Order::STATUS_MENUNGGU_BAYAR,
                Order::STATUS_SELESAI,
            ])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        return view('technician.dashboard', compact('activeOrders', 'completedOrders'));
    }

    /**
     * Lembar Kerja Lapangan untuk Pesanan Tertentu.
     */
    public function show(int $id): View
    {
        $order = Order::with(['masjid.acUnits', 'photos', 'spareparts', 'serviceItems'])->findOrFail($id);

        // Pastikan teknisi hanya bisa mengakses order miliknya
        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak ditugaskan untuk pesanan ini.');
        }

        // Tautan navigasi Google Maps
        $encodedAddress = urlencode($order->masjid->name.', '.$order->masjid->address);
        $mapsUrl = "https://www.google.com/maps/search/?api=1&query={$encodedAddress}";

        // Tautan WhatsApp ke DKM/Marbot
        $whatsappUrl = $order->waTechnicianUrl((string) Auth::user()->name);

        return view('technician.show', compact('order', 'mapsUrl', 'whatsappUrl'));
    }

    /**
     * Lembar Kerja Teknisi versi cetak (A4) untuk dibawa ke lokasi fisik.
     */
    public function printWorkOrder(int $id): View
    {
        $order = Order::with(['masjid.acUnits', 'spareparts', 'serviceItems'])->findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak ditugaskan untuk pesanan ini.');
        }

        return view('technician.print', compact('order'));
    }

    /**
     * Tombol 1: Mulai Bekerja di Lokasi (dijadwalkan -> dikerjakan).
     */
    public function startWork(int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status === Order::STATUS_DIJADWALKAN) {
            $activeOtherOrder = Order::with('masjid')
                ->where('technician_id', Auth::id())
                ->where('id', '!=', $order->id)
                ->where('status', Order::STATUS_DIKERJAKAN)
                ->first();

            if ($activeOtherOrder) {
                $masjidName = $activeOtherOrder->masjid?->name ?? 'masjid lain';

                return back()->with(
                    'error',
                    "Anda masih mengerjakan pesanan {$activeOtherOrder->order_number} di {$masjidName}. Selesaikan pekerjaan tersebut atau batalkan status tiba terlebih dahulu sebelum memulai pekerjaan lain."
                );
            }

            $order->update([
                'status' => Order::STATUS_DIKERJAKAN,
            ]);

            ActivityLog::record(
                category: ActivityLog::CATEGORY_STATUS,
                action: 'order.work_started',
                title: 'Mulai pengerjaan di lokasi',
                order: $order,
                meta: [
                    'order_number' => $order->order_number,
                    'previous_status' => Order::STATUS_DIJADWALKAN,
                    'new_status' => Order::STATUS_DIKERJAKAN,
                ],
            );
        }

        return back()->with('success', 'Status diperbarui: Anda sedang mengerjakan servis di lokasi.');
    }

    /**
     * Batalkan Status Tiba (dikerjakan -> dijadwalkan).
     */
    public function revertWork(int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data terkunci.');
        }

        if ($order->status === Order::STATUS_DIKERJAKAN) {
            $order->update([
                'status' => Order::STATUS_DIJADWALKAN,
            ]);

            ActivityLog::record(
                category: ActivityLog::CATEGORY_STATUS,
                action: 'order.work_reverted',
                title: 'Batalkan status tiba di lokasi',
                order: $order,
                meta: [
                    'order_number' => $order->order_number,
                    'previous_status' => Order::STATUS_DIKERJAKAN,
                    'new_status' => Order::STATUS_DIJADWALKAN,
                ],
            );
        }

        return back()->with('success', 'Status pengerjaan dibatalkan. Pesanan kembali ke status dijadwalkan.');
    }

    /**
     * Tombol 2: Unggah Foto Bukti Servis (Sebelum / Sesudah / Sparepart).
     * C3: Server-side MIME type verification using getMimeType() and GD getimagesize()
     */
    public function uploadPhoto(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data foto terkunci.');
        }

        $request->validate([
            'photo' => ['required', 'file', 'max:5120'], // Max 5MB
            'photo_type' => ['required', 'in:sebelum,sesudah,sparepart'],
            'caption' => ['nullable', 'string', 'max:255'],
        ], [
            'photo.required' => 'Foto bukti servis wajib dipilih atau diambil melalui kamera.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $file = $request->file('photo');

        // C3: Server-side MIME type verification
        if ($error = ImageUploadService::validate($file)) {
            return back()->withErrors(['photo' => $error])->withInput();
        }

        $path = ImageUploadService::store($file, 'order_photos', 'order', $order->id);

        OrderPhoto::create([
            'order_id' => $order->id,
            'photo_url' => $path,
            'photo_type' => $request->input('photo_type'),
            'caption' => $request->input('caption'),
        ]);

        return back()->with('success', 'Foto bukti berhasil diunggah!');
    }

    /**
     * Perbarui Kategori & Keterangan Foto Bukti Servis.
     * C3: Server-side MIME type verification using getMimeType() and GD getimagesize()
     */
    public function updatePhoto(Request $request, int $photo_id): RedirectResponse
    {
        $photo = OrderPhoto::with('order')->findOrFail($photo_id);

        if ($photo->order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($photo->order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data foto terkunci.');
        }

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

        return back()->with('success', 'Data foto bukti berhasil diperbarui.');
    }

    /**
     * Hapus Foto Bukti Servis.
     */
    public function destroyPhoto(int $photo_id): RedirectResponse
    {
        $photo = OrderPhoto::with('order')->findOrFail($photo_id);

        if ($photo->order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($photo->order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data foto terkunci.');
        }

        if ($photo->photo_url && Storage::disk('public')->exists($photo->photo_url)) {
            Storage::disk('public')->delete($photo->photo_url);
        }

        $photo->delete();

        return back()->with('success', 'Foto bukti servis berhasil dihapus.');
    }

    /**
     * Tombol 3: Tambah Suku Cadang / Freon / Tindakan Tambahan.
     */
    public function addSparepart(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data suku cadang terkunci.');
        }

        if ($request->has('item_name')) {
            $validated = $request->validate([
                'item_name' => ['required', 'string', 'max:255'],
                'quantity' => ['required', 'integer', 'min:1', 'max:999'],
                'price' => ['required', 'numeric', 'min:0'],
            ], [
                'item_name.required' => 'Nama suku cadang / tindakan wajib diisi.',
                'quantity.min' => 'Jumlah minimal 1 unit.',
                'price.required' => 'Harga satuan wajib diisi.',
            ]);

            $subtotal = (float) $validated['price'] * (int) $validated['quantity'];

            OrderSparepart::create([
                'order_id' => $order->id,
                'item_name' => trim($validated['item_name']),
                'quantity' => (int) $validated['quantity'],
                'price' => (float) $validated['price'],
                'subtotal' => $subtotal,
            ]);

            $order->recalculateSpareparts();

            $qty = (int) $validated['quantity'];
            $itemName = trim($validated['item_name']);
            ActivityLog::record(
                category: ActivityLog::CATEGORY_SPAREPART,
                action: 'sparepart.created',
                title: 'Menambahkan biaya suku cadang',
                description: "{$qty}x {$itemName} (Rp ".number_format($subtotal, 0, ',', '.').'). Total tagihan menjadi Rp '.number_format($order->grandTotal(), 0, ',', '.').'.',
                order: $order,
            );

            return back()->with('success', "Suku cadang '{$validated['item_name']}' berhasil ditambahkan.");
        }

        $request->validate([
            'additional_amount' => ['required', 'numeric', 'min:0'],
            'additional_notes' => ['required', 'string', 'max:1000'],
        ], [
            'additional_amount.required' => 'Nominal biaya tambahan wajib diisi.',
            'additional_notes.required' => 'Rincian suku cadang / tindakan tambahan wajib diisi.',
        ]);

        $order->spareparts()->delete();
        OrderSparepart::create([
            'order_id' => $order->id,
            'item_name' => trim((string) $request->input('additional_notes')),
            'quantity' => 1,
            'price' => (float) $request->input('additional_amount'),
            'subtotal' => (float) $request->input('additional_amount'),
        ]);

        $order->update([
            'additional_amount' => $request->input('additional_amount'),
            'additional_notes' => $request->input('additional_notes'),
        ]);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_SPAREPART,
            action: 'sparepart.created',
            title: 'Mencatat biaya tambahan suku cadang',
            description: trim((string) $request->input('additional_notes')).' (Rp '.number_format((float) $request->input('additional_amount'), 0, ',', '.').').',
            order: $order,
        );

        return back()->with('success', 'Biaya tambahan sparepart berhasil dicatat.');
    }

    /**
     * Perbarui Rincian Suku Cadang Tertentu.
     */
    public function updateSparepart(Request $request, int $sparepart_id): RedirectResponse
    {
        $sparepart = OrderSparepart::with('order')->findOrFail($sparepart_id);

        if ($sparepart->order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($sparepart->order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data suku cadang terkunci.');
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'price' => ['required', 'numeric', 'min:0'],
        ], [
            'item_name.required' => 'Nama suku cadang / tindakan wajib diisi.',
            'quantity.min' => 'Jumlah minimal 1 unit.',
            'price.required' => 'Harga satuan wajib diisi.',
        ]);

        $oldSummary = "{$sparepart->quantity}x {$sparepart->item_name} (Rp ".number_format((float) $sparepart->subtotal, 0, ',', '.').')';
        $subtotal = (float) $validated['price'] * (int) $validated['quantity'];

        $sparepart->update([
            'item_name' => trim($validated['item_name']),
            'quantity' => (int) $validated['quantity'],
            'price' => (float) $validated['price'],
            'subtotal' => $subtotal,
        ]);

        $sparepart->order->recalculateSpareparts();

        $newSummary = "{$sparepart->quantity}x {$sparepart->item_name} (Rp ".number_format($subtotal, 0, ',', '.').')';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_SPAREPART,
            action: 'sparepart.updated',
            title: 'Memperbarui rincian suku cadang',
            description: "Item {$sparepart->item_name} diperbarui oleh teknisi.",
            order: $sparepart->order,
            meta: [
                'before' => $oldSummary,
                'after' => $newSummary,
                'impact' => 'Total tagihan kini Rp '.number_format($sparepart->order->grandTotal(), 0, ',', '.'),
            ],
        );

        return back()->with('success', 'Data suku cadang berhasil diperbarui.');
    }

    /**
     * Hapus Satu Item Suku Cadang.
     */
    public function destroySparepartItem(int $sparepart_id): RedirectResponse
    {
        $sparepart = OrderSparepart::with('order')->findOrFail($sparepart_id);

        if ($sparepart->order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($sparepart->order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data suku cadang terkunci.');
        }

        $order = $sparepart->order;
        $deletedSummary = "{$sparepart->quantity}x {$sparepart->item_name} (Rp ".number_format((float) $sparepart->subtotal, 0, ',', '.').')';
        $sparepart->delete();
        $order->recalculateSpareparts();

        ActivityLog::record(
            category: ActivityLog::CATEGORY_SPAREPART,
            action: 'sparepart.deleted',
            title: 'Menghapus item suku cadang',
            description: "Item {$deletedSummary} dihapus dari daftar biaya tambahan.",
            order: $order,
            meta: [
                'before' => $deletedSummary,
                'impact' => 'Total tagihan kini Rp '.number_format($order->grandTotal(), 0, ',', '.'),
            ],
        );

        return back()->with('success', 'Item suku cadang berhasil dihapus.');
    }

    /**
     * Tambahkan item layanan baru oleh teknisi saat pemeriksaan di lokasi.
     */
    public function storeServiceItem(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($redirect = $this->ensureEditableServiceOrder($order)) {
            return $redirect;
        }

        $validated = $this->validateServiceItem($request);
        $ratePerUnit = AcPricingService::getRate($validated['service_category'], $validated['ac_type']);
        $quantity = (int) $validated['quantity'];
        $subtotal = $ratePerUnit * $quantity;
        $oldBaseAmount = (float) $order->base_amount;

        $createdItem = $order->serviceItems()->create([
            'ac_unit_id' => null,
            'room_name' => $validated['room_name'],
            'ac_type' => $validated['ac_type'],
            'service_category' => $validated['service_category'],
            'quantity' => $quantity,
            'price_per_unit' => $ratePerUnit,
            'subtotal' => $subtotal,
        ]);

        $order->recalculateServiceItems();

        $afterLabel = $this->formatServiceItemSummary($createdItem);
        ActivityLog::record(
            category: ActivityLog::CATEGORY_SERVICE,
            action: 'service_item.created',
            title: 'Menambahkan item layanan baru di lokasi',
            description: 'Penambahan unit/layanan baru ditemukan saat pemeriksaan di lokasi.',
            order: $order,
            meta: [
                'after' => $afterLabel,
                'impact' => $this->formatBaseAmountImpact($oldBaseAmount, (float) $order->base_amount),
            ],
        );

        return back()->with('success', 'Item layanan berhasil ditambahkan dan biaya awal telah diperbarui.');
    }

    /**
     * Sesuaikan item layanan (kapasitas PK, kategori, ruangan, jumlah) di lokasi.
     */
    public function updateServiceItem(Request $request, int $service_item_id): RedirectResponse
    {
        $serviceItem = OrderServiceItem::with('order')->findOrFail($service_item_id);
        $order = $serviceItem->order;

        if ($redirect = $this->ensureEditableServiceOrder($order)) {
            return $redirect;
        }

        $validated = $this->validateServiceItem($request);
        $ratePerUnit = AcPricingService::getRate($validated['service_category'], $validated['ac_type']);
        $quantity = (int) $validated['quantity'];
        $oldLabel = $this->formatServiceItemSummary($serviceItem);
        $oldBaseAmount = (float) $order->base_amount;

        $serviceItem->update([
            'room_name' => $validated['room_name'],
            'ac_type' => $validated['ac_type'],
            'service_category' => $validated['service_category'],
            'quantity' => $quantity,
            'price_per_unit' => $ratePerUnit,
            'subtotal' => $ratePerUnit * $quantity,
        ]);

        $order->recalculateServiceItems();
        $freshItem = $serviceItem->fresh() ?? $serviceItem;
        $newLabel = $this->formatServiceItemSummary($freshItem);

        $roomNote = $freshItem->room_name ? " ({$freshItem->room_name})" : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_SERVICE,
            action: 'service_item.updated',
            title: "Menyesuaikan item layanan di lokasi{$roomNote}",
            description: 'Kapasitas PK, kategori layanan, ruangan, atau jumlah unit disesuaikan dengan kondisi fisik di masjid.',
            order: $order,
            meta: [
                'before' => $oldLabel,
                'after' => $newLabel,
                'impact' => $this->formatBaseAmountImpact($oldBaseAmount, (float) $order->base_amount),
            ],
        );

        return back()->with('success', 'Item layanan dan biaya awal berhasil disesuaikan.');
    }

    /**
     * Hapus item layanan di lokasi (minimal 1 item tetap dipertahankan).
     */
    public function destroyServiceItem(int $service_item_id): RedirectResponse
    {
        $serviceItem = OrderServiceItem::with('order')->findOrFail($service_item_id);
        $order = $serviceItem->order;

        if ($redirect = $this->ensureEditableServiceOrder($order)) {
            return $redirect;
        }

        if ($order->serviceItems()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 item layanan dalam pesanan.');
        }

        $deletedLabel = $this->formatServiceItemSummary($serviceItem);
        $oldBaseAmount = (float) $order->base_amount;

        $serviceItem->delete();
        $order->recalculateServiceItems();

        ActivityLog::record(
            category: ActivityLog::CATEGORY_SERVICE,
            action: 'service_item.deleted',
            title: 'Menghapus item layanan di lokasi',
            description: "Item {$deletedLabel} dihapus oleh teknisi.",
            order: $order,
            meta: [
                'before' => $deletedLabel,
                'impact' => $this->formatBaseAmountImpact($oldBaseAmount, (float) $order->base_amount),
            ],
        );

        return back()->with('success', 'Item layanan berhasil dihapus dan biaya awal telah diperbarui.');
    }

    /**
     * Format ringkasan satu baris item layanan untuk audit log.
     */
    private function formatServiceItemSummary(OrderServiceItem $item): string
    {
        $roomText = $item->room_name ? " [{$item->room_name}]" : '';

        return "{$item->quantity}x {$item->ac_type} {$item->service_category}{$roomText} (Rp ".number_format((float) $item->subtotal, 0, ',', '.').')';
    }

    /**
     * Format ringkasan selisih perubahan biaya awal pesanan untuk audit log.
     */
    private function formatBaseAmountImpact(float $oldAmount, float $newAmount): string
    {
        $delta = $newAmount - $oldAmount;
        if ($delta > 0) {
            return 'Biaya awal disesuaikan +Rp '.number_format($delta, 0, ',', '.').' menjadi Rp '.number_format($newAmount, 0, ',', '.').' (tarif resmi)';
        }
        if ($delta < 0) {
            return 'Biaya awal disesuaikan -Rp '.number_format(abs($delta), 0, ',', '.').' menjadi Rp '.number_format($newAmount, 0, ',', '.').' (tarif resmi)';
        }

        return 'Biaya awal tetap Rp '.number_format($newAmount, 0, ',', '.').' (tarif resmi)';
    }

    /**
     * Pastikan pesanan dimiliki teknisi yang bertugas dan masih berstatus dikerjakan.
     */
    private function ensureEditableServiceOrder(Order $order): ?RedirectResponse
    {
        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        if ($order->status !== Order::STATUS_DIKERJAKAN) {
            return back()->with('error', 'Item layanan hanya dapat disesuaikan saat pekerjaan sedang dikerjakan.');
        }

        return null;
    }

    /**
     * Validasi input item layanan yang disesuaikan teknisi.
     *
     * @return array{room_name: ?string, ac_type: string, service_category: string, quantity: int}
     */
    private function validateServiceItem(Request $request): array
    {
        $validated = $request->validate([
            'room_name' => ['nullable', 'string', 'max:120'],
            'ac_type' => ['required', 'string', Rule::in(array_keys(AcUnit::CAPACITY_OPTIONS))],
            'service_category' => ['required', 'string', Rule::in(array_keys(AcPricingService::getCategories()))],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $roomName = isset($validated['room_name']) ? trim((string) $validated['room_name']) : '';

        return [
            'room_name' => $roomName !== '' ? $roomName : null,
            'ac_type' => (string) $validated['ac_type'],
            'service_category' => (string) $validated['service_category'],
            'quantity' => (int) $validated['quantity'],
        ];
    }

    /**
     * Hapus Seluruh Biaya Tambahan Sparepart / Freon.
     */
    public function removeSparepart(int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isWorkCompleted()) {
            return back()->with('error', 'Pekerjaan servis telah selesai dikonfirmasi dan data suku cadang terkunci.');
        }

        $order->spareparts()->delete();
        $order->update([
            'additional_amount' => 0,
            'additional_notes' => null,
        ]);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_SPAREPART,
            action: 'sparepart.cleared',
            title: 'Menghapus seluruh biaya tambahan suku cadang',
            description: 'Seluruh catatan suku cadang dibersihkan sehingga biaya tambahan kembali Rp 0.',
            order: $order,
        );

        return back()->with('success', 'Catatan biaya tambahan sparepart berhasil dihapus.');
    }

    /**
     * Tombol 4: Konfirmasi Selesai Pekerjaan Servis (dikerjakan -> pekerjaan_selesai).
     * Wajib ada minimal 1 foto "Sebelum" DAN 1 foto "Sesudah" terunggah di Langkah 2.
     * Setelah ini, data pengerjaan fisik TERKUNCI dan teknisi dialihkan ke halaman pelaporan pembayaran terpisah.
     * H3: Server-side workflow enforcement - check photos count > 0 and status === dikerjakan
     */
    public function completeWork(Request $request, int $id): RedirectResponse
    {
        $order = Order::with('photos')->findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        if ($order->isWorkCompleted()) {
            return redirect()->route('technician.order.payment', $order->id);
        }

        // H3: Server-side workflow enforcement
        // Check status === 'dikerjakan'
        if ($order->status !== Order::STATUS_DIKERJAKAN) {
            return back()->with('error', 'Pekerjaan hanya bisa diselesaikan dari status "Sedang Dikerjakan".');
        }

        // Check required photo types: sebelum AND sesudah
        if (! $order->hasSebelumPhoto()) {
            return back()->with('error', 'Wajib mengunggah minimal 1 foto "Sebelum" (sebelum servis) sebelum menyelesaikan pekerjaan.');
        }

        if (! $order->hasSesudahPhoto()) {
            return back()->with('error', 'Wajib mengunggah minimal 1 foto "Sesudah" (sesudah servis) sebelum menyelesaikan pekerjaan.');
        }

        $order->update([
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
        ]);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.completed',
            title: 'Menyelesaikan pekerjaan servis & mengunci data',
            description: 'Pekerjaan selesai dan data terkunci.',
            order: $order,
        );

        // Perbarui tanggal servis terakhir di master masjid
        $order->masjid->update([
            'last_service_date' => now()->toDateString(),
        ]);

        $photoCount = $order->photos->count();
        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.completed',
            title: 'Menyelesaikan pekerjaan servis & mengunci data',
            description: "{$photoCount} foto bukti terunggah. Item layanan dan suku cadang dikunci permanen.",
            order: $order,
        );

        return redirect()->route('technician.order.payment', $order->id)
            ->with('success', "Alhamdulillah! Pekerjaan servis di {$order->masjid->name} telah selesai dikonfirmasi dan data pengerjaan terkunci. Silakan unggah bukti transfer/pembayaran dari pengurus DKM.");
    }

    /**
     * Halaman Khusus Pelaporan & Upload Bukti Pembayaran oleh Teknisi.
     */
    public function paymentView(int $id): View
    {
        $order = Order::with(['masjid', 'photos', 'spareparts', 'serviceItems'])->findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak ditugaskan untuk pesanan ini.');
        }

        return view('technician.payment', compact('order'));
    }

    /**
     * Unggah Foto Bukti Pembayaran dari DKM ke Admin (status -> menunggu_verifikasi).
     * C3: Server-side MIME type verification using getMimeType() and GD getimagesize()
     * Cash payments require handover photo proof (foto kedua tangan memegang uang).
     */
    public function uploadPaymentProof(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403);
        }

        // Pesanan yang sudah final (lunas/selesai atau dibatalkan) tidak boleh dikembalikan
        // ke tahap verifikasi pembayaran lagi.
        if (in_array($order->status, [Order::STATUS_SELESAI, Order::STATUS_BATAL], true)) {
            return back()->with('error', 'Pesanan telah berstatus final dan tidak dapat diubah lagi.');
        }

        // Semua metode pembayaran wajib melampirkan bukti (transfer/QRIS: tangkapan layar,
        // tunai: foto serah terima uang). Pesanan tidak boleh selesai tanpa bukti pembayaran.
        // Jika bukti sudah ada, pembaruan metode pembayaran boleh tanpa unggah ulang file.
        $proofRule = empty($order->payment_proof) ? 'required' : 'nullable';

        $rules = [
            'payment_method' => ['required', 'in:transfer,qris,cash'],
            'payment_proof' => [$proofRule, 'file', 'max:5120'],
            'payer_name' => ['nullable', 'string', 'max:100'],
            'payer_relation' => ['nullable', 'string', 'max:50'],
        ];

        $messages = [
            'payment_method.required' => 'Pilih metode pembayaran yang digunakan pengurus DKM.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'payment_proof.required' => 'Foto bukti pembayaran wajib dilampirkan (tangkapan layar transfer/QRIS atau foto serah terima uang tunai).',
            'payment_proof.max' => 'Ukuran foto bukti pembayaran maksimal 5 MB.',
        ];

        $validated = $request->validate($rules, $messages);

        $payload = [
            'payment_method' => $validated['payment_method'],
            'payer_name' => filled($validated['payer_name'] ?? null) ? trim((string) $validated['payer_name']) : null,
            'payer_relation' => filled($validated['payer_relation'] ?? null) ? trim((string) $validated['payer_relation']) : null,
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
        ];

        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');

            // C3: Server-side MIME type verification
            if ($error = ImageUploadService::validate($file)) {
                return back()->withErrors(['payment_proof' => $error])->withInput();
            }

            if ($order->payment_proof && Storage::disk('public')->exists($order->payment_proof)) {
                Storage::disk('public')->delete($order->payment_proof);
            }
            $payload['payment_proof'] = ImageUploadService::store($file, 'payment_proofs', 'payment', $order->id);
        }

        $order->update($payload);

        $metodeLabel = $this->receiptService->resolvePaymentMethodLabel($validated['payment_method']);
        $payerInfo = $payload['payer_name']
            ? ' • Pembayar: '.$payload['payer_name'].($payload['payer_relation'] ? " ({$payload['payer_relation']})" : '')
            : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_PAYMENT,
            action: 'payment.proof_uploaded',
            title: 'Mengunggah foto bukti pembayaran',
            description: "Metode: {$metodeLabel} • Total tagihan: Rp ".number_format($order->grandTotal(), 0, ',', '.').$payerInfo.'. Menunggu verifikasi Admin.',
            order: $order,
        );

        return redirect()->route('technician.order.payment', $order->id)
            ->with('success', 'Foto bukti pembayaran berhasil dikirim ke Admin. Status pesanan kini menunggu verifikasi Admin.');
    }

    /**
     * Tambah Unit AC Baru untuk Masjid yang Ditugaskan ke Teknisi Ini.
     */
    public function storeAcUnit(Request $request, int $id): RedirectResponse
    {
        $order = Order::with('masjid')->findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola unit AC masjid ini.');
        }

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:100'],
            'ac_type' => ['required', 'string', Rule::in(array_keys(AcUnit::CAPACITY_OPTIONS))],
            'brand' => ['nullable', 'string', 'max:50'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'room_name.required' => 'Nama ruangan / lokasi penempatan AC wajib diisi.',
            'ac_type.required' => 'Tipe / PK AC wajib diisi.',
            'ac_type.in' => 'Pilihan tipe / kapasitas PK AC tidak valid.',
            'quantity.min' => 'Jumlah unit minimal 1.',
        ]);

        $unit = AcUnit::create([
            'masjid_id' => $order->masjid_id,
            'room_name' => trim($validated['room_name']),
            'ac_type' => trim($validated['ac_type']),
            'brand' => ! empty($validated['brand']) ? trim($validated['brand']) : null,
            'quantity' => (int) ($validated['quantity'] ?? 1),
        ]);

        $masjidName = $order->masjid?->name ?? 'Masjid';
        $brandText = $unit->brand ? " • Merk {$unit->brand}" : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'ac_unit.created',
            title: 'Menambahkan unit AC baru ke data master masjid',
            description: "{$unit->room_name} • {$unit->ac_type}{$brandText} ({$unit->quantity} Unit).",
            subjectLabel: "Master Unit AC • {$masjidName}",
        );

        return back()->with('success', 'Data unit AC baru untuk masjid ini berhasil ditambahkan.');
    }

    /**
     * Perbarui Data Unit AC Masjid yang Ditugaskan ke Teknisi Ini.
     */
    public function updateAcUnit(Request $request, int $id, int $unit_id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola unit AC masjid ini.');
        }

        $unit = AcUnit::where('masjid_id', $order->masjid_id)->findOrFail($unit_id);

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:100'],
            'ac_type' => ['required', 'string', Rule::in(array_keys(AcUnit::CAPACITY_OPTIONS))],
            'brand' => ['nullable', 'string', 'max:50'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'room_name.required' => 'Nama ruangan / lokasi penempatan AC wajib diisi.',
            'ac_type.required' => 'Tipe / PK AC wajib diisi.',
            'ac_type.in' => 'Pilihan tipe / kapasitas PK AC tidak valid.',
            'quantity.min' => 'Jumlah unit minimal 1.',
        ]);

        $unit->update([
            'room_name' => trim($validated['room_name']),
            'ac_type' => trim($validated['ac_type']),
            'brand' => ! empty($validated['brand']) ? trim($validated['brand']) : null,
            'quantity' => (int) ($validated['quantity'] ?? $unit->quantity ?? 1),
        ]);

        $order->loadMissing('masjid');
        $masjidName = $order->masjid?->name ?? 'Masjid';
        $brandText = $unit->brand ? " • Merk {$unit->brand}" : '';
        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'ac_unit.updated',
            title: 'Memperbarui data unit AC pada master masjid',
            description: "{$unit->room_name} • {$unit->ac_type}{$brandText} ({$unit->quantity} Unit).",
            subjectLabel: "Master Unit AC • {$masjidName}",
        );

        return back()->with('success', 'Data unit AC berhasil diperbarui.');
    }

    /**
     * Hapus Unit AC Masjid yang Ditugaskan ke Teknisi Ini.
     */
    public function destroyAcUnit(int $id, int $unit_id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->technician_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola unit AC masjid ini.');
        }

        $unit = AcUnit::where('masjid_id', $order->masjid_id)->findOrFail($unit_id);
        $unitSummary = "{$unit->room_name} • {$unit->ac_type} ({$unit->quantity} Unit)";
        $order->loadMissing('masjid');
        $masjidName = $order->masjid?->name ?? 'Masjid';
        $unit->delete();

        ActivityLog::record(
            category: ActivityLog::CATEGORY_MASTER,
            action: 'ac_unit.deleted',
            title: 'Menghapus unit AC dari data master masjid',
            description: $unitSummary,
            subjectLabel: "Master Unit AC • {$masjidName}",
        );

        return back()->with('success', 'Data unit AC berhasil dihapus.');
    }
}
