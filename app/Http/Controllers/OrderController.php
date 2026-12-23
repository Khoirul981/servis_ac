<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AcUnit;
use App\Models\Masjid;
use App\Models\Order;
use App\Models\User;
use App\Services\AcPricingService;
use App\Services\ReceiptService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private readonly ReceiptService $receiptService) {}

    /**
     * Tampilkan formulir pemesanan servis publik (Ramah Bapak-Bapak / DKM).
     */
    public function create(): View
    {
        $masjids = Masjid::with('acUnits')
            ->select('id', 'name', 'address', 'pic_name', 'pic_phone')
            ->orderBy('name')
            ->get();

        $turnstileSiteKey = $this->turnstileSiteKey();

        return view('order.create', compact('masjids', 'turnstileSiteKey'));
    }

    /**
     * Endpoint autocomplete / pencarian cepat data masjid.
     */
    public function searchMasjid(Request $request): JsonResponse
    {
        $query = trim($request->input('q', ''));

        if (empty($query)) {
            return response()->json([]);
        }

        $results = Masjid::with('acUnits')
            ->where('name', 'like', "%{$query}%")
            ->orWhere('address', 'like', "%{$query}%")
            ->limit(10)
            ->get(['id', 'name', 'address', 'pic_name', 'pic_phone']);

        return response()->json($results);
    }

    /**
     * Simpan pesanan servis baru dari DKM.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Perlindungan Anti-Spam (Honeypot)
        if (! empty($request->input('website'))) {
            // Kolom jebakan terisi -> bot spam, tolak tanpa memproses
            return redirect()->route('home');
        }

        // 2. Perlindungan Anti-Spam (maks 3/nomor WA dan 5/IP per jam)
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $request->input('pic_phone')) ?? '';
        if (str_starts_with($cleanPhone, '628')) {
            $cleanPhone = '08'.substr($cleanPhone, 3);
        }

        $rateLimitKey = 'order-submission:'.($cleanPhone ?: $request->ip());
        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $minutes = ceil($seconds / 60);

            return back()->withInput()->withErrors([
                'pic_phone' => "Terlalu banyak permintaan pemesanan dari nomor ini. Mohon tunggu {$minutes} menit lagi sebelum memesan kembali.",
            ]);
        }

        $ipRateLimitKey = 'order-submission-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($ipRateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($ipRateLimitKey);
            $minutes = ceil($seconds / 60);

            return back()->withInput()->withErrors([
                'pic_phone' => "Terlalu banyak permintaan pemesanan dari perangkat ini. Mohon tunggu {$minutes} menit lagi sebelum memesan kembali.",
            ]);
        }

        // 3. Validasi Data Masukan
        $validated = $request->validate([
            'is_new_masjid' => ['required', 'in:0,1'],
            'masjid_id' => ['nullable', 'required_if:is_new_masjid,0', 'exists:masjids,id'],
            'new_masjid_name' => ['nullable', 'required_if:is_new_masjid,1', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'pic_name' => ['required', 'string', 'max:150'],
            'pic_phone' => ['required', 'string', 'regex:/^(08|628|\+628)[0-9]{8,12}$/'],
            'dkm_complaint' => ['nullable', 'string'],
            'ac_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'service_items' => ['nullable', 'array', 'min:1'],
            'service_items.*.ac_type' => ['nullable', 'string', 'max:50'],
            'service_items.*.service_category' => ['nullable', 'string', 'max:100'],
            'service_items.*.room_name' => ['nullable', 'string', 'max:100'],
            'service_items.*.ac_unit_id' => ['nullable', 'integer', 'exists:ac_units,id'],
            'service_items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'service_date' => ['nullable', 'date'],
            'service_time' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'contact_role' => ['nullable', 'string', 'in:dkm,marbot,warga'],
        ], [
            'pic_phone.regex' => 'Format nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit). Contoh: 081284561920.',
            'pic_name.required' => 'Nama pengurus / kontak wajib diisi.',
            'address.required' => 'Alamat masjid wajib diisi.',
        ]);

        // 3b. Filter Pola Nomor WhatsApp Asal-asalan / Fiktif
        if ($this->isSuspiciousFakePhone($cleanPhone)) {
            return back()->withInput()->withErrors([
                'pic_phone' => 'Nomor WhatsApp tampak tidak valid (pola angka berulang/berurutan). Mohon masukkan nomor WhatsApp aktif Anda yang sebenarnya.',
            ]);
        }

        // 3c. Verifikasi Cloudflare Turnstile (Aktif otomatis jika key di .env terisi)
        if ($this->turnstileSiteKey() !== null) {
            $turnstileToken = trim((string) $request->input('cf-turnstile-response', ''));

            if ($turnstileToken === '') {
                return back()->withInput()->withErrors([
                    'cf-turnstile-response' => 'Verifikasi keamanan wajib diselesaikan sebelum mengirim pesanan.',
                ]);
            }

            try {
                $turnstileResponse = Http::asForm()->timeout(8)->post(
                    'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                    [
                        'secret' => (string) config('services.turnstile.secret_key'),
                        'response' => $turnstileToken,
                        'remoteip' => $request->ip(),
                    ]
                );

                if (! $turnstileResponse->successful() || ! (bool) $turnstileResponse->json('success', false)) {
                    return back()->withInput()->withErrors([
                        'cf-turnstile-response' => 'Verifikasi keamanan otomatis gagal. Silakan muat ulang halaman dan coba kirim kembali.',
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('Cloudflare Turnstile verification error', ['message' => $e->getMessage()]);

                return back()->withInput()->withErrors([
                    'cf-turnstile-response' => 'Layanan verifikasi keamanan sedang tidak dapat dihubungi. Silakan coba kirim ulang beberapa saat lagi.',
                ]);
            }
        }

        // 3d. Cegah Pesanan Aktif Ganda pada Masjid & Tanggal yang Sama (sebelum buat/ubah Masjid)
        $targetServiceDate = ! empty($validated['service_date'])
            ? Carbon::parse((string) $validated['service_date'])->toDateString()
            : now()->addDay()->toDateString();

        $activeStatuses = [
            Order::STATUS_PESANAN_BARU,
            Order::STATUS_DIJADWALKAN,
            Order::STATUS_DIKERJAKAN,
        ];

        if ($validated['is_new_masjid'] === '0') {
            $duplicateOrder = Order::where('masjid_id', $validated['masjid_id'])
                ->whereIn('status', $activeStatuses)
                ->whereDate('service_date', $targetServiceDate)
                ->first();
        } else {
            $normalizedNewName = mb_strtolower(trim((string) $validated['new_masjid_name']));
            $duplicateOrder = Order::whereIn('status', $activeStatuses)
                ->whereDate('service_date', $targetServiceDate)
                ->whereHas('masjid', function ($query) use ($cleanPhone, $normalizedNewName): void {
                    $query->where('pic_phone', $cleanPhone)
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedNewName]);
                })
                ->first();
        }

        if ($duplicateOrder) {
            $tglIndo = Carbon::parse($targetServiceDate)->locale('id')->translatedFormat('l, d F Y');

            return back()->withInput()->withErrors([
                'service_date' => "Masjid ini sudah memiliki pesanan servis aktif ({$duplicateOrder->order_number}) untuk tanggal {$tglIndo}. Silakan cek pada tab 'Cek Status Pesanan' atau pilih tanggal kunjungan lain.",
            ]);
        }

        // 4. Proses Simpan / Ambil Data Masjid (Lindungi data master masjid yang sudah terdaftar)
        $submitterDifferences = [];
        if ($validated['is_new_masjid'] === '1') {
            $masjid = Masjid::create([
                'name' => trim($validated['new_masjid_name']),
                'address' => trim($validated['address']),
                'pic_name' => trim($validated['pic_name']),
                'pic_phone' => $cleanPhone,
            ]);
        } else {
            /** @var Masjid $masjid */
            $masjid = Masjid::findOrFail($validated['masjid_id']);

            $submittedAddress = trim($validated['address']);
            $submittedPicName = trim($validated['pic_name']);

            if ($submittedAddress !== '' && $submittedAddress !== $masjid->address) {
                $submitterDifferences[] = "Alamat input: {$submittedAddress}";
            }
            if ($submittedPicName !== '' && $submittedPicName !== $masjid->pic_name) {
                $submitterDifferences[] = "Pengurus input: {$submittedPicName}";
            }

            $existingPhone = preg_replace('/[^0-9]/', '', (string) $masjid->pic_phone) ?? '';
            if (str_starts_with($existingPhone, '628')) {
                $existingPhone = '08'.substr($existingPhone, 3);
            }
            if ($cleanPhone !== '' && $cleanPhone !== $existingPhone) {
                $submitterDifferences[] = "WA input: {$cleanPhone}";
            }
        }

        // 5. Hitung Estimasi Biaya Awal & Rincian Multi-Item
        $rawServiceItems = $request->input('service_items');
        $serviceItems = [];
        $totalAcCount = 0;
        $baseAmount = 0.0;
        $complaintSummaries = [];

        if (is_array($rawServiceItems) && count($rawServiceItems) > 0) {
            foreach ($rawServiceItems as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $acType = ! empty($item['ac_type']) ? trim((string) $item['ac_type']) : '1 PK';
                $serviceCategory = ! empty($item['service_category']) ? trim((string) $item['service_category']) : 'Cuci Rutin';
                $roomName = ! empty($item['room_name']) ? trim((string) $item['room_name']) : null;
                $acUnitId = ! empty($item['ac_unit_id']) ? (int) $item['ac_unit_id'] : null;

                // Batasi ke inventaris terdaftar: unit AC wajib milik masjid yang dipilih.
                if ($acUnitId && $validated['is_new_masjid'] === '0'
                    && ! AcUnit::where('id', $acUnitId)->where('masjid_id', $masjid->id)->exists()) {
                    return back()->withInput()->withErrors([
                        'service_items' => 'Unit AC yang dipilih tidak terdaftar pada masjid ini.',
                    ]);
                }

                // Batasi jumlah per baris mengikuti jumlah terdaftar untuk ukuran/range PK yang sama.
                if ($validated['is_new_masjid'] === '0') {
                    if (AcPricingService::isPkRange($acType)) {
                        $targetRange = AcPricingService::pkRangeFor($acType);
                        $registeredForPk = (int) AcUnit::where('masjid_id', $masjid->id)
                            ->get(['ac_type', 'quantity'])
                            ->filter(fn (AcUnit $unit): bool => AcPricingService::pkRangeFor($unit->ac_type) === $targetRange)
                            ->sum('quantity');
                    } else {
                        $registeredForPk = (int) AcUnit::where('masjid_id', $masjid->id)
                            ->where('ac_type', $acType)
                            ->sum('quantity');
                    }

                    if ($registeredForPk > 0 && $qty > $registeredForPk) {
                        return back()->withInput()->withErrors([
                            'service_items' => "Jumlah unit {$acType} ({$qty}) melebihi jumlah terdaftar untuk ukuran ini ({$registeredForPk} unit).",
                        ]);
                    }
                }

                $ratePerUnit = AcPricingService::getRate($serviceCategory, $acType);
                $subtotal = $ratePerUnit * $qty;

                $totalAcCount += $qty;
                $baseAmount += $subtotal;

                $roomText = $roomName ? " [{$roomName}]" : '';
                $complaintSummaries[] = "{$qty}x {$acType} ({$serviceCategory}{$roomText})";

                $serviceItems[] = [
                    'ac_unit_id' => $acUnitId,
                    'room_name' => $roomName,
                    'ac_type' => $acType,
                    'service_category' => $serviceCategory,
                    'quantity' => $qty,
                    'price_per_unit' => $ratePerUnit,
                    'subtotal' => $subtotal,
                ];
            }

            $dkmComplaint = implode(', ', $complaintSummaries);
        } else {
            // Fallback backward-compatible mode untuk single complaint & ac_count
            $dkmComplaint = ! empty($validated['dkm_complaint']) ? $validated['dkm_complaint'] : 'Cuci Rutin';
            $totalAcCount = max(1, (int) ($validated['ac_count'] ?? 1));
            $ratePerUnit = match ($dkmComplaint) {
                'Tidak Dingin / Bocor Air', 'Kurang Dingin / Bocor Air' => 85000.0,
                'Mati Total / Rusak' => 100000.0,
                default => 75000.0, // Cuci Rutin
            };
            $baseAmount = $ratePerUnit * $totalAcCount;

            $serviceItems[] = [
                'ac_unit_id' => null,
                'room_name' => null,
                'ac_type' => '1 PK - 2 PK',
                'service_category' => $dkmComplaint,
                'quantity' => $totalAcCount,
                'price_per_unit' => $ratePerUnit,
                'subtotal' => $baseAmount,
            ];
        }

        // 6. Simpan Order dengan nomor unik atomik (mencegah duplikasi saat submit bersamaan)
        $order = $this->createOrderWithUniqueNumber(
            $masjid,
            $validated,
            $serviceItems,
            $dkmComplaint,
            $totalAcCount,
            $baseAmount,
        );

        // 7. Catat aktivitas audit log untuk pembuatan order baru
        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.created',
            title: 'Pesanan baru dibuat',
            description: $dkmComplaint,
            order: $order,
            meta: [
                'order_number' => $order->order_number,
                'masjid_name' => $masjid->name,
                'total_ac_count' => $totalAcCount,
                'base_amount' => $baseAmount,
                'dkm_complaint' => $dkmComplaint,
            ],
            actor: $request->user(),
        );

        // 8. Catat hit rate limiter (berlaku 1 jam = 3600 detik)
        RateLimiter::hit($rateLimitKey, 3600);
        RateLimiter::hit($ipRateLimitKey, 3600);

        return redirect()->route('order.status', ['order_number' => $order->order_number]);
    }

    /**
     * Buat Order beserta item servicenya dengan nomor pesanan unik secara atomik.
     * Menggunakan transaksi + retry singkat bila terjadi bentrok nomor (dijamin oleh
     * indeks unik kolom order_number + penanganan SQLSTATE 23000).
     * Format: SO-Ymd-XXXXXX (6 random alphanumeric chars) - M1: Randomize Order Numbers
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<string, mixed>>  $serviceItems
     */
    private function createOrderWithUniqueNumber(
        Masjid $masjid,
        array $validated,
        array $serviceItems,
        string $dkmComplaint,
        int $totalAcCount,
        float $baseAmount,
    ): Order {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use (
                    $masjid,
                    $validated,
                    $serviceItems,
                    $dkmComplaint,
                    $totalAcCount,
                    $baseAmount,
                ) {
                    $todayPrefix = 'SO-'.now()->format('Ymd').'-';
                    // Generate 6 random alphanumeric characters (uppercase + digits)
                    $randomSuffix = Str::upper(Str::random(6));
                    $orderNumber = $todayPrefix.$randomSuffix;

                    $order = Order::create([
                        'order_number' => $orderNumber,
                        'masjid_id' => $masjid->id,
                        'technician_id' => null,
                        'status' => Order::STATUS_PESANAN_BARU,
                        'service_date' => $validated['service_date'] ?? now()->addDay()->toDateString(),
                        'service_time' => $validated['service_time'] ?? 'Pagi (09:00 WIB)',
                        'ac_count' => $totalAcCount,
                        'base_amount' => $baseAmount,
                        'additional_amount' => 0,
                        'additional_notes' => $validated['notes'] ?? null,
                        'dkm_complaint' => $dkmComplaint,
                        'contact_role' => $validated['contact_role'] ?? null,
                    ]);

                    foreach ($serviceItems as $sItem) {
                        $order->serviceItems()->create($sItem);
                    }

                    return $order;
                });
            } catch (QueryException $e) {
                // Ulangi hanya bila pelanggaran keunikan nomor pesanan (SQLSTATE 23000).
                if ($attempt >= $maxAttempts || ($e->getCode() !== '23000')) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor pesanan unik setelah beberapa percobaan.');
    }

    /**
     * Tampilkan halaman sukses & tombol konfirmasi WhatsApp ke Admin (Menggunakan tampilan terpadu status pesanan).
     */
    public function success(string $order_number): View
    {
        return $this->status($order_number);
    }

    /**
     * Pencarian / Lacak Status Pesanan berdasarkan Nomor Registrasi (contoh: SO-20261121-A1B2C3).
     * Diperkuat: honeypot anti-bot + verifikasi nomor WhatsApp pemesan untuk mencegah
     * enumerasi & akses data pesanan orang lain hanya dengan menebak nomor registrasi.
     */
    public function track(Request $request): RedirectResponse
    {
        // Honeypot: kolom jebakan terisi -> bot spam, tolak tanpa memproses.
        if (! empty($request->input('website'))) {
            return redirect()->route('home');
        }

        $orderNumber = strtoupper(trim((string) $request->input('order_number', $request->query('order_number', ''))));

        if (empty($orderNumber)) {
            return redirect()->route('order.create')
                ->withErrors(['track_order_number' => 'Silakan masukkan nomor registrasi pesanan Anda.']);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return redirect()->route('order.create')
                ->withInput(['track_order_number' => $orderNumber])
                ->withErrors([
                    'track_order_number' => "Pesanan dengan nomor '{$orderNumber}' tidak ditemukan. Mohon pastikan format nomor benar (contoh: SO-".now()->format('Ymd').'-A1B2C3).',
                ]);
        }

        // Verifikasi kepemilikan: nomor WhatsApp harus cocok dengan data PIC masjid pemesan.
        if (! $this->contactMatchesOrder($request, $order)) {
            return redirect()->route('order.create')
                ->withInput(['track_order_number' => $orderNumber])
                ->withErrors([
                    'contact' => 'Nomor WhatsApp tidak cocok dengan data pemesanan. Masukkan nomor WhatsApp yang digunakan saat memesan.',
                ]);
        }

        return redirect()->route('order.status', ['order_number' => $order->order_number]);
    }

    /**
     * Halaman Rincian & Status Pesanan Lengkap Publik (dengan Status Pembayaran: Belum / Sudah Dibayar).
     */
    public function status(string $order_number): View
    {
        $order = Order::with(['masjid', 'technician', 'photos', 'spareparts', 'serviceItems'])
            ->where('order_number', $order_number)
            ->firstOrFail();

        return view('order.status', compact('order'));
    }

    /**
     * H4: WhatsApp Deep Link Protection - Server-side redirect endpoint.
     * Removes phone numbers from client-side URLs by generating WhatsApp URL server-side.
     * Only accessible for valid orders with verified contact.
     */
    public function whatsappRedirect(string $order_number, Request $request): RedirectResponse
    {
        $order = Order::with('masjid')
            ->where('order_number', $order_number)
            ->firstOrFail();

        // Verify contact ownership (same as track method)
        if (! $this->contactMatchesOrder($request, $order)) {
            abort(403, 'Nomor WhatsApp tidak cocok dengan data pemesanan.');
        }

        return redirect()->away($this->buildAdminWhatsappUrl($order));
    }

    /**
     * Verifikasi apakah nomor WhatsApp pada request cocok dengan PIC masjid pemesan.
     */
    private function contactMatchesOrder(Request $request, Order $order): bool
    {
        $cleanContact = preg_replace('/[^0-9]/', '', trim((string) $request->input('contact', '')));
        if (str_starts_with($cleanContact, '628')) {
            $cleanContact = '08'.substr($cleanContact, 3);
        } elseif (str_starts_with($cleanContact, '8')) {
            $cleanContact = '0'.$cleanContact;
        }

        $cleanOrderPhone = preg_replace('/[^0-9]/', '', (string) $order->masjid->pic_phone);
        if (str_starts_with($cleanOrderPhone, '628')) {
            $cleanOrderPhone = '08'.substr($cleanOrderPhone, 3);
        }

        return $cleanContact !== '' && $cleanContact === $cleanOrderPhone;
    }

    /**
     * Susun URL WhatsApp konfirmasi pesanan ke Admin pengelola (server-side).
     */
    private function buildAdminWhatsappUrl(Order $order): string
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $cleanAdminPhone = preg_replace('/[^0-9]/', '', (string) $admin?->phone);

        if ($cleanAdminPhone === '') {
            return route('order.status', ['order_number' => $order->order_number]);
        }

        if (str_starts_with($cleanAdminPhone, '08')) {
            $cleanAdminPhone = '628'.substr($cleanAdminPhone, 2);
        }

        $orderUrl = route('order.status', ['order_number' => $order->order_number]);

        $waMessage = 'Assalamualaikum Admin Servis AC Masjid,%0A%0A'.
            'Saya telah memesan servis AC melalui website (Pesanan Berhasil Dikirim):%0A'.
            "📌 *No. Pesanan*: {$order->order_number}%0A".
            "🕌 *Masjid*: {$order->masjid->name}%0A".
            "📍 *Alamat*: {$order->masjid->address}%0A".
            "👤 *Pengurus/PIC*: {$order->masjid->pic_name} ({$order->masjid->pic_phone})%0A".
            "❄️ *Jumlah AC*: {$order->ac_count} Unit%0A".
            "🔧 *Keluhan*: {$order->dkm_complaint}%0A".
            '💰 *Biaya Awal*: Rp '.number_format($order->base_amount, 0, ',', '.').'%0A'.
            '💳 *Status Pembayaran*: '.($order->isPaid() ? 'SUDAH DIBAYAR' : 'BELUM DIBAYAR').'%0A%0A'.
            '🔗 *Lihat Data Pesanan Anda Berhasil Dikirim*:%0A'.
            "{$orderUrl}%0A%0A".
            'Mohon info jadwal kedatangan teknisinya ya. Terima kasih!';

        return "https://wa.me/{$cleanAdminPhone}?text={$waMessage}";
    }

    /**
     * Kuitansi Resmi Terbuka untuk DKM (setelah status diverifikasi Lunas / Sudah Dibayar).
     * Hanya bisa diakses jika:
     * - Status order adalah 'selesai' (LUNAS)
     * - DAN (user adalah admin/teknisi yang login ATAU memiliki signed URL yang valid)
     */
    public function publicReceipt(string $order_number, Request $request): View
    {
        $order = $this->findReceiptOrder($order_number);
        $this->assertReceiptAccessible($order, $request);

        $metodeText = match ($order->payment_method) {
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cash' => 'Tunai (Dititipkan via Teknisi)',
            default => 'Lunas',
        };

        $orderUrl = route('order.status', ['order_number' => $order->order_number]);

        // Cari nomor WhatsApp DKM
        $cleanPhone = preg_replace('/[^0-9]/', '', $order->masjid->pic_phone);
        if (str_starts_with($cleanPhone, '08')) {
            $cleanPhone = '628'.substr($cleanPhone, 2);
        }

        $tglBayar = $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i').' WIB' : now()->translatedFormat('d F Y');

        $salutation = $order->masjid?->picSalutation() ?? 'Pengurus';
        $waText = "Assalamualaikum Wr. Wb. {$salutation},\n\n".
            "Bukti pelunasan resmi servis AC di *{$order->masjid->name}*:\n".
            "- *No. Kuitansi*: {$order->order_number}\n".
            '- *TOTAL DIBAYAR*: Rp '.number_format($order->grandTotal(), 0, ',', '.')."\n".
            "- *Metode*: {$metodeText}\n".
            "- *Waktu*: {$tglBayar}\n".
            "- *Status*: SUDAH DIBAYAR\n\n".
            "*Lihat Data Pesanan Anda*:\n".
            "{$orderUrl}";

        $whatsappUrl = "https://wa.me/{$cleanPhone}?text=".rawurlencode($waText);
        $signatureData = $this->receiptService->getSignatureData();
        $pdfDownloadUrl = URL::temporarySignedRoute(
            'order.public_receipt.pdf',
            now()->addDays(30),
            ['order_number' => $order->order_number],
        );

        return view('admin.receipt', compact('order', 'whatsappUrl', 'metodeText', 'orderUrl', 'signatureData', 'pdfDownloadUrl'));
    }

    /**
     * Unduh langsung berkas PDF Kuitansi Resmi untuk DKM/Pemesan.
     */
    public function publicReceiptPdf(string $order_number, Request $request): Response
    {
        $order = $this->findReceiptOrder($order_number);
        $this->assertReceiptAccessible($order, $request);

        return $this->receiptService->buildPdfResponse($order);
    }

    /**
     * Ambil order kuitansi beserta relasi yang dibutuhkan render kuitansi/PDF.
     */
    private function findReceiptOrder(string $order_number): Order
    {
        return Order::with(['masjid', 'technician', 'photos', 'spareparts', 'serviceItems'])
            ->where('order_number', $order_number)
            ->firstOrFail();
    }

    /**
     * Kuitansi (HTML & PDF) hanya untuk order LUNAS dan admin/teknisi login atau signed URL valid.
     */
    private function assertReceiptAccessible(Order $order, Request $request): void
    {
        if ($order->status !== Order::STATUS_SELESAI) {
            abort(403, 'Kuitansi hanya dapat diakses untuk pesanan yang sudah LUNAS (status: Selesai).');
        }

        $isAuthorizedUser = auth()->check() && in_array(auth()->user()->role, [User::ROLE_ADMIN, User::ROLE_TECHNICIAN], true);

        if (! $isAuthorizedUser && ! $request->hasValidSignature()) {
            abort(403, 'Akses ditolak. Kuitansi hanya dapat diakses oleh admin/teknisi atau melalui tautan resmi yang dikirim ke DKM.');
        }
    }

    /**
     * Ambil Site Key Cloudflare Turnstile jika Site Key dan Secret Key sama-sama terisi di konfigurasi.
     */
    private function turnstileSiteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');

        if (filled($siteKey) && filled($secretKey)) {
            return (string) $siteKey;
        }

        return null;
    }

    /**
     * Deteksi pola nomor WhatsApp asal-asalan/fiktif (berulang terus atau berurutan panjang).
     */
    private function isSuspiciousFakePhone(string $cleanPhone): bool
    {
        if (str_starts_with($cleanPhone, '080')) {
            return true;
        }

        $subscriber = substr($cleanPhone, 2);
        if ($subscriber === '' || strlen($subscriber) < 8) {
            return true;
        }

        if (preg_match('/^(\d)\1+$/', $subscriber) === 1) {
            return true;
        }

        if (preg_match('/(\d)\1{6,}/', $subscriber) === 1) {
            return true;
        }

        if (preg_match('/^(\d{2})\1{3,}\d?$/', $subscriber) === 1) {
            return true;
        }

        $ascending = '01234567890123456789';
        $descending = '98765432109876543210';
        $limit = strlen($subscriber) - 7;

        for ($i = 0; $i <= $limit; $i++) {
            $window = substr($subscriber, $i, 7);
            if (str_contains($ascending, $window) || str_contains($descending, $window)) {
                return true;
            }
        }

        return false;
    }
}
