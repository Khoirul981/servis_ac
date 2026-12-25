<?php

namespace Tests\Feature;

use App\Models\AcUnit;
use App\Models\Masjid;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
            'contact_role' => 'marbot',
        ]);

        $this->assertDatabaseHas('orders', [
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 2,
            'base_amount' => 150000, // 75.000 x 2
            'contact_role' => 'marbot',
        ]);

        $order = Order::latest()->first();
        $response->assertRedirect('/pesan/status/'.$order->order_number);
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
        $response->assertRedirect('/pesan/status/'.$order->order_number);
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
            'pic_phone' => '081284561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $response->assertStatus(403);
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
            'phone' => '081284561920',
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

        $response = $this->get('/pesan/sukses/'.$order->order_number);

        $response->assertStatus(200);
        $response->assertSee('SO-20261121-777');
        $response->assertSee('Masjid Raya Darussalam');
        // H4: tombol WhatsApp kini memakai endpoint redirect server-side (nomor tidak terekspos di klien)
        $response->assertSee('/pesan/whatsapp/SO-20261121-777', false);
        $response->assertSee('BELUM DIBAYAR');
    }

    /**
     * Test pengguna dapat melacak pesanan dengan memasukkan nomor registrasi.
     */
    public function test_user_can_track_order_by_registration_number(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Jamie Al-Kautsar',
            'pic_phone' => '081234509876',
        ]);
        $order = Order::create([
            'order_number' => 'SO-20261121-003',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 2,
            'base_amount' => 150000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // 1. Submit pencarian nomor registrasi beserta nomor WhatsApp pemesan (verifikasi kepemilikan)
        $response = $this->get('/pesan/lacak?order_number=SO-20261121-003&contact=081234509876');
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
        $responsePay = $this->actingAs($admin)->post('/admin/order/'.$order->id.'/pay', [
            'payment_method' => 'transfer',
            'password' => 'password',
        ]);
        $responsePay->assertRedirect('/admin/order/'.$order->id.'/receipt');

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
        $receiptResponse = $this->actingAs($admin)->get('/admin/order/'.$order->id.'/receipt');
        $receiptResponse->assertStatus(200);
        $receiptResponse->assertSee('Kembali ke Meja Admin');
        $receiptResponse->assertSee('Unduh PDF');
        $receiptResponse->assertSee('/admin/order/'.$order->id.'/receipt/pdf', false);
        $receiptResponse->assertDontSee('Cetak Kuitansi');
        $receiptResponse->assertSee('Kirim ke WhatsApp DKM');
        $receiptResponse->assertDontSee('Halaman Pesanan (Status: Sudah Dibayar)');
        $receiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Cek halaman kuitansi publik pemesan (hanya ada tombol Cetak Kuitansi, TIDAK ada tombol Kirim ke WhatsApp DKM)
        // Kuitansi publik kini dilindungi: hanya dapat diakses melalui tautan resmi bertanda tangan (signed URL).
        auth()->logout();
        $signedPublicReceipt = URL::temporarySignedRoute(
            'order.public_receipt',
            now()->addDays(30),
            ['order_number' => 'SO-20261121-009'],
        );
        $publicReceiptResponse = $this->get($signedPublicReceipt);
        $publicReceiptResponse->assertStatus(200);
        $publicReceiptResponse->assertSee('Unduh PDF');
        $publicReceiptResponse->assertSee('/pesan/kuitansi/SO-20261121-009/pdf', false);
        $publicReceiptResponse->assertDontSee('Cetak Kuitansi');
        $publicReceiptResponse->assertDontSee('Kirim ke WhatsApp DKM');
        $publicReceiptResponse->assertDontSee('Kembali ke Meja Admin');
        $publicReceiptResponse->assertDontSee('/pesan/status/SO-20261121-009');
        $publicReceiptResponse->assertDontSee('Lihat Halaman Data Pesanan');

        // Akses tanpa tanda tangan harus ditolak (403)
        $this->get('/pesan/kuitansi/SO-20261121-009')->assertForbidden();

        // Cek link pesanan di pesan WhatsApp kuitansi
        $receiptResponse->assertSee(rawurlencode(route('order.status', ['order_number' => 'SO-20261121-009'])), false);
    }

    /**
     * Test PDF kuitansi publik memakai otorisasi yang sama dengan halaman kuitansi.
     */
    public function test_public_receipt_pdf_requires_authorization(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create(['pic_phone' => '081233445566']);
        $order = Order::create([
            'order_number' => 'SO-20261121-010',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'ac_count' => 1,
            'base_amount' => 75000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // Tanpa tanda tangan & tanpa login => ditolak
        $this->get('/pesan/kuitansi/SO-20261121-010/pdf')->assertForbidden();

        // Signed URL => diizinkan
        $signedPdf = URL::temporarySignedRoute('order.public_receipt.pdf', now()->addDays(30), ['order_number' => 'SO-20261121-010']);
        $pdfResponse = $this->get($signedPdf);
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');

        // Admin login => diizinkan tanpa tanda tangan
        auth()->logout();
        $this->actingAs($admin)->get('/pesan/kuitansi/SO-20261121-010/pdf')->assertOk();

        // Order belum lunas => ditolak walau bertanda tangan
        $order->update(['status' => Order::STATUS_MENUNGGU_BAYAR]);
        auth()->logout();
        $this->get($signedPdf)->assertForbidden();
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

        AcUnit::create([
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

        $response->assertRedirect('/pesan/status/'.$order->order_number);

        // Verifikasi halaman status menampilkan rincian tiap item
        $statusResponse = $this->get('/pesan/status/'.$order->order_number);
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
     * Test honeypot pada endpoint lacak menolak bot secara senyap.
     */
    public function test_track_honeypot_silently_rejects_bots(): void
    {
        $response = $this->get('/pesan/lacak?website=spam&order_number=SO-20261121-003');

        $response->assertStatus(403);
    }

    /**
     * Test pesanan menolak unit AC yang tidak terdaftar pada masjid terpilih.
     */
    public function test_order_rejects_ac_unit_not_belonging_to_masjid(): void
    {
        $masjidA = Masjid::factory()->create(['name' => 'Masjid A', 'pic_phone' => '081284561920']);
        $masjidB = Masjid::factory()->create(['name' => 'Masjid B', 'pic_phone' => '081374829105']);

        $foreignUnit = AcUnit::create([
            'masjid_id' => $masjidA->id,
            'room_name' => 'Ruang A',
            'ac_type' => '1 PK',
            'quantity' => 2,
        ]);

        $response = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjidB->id,
            'address' => 'Jl. B',
            'pic_name' => 'Pak B',
            'pic_phone' => '081374829105',
            'service_items' => [
                [
                    'ac_type' => '1 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang A',
                    'quantity' => 1,
                    'ac_unit_id' => $foreignUnit->id,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('service_items');
        $this->assertDatabaseMissing('orders', ['masjid_id' => $masjidB->id]);
    }

    /**
     * Test total unit servis tidak boleh melebihi jumlah AC terdaftar (boleh lebih sedikit).
     */
    public function test_order_rejects_quantity_exceeding_registered_units(): void
    {
        $masjid = Masjid::factory()->create(['name' => 'Masjid Terbatas', 'pic_phone' => '081284561920']);
        AcUnit::create([
            'masjid_id' => $masjid->id,
            'room_name' => 'Ruang Utama',
            'ac_type' => '1 PK',
            'quantity' => 2,
        ]);

        // Total 3 unit > 2 unit terdaftar -> ditolak
        $response = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Terbatas',
            'pic_name' => 'Pak C',
            'pic_phone' => '081284561920',
            'service_items' => [
                [
                    'ac_type' => '1 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Utama',
                    'quantity' => 3,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('service_items');
        $this->assertDatabaseMissing('orders', ['masjid_id' => $masjid->id]);

        // Total 2 unit (kurang dari terdaftar) -> berhasil
        $ok = $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Terbatas',
            'pic_name' => 'Pak C',
            'pic_phone' => '081284561920',
            'service_items' => [
                [
                    'ac_type' => '1 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Utama',
                    'quantity' => 2,
                ],
            ],
        ]);

        $ok->assertRedirect();
        $this->assertDatabaseHas('orders', ['masjid_id' => $masjid->id, 'ac_count' => 2]);
    }

    /**
     * Test pemesanan dengan pilihan range PK tetap dibatasi inventaris dan dihitung sesuai tarif range.
     */
    public function test_order_with_pk_range_respects_registered_units_and_uses_range_rate(): void
    {
        $masjid = Masjid::factory()->create(['name' => 'Masjid Range', 'pic_phone' => '081284561920']);
        AcUnit::create([
            'masjid_id' => $masjid->id,
            'room_name' => 'Ruang Utama',
            'ac_type' => '2 PK',
            'quantity' => 2,
        ]);

        $payload = [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Range',
            'pic_name' => 'Pak Range',
            'pic_phone' => '081284561920',
            'service_items' => [
                [
                    'ac_type' => '1 - 5 PK',
                    'service_category' => 'Cuci Rutin',
                    'room_name' => 'Ruang Utama',
                    'quantity' => 3,
                ],
            ],
        ];

        $this->post('/pesan', $payload)->assertSessionHasErrors('service_items');
        $this->assertDatabaseMissing('orders', ['masjid_id' => $masjid->id]);

        $payload['service_items'][0]['quantity'] = 2;
        $response = $this->post('/pesan', $payload);
        $response->assertRedirect();

        $order = Order::where('masjid_id', $masjid->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertSame(150000, (int) $order->base_amount);
        $this->assertSame('1 - 5 PK', $order->serviceItems->first()->ac_type);
    }

    /**
     * Test error validasi ditampilkan jelas di form yang dikembalikan (ringkasan + label field),
     * dan markup x-init tidak rusak oleh kutip JSON (regresi: kode JS bocor sebagai teks).
     */
    public function test_validation_errors_are_clearly_shown_on_returned_form(): void
    {
        $response = $this->followingRedirects()->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Musholla Uji Error',
            'address' => 'Jl. Uji No. 1',
            'pic_name' => '',
            'pic_phone' => '123',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
        ]);

        $response->assertOk()
            ->assertSee('Pesanan belum terkirim')
            ->assertSee('Nama Lengkap Pemesan')
            ->assertSee('Nomor WhatsApp Aktif')
            ->assertSee('Kontak Pemesan')
            // Regresi: JSON mentah berisi kutip ganda tidak boleh bocor ke atribut HTML.
            ->assertDontSee('"step_label":"Kontak Pemesan"', false)
            ->assertDontSee('"field":"pic_phone"', false);
    }

    /**
     * Test error tanggal duplikat (form terisi penuh) tetap terlihat jelas beserta langkahnya.
     */
    public function test_duplicate_active_order_error_is_clearly_shown(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Duplikat',
            'pic_phone' => '081284561920',
        ]);
        $serviceDate = now()->addDay()->toDateString();
        Order::create([
            'order_number' => 'SO-20261121-777',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => $serviceDate,
            'ac_count' => 1,
            'base_amount' => 75000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        $this->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Mawar No. 10',
            'pic_name' => 'Pak Haji',
            'pic_phone' => '081284561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
            'service_date' => $serviceDate,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ])->assertSessionHasErrors('service_date');

        $this->followingRedirects()->post('/pesan', [
            'is_new_masjid' => '0',
            'masjid_id' => $masjid->id,
            'address' => 'Jl. Mawar No. 10',
            'pic_name' => 'Pak Haji',
            'pic_phone' => '081284561920',
            'dkm_complaint' => 'Cuci Rutin',
            'ac_count' => 1,
            'service_date' => $serviceDate,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ])
            ->assertOk()
            ->assertSee('sudah memiliki pesanan servis aktif')
            ->assertSee('Jadwal Kedatangan')
            ->assertSee('Rencana Hari Servis')
            ->assertDontSee('"step_label":"Jadwal Kedatangan"', false);
    }

    /**
     * Test pelacakan menolak nomor WhatsApp yang tidak cocok dengan data pemesan.
     */
    public function test_track_rejects_mismatched_contact(): void
    {
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Verifikasi',
            'pic_phone' => '081234509876',
        ]);
        Order::create([
            'order_number' => 'SO-20261121-555',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 1,
            'base_amount' => 75000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        $response = $this->get('/pesan/lacak?order_number=SO-20261121-555&contact=080000000000');

        $response->assertRedirect('/pesan');
        $response->assertSessionHasErrors('contact');
    }

    /**
     * Test endpoint WhatsApp server-side menolak kontak tak cocok (403) dan
     * mengalihkan ke wa.me bila kontak cocok (nomor tidak terekspos di klien).
     */
    public function test_whatsapp_redirect_requires_matching_contact(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'phone' => '081284561920',
        ]);
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid WA',
            'pic_phone' => '081234509876',
        ]);
        Order::create([
            'order_number' => 'SO-20261121-556',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'ac_count' => 1,
            'base_amount' => 75000,
            'dkm_complaint' => 'Cuci Rutin',
        ]);

        // Kontak tidak cocok -> ditolak 403
        $this->get('/pesan/whatsapp/SO-20261121-556?contact=080000000000')->assertForbidden();

        // Kontak cocok -> redirect ke WhatsApp Admin (server-side)
        $response = $this->get('/pesan/whatsapp/SO-20261121-556?contact=081234509876');
        $response->assertStatus(302);
        $this->assertStringStartsWith('https://wa.me/6281284561920', (string) $response->headers->get('Location'));
    }
}
