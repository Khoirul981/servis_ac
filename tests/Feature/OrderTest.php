<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test formulir pemesanan dapat dibuka publik tanpa login.
     */
    public function test_public_user_can_view_order_form(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Pemesanan Servis AC Masjid');
        $response->assertSee('Cuci Rutin');
        $response->assertSee('id="order-confirm-dialog"', false);
        $response->assertSee('Kirim Pesanan Servis Sekarang?');
        $response->assertSee('Ya, Kirim Pesanan');
        $response->assertDontSee('Kapan Saja / Fleksibel');
    }

    /**
     * Test pemesanan servis untuk masjid yang sudah terdaftar.
     */
    public function test_public_user_can_submit_order_for_existing_masjid(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Al-Barokah',
            'address' => 'Jl. Mawar No. 10',
            'pic_name' => 'Pak Haji Agus',
            'pic_phone' => '081284561920',
        ]);

        $response = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Mawar No. 10 (Samping Kantor Pos)',
            'pic_name' => 'Pak Haji Agus',
            'pic_phone' => '081284561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 2,
            'service_date' => now()->addDay()->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
            'notes' => 'Tolong bawa tangga lipat',
        ]);

        $this->assertDatabaseHas('orders', [
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 2,
            'base_amount' => 150000, // 75.000 x 2
        ]);

        $order = Order::latest()->first();
        $response->assertRedirect('/pesan/status/' . $order->order_number);
    }

    /**
     * Test pemesanan servis dengan mendaftarkan masjid baru.
     */
    public function test_public_user_can_submit_order_with_new_masjid(): void
    {
        $response = $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Musholla At-Taqwa Baru',
            'address' => 'Jl. Dahlia Indah No. 45',
            'pic_name' => 'Ust. Fauzi',
            'pic_phone' => '085711223344',
            'dkm_complaint' => 'Tidak Dingin / Bocor Air',
            'ac_count' => 1,
        ]);

        $this->assertDatabaseHas('masjids', [
            'name' => 'Musholla At-Taqwa Baru',
            'address' => 'Jl. Dahlia Indah No. 45',
        ]);

        $this->assertDatabaseHas('orders', [
            'dkm_complaint' => 'Tidak Dingin / Bocor Air',
            'base_amount' => 85000,
        ]);

        $order = Order::latest()->first();
        $response->assertRedirect('/pesan/status/' . $order->order_number);
    }

    /**
     * Test honeypot menolak bot spam secara senyap.
     */
    public function test_honeypot_silently_rejects_spam_bots(): void
    {
        $response = $this->post('/pesan', [
            'website' => 'https://spam-bot.site', // Jebakan terisi
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Spam Masjid',
            'address' => 'Spam Address',
            'pic_name' => 'Bot',
            'pic_phone' => '081234567890',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseMissing('orders', [
            'dkm_complaint' => 'Cuci Rutin',
        ]);
    }

    /**
     * Test rate limiter membatasi pengiriman berlebihan (maksimal 3 order per nomor per jam).
     */
    public function test_order_rate_limiter_blocks_excessive_submissions(): void
    {
        RateLimiter::clear('order-submission:085784561920');
        RateLimiter::clear('order-submission-ip:127.0.0.1');

        $payload = [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Musholla Rate Limit',
            'address' => 'Jl. Melati',
            'pic_name' => 'Pak Test',
            'pic_phone' => '085784561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ];

        // 3 submit pertama berhasil (tanggal berbeda agar tidak tertahan filter duplikat)
        $this->post('/pesan', array_merge($payload, ['service_date' => now()->addDay()->toDateString()]))->assertRedirect();
        $this->post('/pesan', array_merge($payload, ['service_date' => now()->addDays(2)->toDateString()]))->assertRedirect();
        $this->post('/pesan', array_merge($payload, ['service_date' => now()->addDays(3)->toDateString()]))->assertRedirect();

        // Submit ke-4 diblokir oleh rate limiter
        $response = $this->post('/pesan', array_merge($payload, ['service_date' => now()->addDays(4)->toDateString()]));
        $response->assertSessionHasErrors('pic_phone');
    }

    /**
     * Test halaman sukses menampilkan rincian dan link WhatsApp.
     */
    public function test_order_success_page_displays_order_details_and_whatsapp_button(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'phone' => '081234567890',
        ]);

        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Raya Darussalam',
        ]);

        $order = Order::create([
            'order_number' => 'SO-20261121-777',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 3,
            'base_amount' => 225000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        $response = $this->get('/pesan/sukses/' . $order->order_number);

        $response->assertStatus(200);
        $response->assertSee('SO-20261121-777');
        $response->assertSee('Masjid Raya Darussalam');
        $response->assertSee('https://wa.me/6281234567890', false);
        $response->assertSee(rawurlencode('- *No. Pesanan*: SO-20261121-777'), false);
        $response->assertDontSee('📌', false);
        $response->assertSee('BELUM DIBAYAR');
    }

    /**
     * Test pengguna dapat melacak pesanan dengan memasukkan nomor registrasi.
     */
    public function test_user_can_track_order_by_registration_number(): void
    {
        $masjid = Masjid::factory()->create(['name' => 'Masjid Jamie Al-Kautsar']);
        $order = Order::create([
            'order_number' => 'SO-20261121-003',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 2,
            'base_amount' => 150000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // 1. Submit pencarian nomor registrasi
        $response = $this->get('/pesan/lacak?order_number=SO-20261121-003');
        $response->assertRedirect('/pesan/status/SO-20261121-003');

        // 2. Akses halaman status pesanan (sebelum dibayar)
        $statusResponse = $this->get('/pesan/status/SO-20261121-003');
        $statusResponse->assertStatus(200);
        $statusResponse->assertSee('SO-20261121-003');
        $statusResponse->assertSee('Masjid Jamie Al-Kautsar');
        $statusResponse->assertSee('BELUM DIBAYAR');
        $statusResponse->assertSee('Menunggu Verifikasi Admin');
    }

    /**
     * Test status pesanan berubah menjadi SUDAH DIBAYAR ketika diverifikasi oleh admin.
     */
    public function test_order_status_displays_sudah_dibayar_when_verified_by_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Agung Al-Ikhlas']);
        $order = Order::create([
            'order_number' => 'SO-20261121-005',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_MENUNGGU_BAYAR,
            'ac_count' => 2,
            'base_amount' => 150000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // Admin verifikasi pembayaran
        $responsePay = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/pay', [
            'payment_method' => 'transfer',
        ]);
        $responsePay->assertRedirect('/admin/order/' . $order->id . '/receipt');

        // Refresh model dan cek status
        $order->refresh();
        $this->assertEquals(Order::STATUS_SELESAI, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertTrue($order->isPaid());

        // Buka halaman status pesanan publik
        $statusResponse = $this->get('/pesan/status/SO-20261121-005');
        $statusResponse->assertStatus(200);
        $statusResponse->assertSee('SUDAH DIBAYAR');
        $statusResponse->assertSee('Terverifikasi Admin');
        $statusResponse->assertSee('Lihat Kuitansi Resmi');
    }

    /**
     * Test kuitansi memiliki link menuju halaman status pesanan dan pesan WA memuat link pesanan.
     */
    public function test_receipt_and_whatsapp_contain_order_status_link(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create([
            'name' => 'Musholla An-Nur',
            'pic_name' => 'Pak Ahmad',
            'pic_phone' => '081233445566',
        ]);
        $order = Order::create([
            'order_number' => 'SO-20261121-009',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'qris',
            'paid_at' => now(),
            'ac_count' => 1,
            'base_amount' => 75000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // Cek halaman kuitansi admin (ada tombol Kembali ke Meja Admin, Unduh PDF, Kirim ke WhatsApp DKM, dan tidak ada tautan halaman pesanan di UI kuitansi)
        $receiptResponse = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt');
        $receiptResponse->assertStatus(200);
        $receiptResponse->assertSee('Kembali ke Meja Admin');
        $receiptResponse->assertSee('Unduh PDF');
        $receiptResponse->assertSee('/admin/order/' . $order->id . '/receipt/pdf', false);
        $receiptResponse->assertDontSee('Cetak Kuitansi');
        $receiptResponse->assertSee('Kirim ke WhatsApp DKM');
        $receiptResponse->assertDontSee('Halaman Pesanan (Status: Sudah Dibayar)');
        $receiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Cek halaman kuitansi publik pemesan (hanya ada tombol Unduh PDF, TIDAK ada tombol WA/Admin maupun link pesanan di kuitansi)
        auth()->logout();
        $publicReceiptResponse = $this->get('/pesan/kuitansi/SO-20261121-009');
        $publicReceiptResponse->assertStatus(200);
        $publicReceiptResponse->assertSee('Unduh PDF');
        $publicReceiptResponse->assertSee('/pesan/kuitansi/SO-20261121-009/pdf', false);
        $publicReceiptResponse->assertDontSee('Cetak Kuitansi');
        $publicReceiptResponse->assertDontSee('Kirim ke WhatsApp DKM');
        $publicReceiptResponse->assertDontSee('Kembali ke Meja Admin');
        $publicReceiptResponse->assertDontSee('/pesan/status/SO-20261121-009');
        $publicReceiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Cek link pesanan tetap dipertahankan di pesan WhatsApp kuitansi admin (ter-encode rapi tanpa emoji mentah)
        $receiptResponse->assertSee(rawurlencode(route('order.status', ['order_number' => 'SO-20261121-009'])), false);
        $receiptResponse->assertDontSee('📌', false);
        $receiptResponse->assertDontSee('🕌', false);
    }

    /**
     * Test pelacakan nomor registrasi yang salah atau tidak ada mengembalikan pesan error validasi.
     */
    public function test_tracking_invalid_order_number_returns_validation_error(): void
    {
        $response = $this->get('/pesan/lacak?order_number=SO-99999999-999');
        $response->assertRedirect('/pesan');
        $response->assertSessionHasErrors('track_order_number');
    }

    /**
     * Test form pemesanan dan API autocomplete memuat data unit AC terdaftar.
     */
    public function test_order_form_displays_ac_units_for_registered_masjid(): void
    {
        $masjid = Masjid::factory()->create(['name' => 'Masjid Raya Bintaro']);

        \App\Models\AcUnit::create([
            'masjid_id' => $masjid->id,
            'room_name' => 'Ruang Sholat Utama',
            'ac_type' => '2 PK',
            'brand' => 'Daikin',
            'quantity' => 4,
        ]);

        // 1. Cek di halaman form pemesanan
        $response = $this->get('/pesan');
        $response->assertStatus(200);
        $response->assertSee('Masjid Raya Bintaro');
        $response->assertSee('Ruang Sholat Utama');
        $response->assertSee('2 PK');

        // 2. Cek endpoint autocomplete
        $apiResponse = $this->getJson('/api/masjid-autocomplete?q=Bintaro');
        $apiResponse->assertStatus(200);
        $apiResponse->assertJsonFragment([
            'name' => 'Masjid Raya Bintaro',
        ]);
        $data = $apiResponse->json();
        $this->assertNotEmpty($data[0]['ac_units']);
        $this->assertEquals('Ruang Sholat Utama', $data[0]['ac_units'][0]['room_name']);
        $this->assertEquals(4, $data[0]['ac_units'][0]['quantity']);
    }

    /**
     * Test pemesanan multi-AC dan multi-kategori layanan (contoh: 9 unit AC berbagai PK dan keluhan).
     */
    public function test_user_can_submit_order_with_multiple_ac_service_items(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Al-Ittihad',
            'address' => 'Jl. Tebet Barat Dalam',
            'pic_name' => 'Pak Bambang',
            'pic_phone' => '081287451299',
        ]);

        $payload = [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Tebet Barat Dalam',
            'pic_name' => 'Pak Bambang',
            'pic_phone' => '081287451299',
            'service_items' => [
                [
                    'ac_type' => '2 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Utama',
                    'quantity' => 4,
                ],
                [
                    'ac_type' => '1 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Imam',
                    'quantity' => 1,
                ],
                [
                    'ac_type' => '2 PK',
                    'service_category' => 'Kurang Dingin / Bocor Air',
                    'room_name' => 'Ruang Wanita',
                    'quantity' => 2,
                ],
                [
                    'ac_type' => '5 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Serbaguna',
                    'quantity' => 1,
                ],
                [
                    'ac_type' => '5 PK',
                    'service_category' => 'Mati Total / Rusak',
                    'room_name' => 'Lantai 2',
                    'quantity' => 1,
                ],
            ],
            'service_date' => now()->addDay()->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ];

        $response = $this->post('/pesan', $payload);

        // Perhitungan:
        // 4 x 75.000 = 300.000
        // 1 x 65.000 = 65.000
        // 2 x 90.000 = 180.000
        // 1 x 130.000 = 130.000
        // 1 x 200.000 = 200.000
        // Total = 875.000, Total AC = 9
        $this->assertDatabaseHas('orders', [
            'masjid_id' => $masjid->id,
            'ac_count' => 9,
            'base_amount' => 875000,
        ]);

        $order = Order::with('serviceItems')->latest()->first();
        $this->assertNotNull($order);
        $this->assertCount(5, $order->serviceItems);

        $response->assertRedirect('/pesan/status/' . $order->order_number);

        // Verifikasi halaman status menampilkan rincian tiap item
        $statusResponse = $this->get('/pesan/status/' . $order->order_number);
        $statusResponse->assertStatus(200);
        $statusResponse->assertSee('Cuci Rutin (2 PK)');
        $statusResponse->assertSee('Ruang Utama');
        $statusResponse->assertSee('Cuci Rutin (1 PK)');
        $statusResponse->assertSee('Kurang Dingin / Bocor Air (2 PK)');
        $statusResponse->assertSee('Cuci Rutin (5 PK)');
        $statusResponse->assertSee('Mati Total / Rusak (5 PK)');
        $statusResponse->assertSee('875.000');
    }

    /**
     * Test halaman status pesanan pelanggan memiliki tombol salin kode dan pengingat simpan kode pesanan.
     */
    public function test_customer_order_status_page_has_copy_code_button_and_save_reminder(): void
    {
        $order = Order::factory()->create([
            'order_number' => 'SO-20261128-001',
        ]);

        $response = $this->get('/pesan/status/' . $order->order_number);
        $response->assertStatus(200);
        $response->assertSee('SO-20261128-001');
        $response->assertSee('Salin Kode');
        $response->assertSee('Simpan atau Salin Kode Pesanan Anda');
    }

    /**
     * Test pemesanan menolak format nomor WhatsApp yang bukan angka, terlalu pendek, atau terlalu panjang.
     */
    public function test_order_rejects_invalid_whatsapp_number_formats(): void
    {
        $invalidPhones = [
            '0812abcd5678',      // mengandung huruf
            '0812345',           // terlalu pendek (< 10 digit)
            '0812345678901234',  // terlalu panjang (> 14 digit awalan 08)
        ];

        foreach ($invalidPhones as $phone) {
            $response = $this->post('/pesan', [
                'is_new_masjid' => '1',
                'new_masjid_name' => 'Masjid Uji Format WA',
                'address' => 'Jl. Merdeka No. 10',
                'pic_name' => 'Pak Uji',
                'pic_phone' => $phone,
                'dkm_complaint' => 'Cuci Rutin',
                'ac_count' => 1,
            ]);

            $response->assertSessionHasErrors('pic_phone');
        }
    }

    /**
     * Test label total biaya dan catatan kaki pada halaman status konsisten mengikuti tahap pesanan.
     */
    public function test_order_status_cost_label_and_disclaimer_match_order_stage(): void
    {
        $orderBaru = Order::factory()->create([
            'order_number' => 'SO-20261129-101',
            'status' => Order::STATUS_PESANAN_BARU,
            'base_amount' => 330000,
            'additional_amount' => 0,
        ]);

        $resBaru = $this->get('/pesan/status/' . $orderBaru->order_number);
        $resBaru->assertStatus(200);
        $resBaru->assertSee('BIAYA AWAL (BELUM PASTI):');
        $resBaru->assertSee('merupakan biaya awal dan belum pasti');
        $resBaru->assertDontSee('TOTAL AKHIR PEMBAYARAN:');

        $orderDikerjakan = Order::factory()->create([
            'order_number' => 'SO-20261129-102',
            'status' => Order::STATUS_DIKERJAKAN,
            'base_amount' => 330000,
            'additional_amount' => 300000,
        ]);

        $resDikerjakan = $this->get('/pesan/status/' . $orderDikerjakan->order_number);
        $resDikerjakan->assertStatus(200);
        $resDikerjakan->assertSee('TOTAL SEMENTARA:');
        $resDikerjakan->assertSee('masih bersifat sementara');
        $resDikerjakan->assertDontSee('TOTAL AKHIR PEMBAYARAN:');
        $resDikerjakan->assertDontSee('merupakan biaya awal dan belum pasti');

        $orderSelesaiKerja = Order::factory()->create([
            'order_number' => 'SO-20261129-103',
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
            'base_amount' => 330000,
            'additional_amount' => 300000,
        ]);

        $resSelesaiKerja = $this->get('/pesan/status/' . $orderSelesaiKerja->order_number);
        $resSelesaiKerja->assertStatus(200);
        $resSelesaiKerja->assertSee('Biaya Jasa Servis:');
        $resSelesaiKerja->assertSee('TOTAL AKHIR PEMBAYARAN:');
        $resSelesaiKerja->assertSee('sudah final sesuai hasil pengerjaan teknisi');
        $resSelesaiKerja->assertDontSee('merupakan biaya awal dan belum pasti');

        $orderLunas = Order::factory()->create([
            'order_number' => 'SO-20261129-104',
            'status' => Order::STATUS_SELESAI,
            'base_amount' => 330000,
            'additional_amount' => 0,
            'paid_at' => now(),
        ]);

        $resLunas = $this->get('/pesan/status/' . $orderLunas->order_number);
        $resLunas->assertStatus(200);
        $resLunas->assertSee('TOTAL AKHIR PEMBAYARAN:');
        $resLunas->assertSee('telah diverifikasi lunas');
        $resLunas->assertDontSee('BIAYA AWAL (BELUM PASTI):');
        $resLunas->assertDontSee('merupakan biaya awal dan belum pasti');
    }

    /**
     * Test data master masjid terdaftar tidak tertimpa jika pemesan publik mengisi data berbeda.
     */
    public function test_existing_masjid_master_data_is_not_overwritten_by_public_order(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Jami Al-Falah Asli',
            'address' => 'Jl. Raya Bekasi Timur No. 1',
            'pic_name' => 'Pak H. Mansur',
            'pic_phone' => '081211112222',
        ]);

        $response = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Alamat Palsu Iseng',
            'pic_name' => 'Oknum Fiktif',
            'pic_phone' => '089988776655',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 2,
        ]);

        $response->assertRedirect();

        // Data master masjid asli tetap aman dan tidak tertimpa
        $this->assertDatabaseHas('masjids', [
            'id' => $masjid->id,
            'address' => 'Jl. Raya Bekasi Timur No. 1',
            'pic_name' => 'Pak H. Mansur',
            'pic_phone' => '081211112222',
        ]);

        // Perbedaan input disimpan di catatan order agar admin tetap bisa memeriksa
        $order = Order::latest()->first();
        $this->assertNotNull($order);
        $this->assertStringContainsString('Catatan pemesan:', (string) $order->additional_notes);
        $this->assertStringContainsString('Oknum Fiktif', (string) $order->additional_notes);
    }

    /**
     * Test rate limiter per IP memblokir spam meski pelaku mengganti nomor WhatsApp.
     */
    public function test_order_ip_rate_limiter_blocks_spam_with_different_phone_numbers(): void
    {
        RateLimiter::clear('order-submission-ip:127.0.0.1');

        for ($i = 1; $i <= 5; $i++) {
            $phone = '08123456000' . $i;
            RateLimiter::clear('order-submission:' . $phone);

            $this->post('/pesan', [
                'is_new_masjid' => '1',
                'new_masjid_name' => 'Masjid Test IP ' . $i,
                'address' => 'Jl. Test IP No. ' . $i,
                'pic_name' => 'Pemesan ' . $i,
                'pic_phone' => $phone,
                'dkm_complaint' => 'Cuci Rutin',
                'ac_count' => 1,
            ])->assertRedirect();
        }

        // Pengiriman ke-6 dari IP yang sama dengan nomor baru harus ditolak
        $blockedResponse = $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Test IP 6',
            'address' => 'Jl. Test IP No. 6',
            'pic_name' => 'Pemesan 6',
            'pic_phone' => '081234560006',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $blockedResponse->assertSessionHasErrors('pic_phone');
    }

    /**
     * Test pemesanan menolak pola nomor WhatsApp asal-asalan/fiktif dan menerima nomor realistis.
     */
    public function test_order_rejects_suspicious_fake_whatsapp_number_patterns(): void
    {
        RateLimiter::clear('order-submission-ip:127.0.0.1');

        $fakePhones = [
            '081111111111',
            '089999999999',
            '081234567890',
            '089876543210',
            '081212121212',
            '080123456789',
            '081200000000',
        ];

        foreach ($fakePhones as $phone) {
            RateLimiter::clear('order-submission:' . $phone);

            $response = $this->post('/pesan', [
                'is_new_masjid' => '1',
                'new_masjid_name' => 'Masjid Uji Nomor Palsu',
                'address' => 'Jl. Raya Bekasi No. 12',
                'pic_name' => 'Pak Uji',
                'pic_phone' => $phone,
                'dkm_complaint' => 'Cuci Rutin',
                'ac_count' => 1,
            ]);

            $response->assertSessionHasErrors('pic_phone');
        }

        // Nomor realistis tetap diterima
        RateLimiter::clear('order-submission:081284561920');
        $validResponse = $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Al-Hidayah Asli',
            'address' => 'Jl. Kemakmuran No. 15',
            'pic_name' => 'Pak Hendra',
            'pic_phone' => '081284561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $validResponse->assertRedirect();
        $this->assertDatabaseHas('masjids', [
            'name' => 'Masjid Al-Hidayah Asli',
            'pic_phone' => '081284561920',
        ]);
    }

    /**
     * Test pencegahan pesanan aktif ganda untuk masjid dan tanggal yang sama.
     */
    public function test_order_prevents_duplicate_active_order_for_same_masjid_and_date(): void
    {
        RateLimiter::clear('order-submission-ip:127.0.0.1');
        RateLimiter::clear('order-submission:081374829105');

        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Al-Amanah Duplikat',
            'pic_phone' => '081374829105',
        ]);

        $dateX = now()->addDays(2)->toDateString();
        $dateY = now()->addDays(4)->toDateString();

        $existingOrder = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'order_number' => 'SO-20261202-010',
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => $dateX,
        ]);

        // 1. Pesanan ganda pada masjid & tanggal yang sama ditolak
        $duplicateResponse = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => $masjid->address,
            'pic_name' => $masjid->pic_name,
            'pic_phone' => '081374829105',
            'service_date' => $dateX,
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $duplicateResponse->assertSessionHasErrors('service_date');
        $this->assertStringContainsString($existingOrder->order_number, session('errors')->first('service_date'));

        // 2. Masjid yang sama pada tanggal berbeda tetap berhasil
        $differentDateResponse = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => $masjid->address,
            'pic_name' => $masjid->pic_name,
            'pic_phone' => '081374829105',
            'service_date' => $dateY,
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);
        $differentDateResponse->assertRedirect();

        // 3. Jika order sebelumnya sudah batal atau selesai, masjid dapat memesan lagi di tanggal yang sama
        $existingOrder->update(['status' => Order::STATUS_BATAL]);
        $afterCancelResponse = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => $masjid->address,
            'pic_name' => $masjid->pic_name,
            'pic_phone' => '081374829105',
            'service_date' => $dateX,
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);
        $afterCancelResponse->assertRedirect();

        // 4. Pendaftaran masjid baru dengan nama + nomor WA sama di tanggal yang sama juga ditolak tanpa membuat baris masjid duplikat
        RateLimiter::clear('order-submission-ip:127.0.0.1');
        RateLimiter::clear('order-submission:085291847362');

        $newMasjidPayload = [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Musholla Ar-Rahman Baru',
            'address' => 'Jl. Kemuning No. 7',
            'pic_name' => 'Pak Slamet',
            'pic_phone' => '085291847362',
            'service_date' => $dateX,
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ];

        $this->post('/pesan', $newMasjidPayload)->assertRedirect();
        $masjidCountBefore = Masjid::where('name', 'Musholla Ar-Rahman Baru')->count();

        $duplicateNewResponse = $this->post('/pesan', $newMasjidPayload);
        $duplicateNewResponse->assertSessionHasErrors('service_date');
        $this->assertEquals($masjidCountBefore, Masjid::where('name', 'Musholla Ar-Rahman Baru')->count());
    }

    /**
     * Test Cloudflare Turnstile otomatis nonaktif saat key kosong dan wajib terverifikasi saat key dikonfigurasi.
     */
    public function test_cloudflare_turnstile_is_skipped_when_unconfigured_and_enforced_when_configured(): void
    {
        RateLimiter::clear('order-submission-ip:127.0.0.1');
        RateLimiter::clear('order-submission:081948275163');

        // 1. Saat key belum dikonfigurasi: widget tidak dirender dan submit tetap berhasil
        config()->set('services.turnstile.site_key', null);
        config()->set('services.turnstile.secret_key', null);

        $pageWithoutKey = $this->get('/');
        $pageWithoutKey->assertStatus(200);
        $pageWithoutKey->assertDontSee('class="cf-turnstile"', false);
        $pageWithoutKey->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);

        $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Tanpa Turnstile',
            'address' => 'Jl. Cempaka No. 1',
            'pic_name' => 'Pak Ridwan',
            'pic_phone' => '081948275163',
            'service_date' => now()->addDays(2)->toDateString(),
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ])->assertRedirect();

        // 2. Saat key dikonfigurasi: widget tampil & token wajib valid
        config()->set('services.turnstile.site_key', 'test-site-key-123');
        config()->set('services.turnstile.secret_key', 'test-secret-key-456');

        $pageWithKey = $this->get('/');
        $pageWithKey->assertStatus(200);
        $pageWithKey->assertSee('class="cf-turnstile"', false);
        $pageWithKey->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
        $pageWithKey->assertSee('test-site-key-123');

        $basePayload = [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Dengan Turnstile',
            'address' => 'Jl. Cempaka No. 2',
            'pic_name' => 'Pak Ridwan',
            'pic_phone' => '081948275163',
            'service_date' => now()->addDays(3)->toDateString(),
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ];

        // 2a. Token kosong -> gagal
        $missingTokenRes = $this->post('/pesan', $basePayload);
        $missingTokenRes->assertSessionHasErrors('cf-turnstile-response');

        // 2b & 2c. Token ditolak Cloudflare -> gagal, lalu token valid -> berhasil membuat order
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => false], 200)
                ->push(['success' => true], 200),
        ]);

        $failedTokenRes = $this->post('/pesan', array_merge($basePayload, [
            'cf-turnstile-response' => 'invalid-token',
        ]));
        $failedTokenRes->assertSessionHasErrors('cf-turnstile-response');

        $validTokenRes = $this->post('/pesan', array_merge($basePayload, [
            'cf-turnstile-response' => 'valid-token',
        ]));
        $validTokenRes->assertSessionHasNoErrors();
        $validTokenRes->assertRedirect();
        $this->assertDatabaseHas('masjids', ['name' => 'Masjid Dengan Turnstile']);
    }

    /**
     * Test pembuatan nomor pesanan tidak bentrok jika pesanan sebelumnya di hari yang sama sudah dihapus permanen.
     */
    public function test_order_number_generation_does_not_collide_after_earlier_order_is_deleted(): void
    {
        RateLimiter::clear('order-submission-ip:127.0.0.1');
        RateLimiter::clear('order-submission:081384726195');

        $todayPrefix = 'SO-' . now()->format('Ymd') . '-';

        $firstOrder = Order::factory()->create([
            'order_number' => $todayPrefix . '001',
        ]);
        Order::factory()->create([
            'order_number' => $todayPrefix . '002',
        ]);

        // Hapus order pertama sehingga count() menjadi 1, namun nomor 002 masih ada
        $firstOrder->delete();

        $response = $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Anti Bentrok Nomor',
            'address' => 'Jl. Ahmad Yani No. 25',
            'pic_name' => 'Pak H. Yusuf',
            'pic_phone' => '081384726195',
            'service_date' => now()->addDay()->toDateString(),
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/pesan/status/' . $todayPrefix . '003');
        $this->assertDatabaseHas('orders', [
            'order_number' => $todayPrefix . '003',
        ]);
    }

    /**
     * Test halaman /pesan merender handler switchMasjidMode untuk mereset data form saat berpindah tab masjid.
     */
    public function test_order_form_renders_switch_masjid_mode_reset_handler(): void
    {
        $response = $this->get('/pesan');

        $response->assertStatus(200);
        $response->assertSee("switchMasjidMode('0')", false);
        $response->assertSee("switchMasjidMode('1')", false);
        $response->assertSee('switchMasjidMode(mode)', false);
        $response->assertSee("this.address = '';", false);
        $response->assertSee("this.picName = '';", false);
        $response->assertSee("this.picPhone = '';", false);
    }

    /**
     * Test Admin dan DKM dapat langsung mengunduh kuitansi PDF (tanpa dialog print browser), termasuk saat ada tanda tangan.
     */
    public function test_admin_and_public_can_download_receipt_pdf_directly(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Rifa Khoirul Syarif']);
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Al-Falah',
            'pic_name' => 'Bapak Somad',
            'pic_phone' => '085943779673',
        ]);

        $order = Order::create([
            'order_number' => 'SO-20261205-001',
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'transfer',
            'paid_at' => now(),
            'ac_count' => 2,
            'base_amount' => 150000,
            'additional_amount' => 50000,
            'additional_notes' => 'Kapasitor',
            'dkm_complaint' => '2x 1 PK (Cuci Rutin)',
        ]);

        // Unggah tanda tangan resmi agar ikut teruji saat render PDF
        $this->actingAs($admin)->post('/admin/receipt-signature', [
            'signature' => UploadedFile::fake()->image('ttd-admin.png', 240, 100),
            'signer_role' => 'Pengelola Servis AC',
            'signer_name' => 'Syarif',
        ])->assertRedirect();

        // Guard akses endpoint PDF admin
        auth()->logout();
        $this->get('/admin/order/' . $order->id . '/receipt/pdf')->assertRedirect('/login');
        $this->actingAs($tech)->get('/admin/order/' . $order->id . '/receipt/pdf')->assertRedirect('/teknisi');

        // Unduh PDF oleh Admin
        $adminPdf = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt/pdf');
        $adminPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $adminPdf->headers->get('content-type'));
        $this->assertStringContainsString('Kuitansi-SO-20261205-001.pdf', (string) $adminPdf->headers->get('content-disposition'));
        $this->assertTrue(str_starts_with((string) $adminPdf->getContent(), '%PDF-'));

        // Unduh PDF publik oleh DKM
        auth()->logout();
        $publicPdf = $this->get('/pesan/kuitansi/SO-20261205-001/pdf');
        $publicPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $publicPdf->headers->get('content-type'));
        $this->assertStringContainsString('Kuitansi-SO-20261205-001.pdf', (string) $publicPdf->headers->get('content-disposition'));
        $this->assertTrue(str_starts_with((string) $publicPdf->getContent(), '%PDF-'));
    }
}
