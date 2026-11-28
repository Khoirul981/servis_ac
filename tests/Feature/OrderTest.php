<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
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
            'pic_phone' => '081234567890',
        ]);

        $response = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Mawar No. 10 (Samping Kantor Pos)',
            'pic_name' => 'Pak Haji Agus',
            'pic_phone' => '081234567890',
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
        RateLimiter::clear('order-submission:089999999999');

        $payload = [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Musholla Rate Limit',
            'address' => 'Jl. Melati',
            'pic_name' => 'Pak Test',
            'pic_phone' => '089999999999',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ];

        // 3 submit pertama berhasil
        $this->post('/pesan', $payload)->assertRedirect();
        $this->post('/pesan', $payload)->assertRedirect();
        $this->post('/pesan', $payload)->assertRedirect();

        // Submit ke-4 diblokir
        $response = $this->post('/pesan', $payload);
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

        // Cek halaman kuitansi admin (ada tombol Kembali ke Meja Admin, Cetak, Kirim ke WhatsApp DKM, dan tidak ada tautan halaman pesanan di UI kuitansi)
        $receiptResponse = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt');
        $receiptResponse->assertStatus(200);
        $receiptResponse->assertSee('Kembali ke Meja Admin');
        $receiptResponse->assertSee('Cetak Kuitansi');
        $receiptResponse->assertSee('Kirim ke WhatsApp DKM');
        $receiptResponse->assertDontSee('Halaman Pesanan (Status: Sudah Dibayar)');
        $receiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Cek halaman kuitansi publik pemesan (hanya ada tombol Cetak Kuitansi, TIDAK ada tombol WA/Admin maupun link pesanan di kuitansi)
        auth()->logout();
        $publicReceiptResponse = $this->get('/pesan/kuitansi/SO-20261121-009');
        $publicReceiptResponse->assertStatus(200);
        $publicReceiptResponse->assertSee('Cetak Kuitansi');
        $publicReceiptResponse->assertDontSee('Kirim ke WhatsApp DKM');
        $publicReceiptResponse->assertDontSee('Kembali ke Meja Admin');
        $publicReceiptResponse->assertDontSee('/pesan/status/SO-20261121-009');
        $publicReceiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Cek link pesanan tetap dipertahankan di pesan WhatsApp kuitansi admin
        $receiptResponse->assertSee(route('order.status', ['order_number' => 'SO-20261121-009']), false);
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
            'pic_phone' => '081234567899',
        ]);

        $payload = [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Tebet Barat Dalam',
            'pic_name' => 'Pak Bambang',
            'pic_phone' => '081234567899',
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
}
