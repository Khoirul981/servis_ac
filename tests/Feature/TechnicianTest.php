<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\OrderServiceItem;
use App\Models\User;
use App\Services\AcPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnicianTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test teknisi dapat melihat daftar tugas aktif miliknya di dashboard.
     */
    public function test_technician_can_view_assigned_tasks_on_dashboard(): void
    {
        $tech = User::factory()->create([
            'role' => User::ROLE_TECHNICIAN,
        ]);

        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Nurul Hidayah',
        ]);

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $response = $this->actingAs($tech)->get('/teknisi');

        $response->assertStatus(200);
        $response->assertSee('Masjid Nurul Hidayah');
        $response->assertSee($order->order_number);
    }

    /**
     * Test teknisi tidak dapat mengakses lembar kerja order milik teknisi lain.
     */
    public function test_technician_cannot_access_other_technician_orders(): void
    {
        $techA = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $techB = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $techB->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $response = $this->actingAs($techA)->get('/teknisi/order/' . $order->id);

        $response->assertStatus(403);
    }

    /**
     * Test tombol 1: teknisi mulai kerja di lokasi (dijadwalkan -> dikerjakan).
     */
    public function test_technician_can_start_work_at_location(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/mulai');

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
    }

    /**
     * Test teknisi tidak dapat memulai pekerjaan kedua saat masih ada pekerjaan berjalan.
     */
    public function test_technician_cannot_start_second_job_while_another_is_in_progress(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $activeOrder = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        $secondOrder = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/'.$secondOrder->id.'/mulai');

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('orders', [
            'id' => $secondOrder->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $activeOrder->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
    }

    /**
     * Test tombol 2: teknisi dapat mengunggah foto bukti servis.
     */
    public function test_technician_can_upload_service_photo(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        $file = UploadedFile::fake()->image('bukti_sebelum.jpg', 640, 480);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/foto', [
            'photo' => $file,
            'photo_type' => 'sebelum',
            'caption' => 'Kondisi evaporator sebelum dicuci',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('order_photos', [
            'order_id' => $order->id,
            'photo_type' => 'sebelum',
            'caption' => 'Kondisi evaporator sebelum dicuci',
        ]);

        $photo = OrderPhoto::first();
        Storage::disk('public')->assertExists($photo->photo_url);
    }

    /**
     * Test unggah foto menolak file non-gambar (verifikasi MIME di sisi server).
     */
    public function test_technician_photo_upload_rejects_non_image_file(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        // File PDF lolos aturan 'file' tetapi ditolak oleh verifikasi MIME gambar.
        $file = UploadedFile::fake()->create('bukan_gambar.pdf', 100, 'application/pdf');

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/foto', [
            'photo' => $file,
            'photo_type' => 'sebelum',
        ]);

        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('order_photos', ['order_id' => $order->id]);
    }

    /**
     * Test tombol 3: teknisi dapat mencatat biaya tambahan sparepart/freon.
     */
    public function test_technician_can_record_additional_sparepart_costs(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
            'base_amount' => 150000,
            'additional_amount' => 0,
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/sparepart', [
            'additional_amount' => 125000,
            'additional_notes' => 'Isi Freon R32 1 Kg',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'additional_amount' => 125000,
            'additional_notes' => 'Isi Freon R32 1 Kg',
        ]);
    }

    /**
     * Test tombol 4: teknisi TIDAK DAPAT menyelesaikan pekerjaan jika belum ada foto bukti.
     */
    public function test_technician_cannot_complete_work_without_photos(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        // Tidak ada foto diunggah
        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/selesai');

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_DIKERJAKAN, // Status tidak berubah
        ]);
    }

    /**
     * Test tombol 4: teknisi berhasil menyelesaikan pekerjaan jika minimal 1 foto Sebelum dan 1 foto Sesudah sudah ada.
     * Status berubah menjadi pekerjaan_selesai dan dialihkan ke halaman pelaporan pembayaran terpisah.
     * Wajib ada minimal 1 foto "sebelum" DAN 1 foto "sesudah".
     */
    public function test_technician_can_complete_work_when_photo_is_present(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create();

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        // Buat foto "sebelum" DAN "sesudah" (keduanya wajib)
        OrderPhoto::create([
            'order_id' => $order->id,
            'photo_url' => 'order_photos/fake_sebelum.jpg',
            'photo_type' => 'sebelum',
        ]);

        OrderPhoto::create([
            'order_id' => $order->id,
            'photo_url' => 'order_photos/fake_sesudah.jpg',
            'photo_type' => 'sesudah',
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/selesai');

        $response->assertRedirect('/teknisi/order/' . $order->id . '/pembayaran');
        $response->assertSessionHas('success');

        // Status berubah menjadi pekerjaan_selesai
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
        ]);

        // Tanggal servis terakhir masjid terupdate
        $this->assertEquals(now()->toDateString(), $masjid->fresh()->last_service_date->toDateString());
    }

    /**
     * Test tombol 4: teknisi TIDAK DAPAT menyelesaikan pekerjaan jika hanya ada foto Sebelum atau hanya foto Sesudah saja.
     */
    public function test_technician_cannot_complete_work_if_before_or_after_photo_is_missing(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        // Kasus 1: Hanya ada foto sebelum (tanpa sesudah)
        $orderOnlyBefore = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
        OrderPhoto::create([
            'order_id' => $orderOnlyBefore->id,
            'photo_url' => 'order_photos/only_before.jpg',
            'photo_type' => 'sebelum',
        ]);

        $resOnlyBefore = $this->actingAs($tech)->post('/teknisi/order/' . $orderOnlyBefore->id . '/selesai');
        $resOnlyBefore->assertSessionHas('error');
        $this->assertDatabaseHas('orders', [
            'id' => $orderOnlyBefore->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        // Kasus 2: Hanya ada foto sesudah (tanpa sebelum)
        $orderOnlyAfter = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
        OrderPhoto::create([
            'order_id' => $orderOnlyAfter->id,
            'photo_url' => 'order_photos/only_after.jpg',
            'photo_type' => 'sesudah',
        ]);

        $resOnlyAfter = $this->actingAs($tech)->post('/teknisi/order/' . $orderOnlyAfter->id . '/selesai');
        $resOnlyAfter->assertSessionHas('error');
        $this->assertDatabaseHas('orders', [
            'id' => $orderOnlyAfter->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
    }

    /**
     * Test teknisi dapat mengakses halaman pelaporan pembayaran terpisah dan mengunggah bukti foto.
     */
    public function test_technician_can_access_payment_page_and_upload_payment_proof(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create();

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
        ]);

        // 1. Akses halaman pembayaran
        $responsePage = $this->actingAs($tech)->get('/teknisi/order/' . $order->id . '/pembayaran');
        $responsePage->assertStatus(200);
        $responsePage->assertSee('Pelaporan Bukti Pembayaran');

        // 2. Unggah bukti foto pembayaran
        $proofFile = UploadedFile::fake()->image('bukti_transfer_dkm.jpg', 800, 600);

        $responseUpload = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/lapor-bayar', [
            'payment_method' => 'transfer',
            'payment_proof' => $proofFile,
        ]);

        $responseUpload->assertRedirect('/teknisi/order/' . $order->id . '/pembayaran');
        $responseUpload->assertSessionHas('success');

        $freshOrder = $order->fresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_VERIFIKASI, $freshOrder->status);
        $this->assertEquals('transfer', $freshOrder->payment_method);
        $this->assertNotNull($freshOrder->payment_proof);
        Storage::disk('public')->assertExists($freshOrder->payment_proof);
    }

    /**
     * Test teknisi dapat membuka lembar kerja versi cetak, sedangkan pesanan teknisi lain ditolak.
     */
    public function test_technician_can_print_own_work_order_and_not_others(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $otherTech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Al Ikhlas']);

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $response = $this->actingAs($tech)->get('/teknisi/order/'.$order->id.'/cetak');
        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('Masjid Al Ikhlas');
        $response->assertSee('LEMBAR KERJA TEKNISI');

        $forbidden = $this->actingAs($otherTech)->get('/teknisi/order/'.$order->id.'/cetak');
        $forbidden->assertStatus(403);
    }

    /**
     * Test teknisi dapat melaporkan identitas pembayar yang berbeda dari contact person DKM.
     */
    public function test_technician_can_report_different_payer_identity(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
            'payment_proof' => null,
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/lapor-bayar', [
            'payment_method' => 'transfer',
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
            'payer_name' => 'Pak Joko',
            'payer_relation' => 'Bendahara DKM',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payer_name' => 'Pak Joko',
            'payer_relation' => 'Bendahara DKM',
        ]);
    }

    /**
     * Test pembayaran TANPA foto bukti ditolak untuk metode transfer maupun qris.
     * Pesanan tidak boleh mencapai status menunggu verifikasi tanpa bukti pembayaran.
     */
    public function test_payment_proof_is_required_for_transfer_and_qris(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create();

        foreach (['transfer', 'qris'] as $method) {
            $order = Order::factory()->create([
                'masjid_id' => $masjid->id,
                'technician_id' => $tech->id,
                'status' => Order::STATUS_PEKERJAAN_SELESAI,
                'payment_proof' => null,
            ]);

            $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/lapor-bayar', [
                'payment_method' => $method,
            ]);

            $response->assertSessionHasErrors('payment_proof');

            $freshOrder = $order->fresh();
            $this->assertNotEquals(Order::STATUS_MENUNGGU_VERIFIKASI, $freshOrder->status);
            $this->assertNull($freshOrder->payment_proof);
        }
    }

    /**
     * Test data servis lapangan terkunci setelah pekerjaan dikonfirmasi selesai.
     */
    public function test_technician_cannot_modify_photos_or_spareparts_after_work_is_completed(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
        ]);

        // 1. Tidak bisa upload foto baru
        $file = UploadedFile::fake()->image('foto_baru.jpg');
        $respPhoto = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/foto', [
            'photo' => $file,
            'photo_type' => 'sesudah',
        ]);
        $respPhoto->assertSessionHas('error');

        // 2. Tidak bisa tambah sparepart
        $respSparepart = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/sparepart', [
            'item_name' => 'Kapasitor',
            'quantity' => 1,
            'price' => 50000,
        ]);
        $respSparepart->assertSessionHas('error');

        // 3. Tidak bisa batalkan mulai kerja
        $respBatal = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/batal-mulai');
        $respBatal->assertSessionHas('error');
    }

    /**
     * Test teknisi dapat mengunggah bukti pembayaran setelah pekerjaan dikonfirmasi selesai.
     */
    public function test_technician_can_upload_payment_proof_after_work_completed(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
            'payment_proof' => null,
        ]);

        $proofFile = UploadedFile::fake()->image('struk_atm.jpg', 600, 800);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/lapor-bayar', [
            'payment_method' => 'transfer',
            'payment_proof' => $proofFile,
        ]);

        $response->assertRedirect('/teknisi/order/' . $order->id . '/pembayaran');
        $response->assertSessionHas('success');

        $freshOrder = $order->fresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_VERIFIKASI, $freshOrder->status);
        $this->assertEquals('transfer', $freshOrder->payment_method);
        $this->assertNotNull($freshOrder->payment_proof);
        Storage::disk('public')->assertExists($freshOrder->payment_proof);
    }

    /**
     * Test teknisi dapat memperbarui dan menghapus foto bukti servis.
     */
    public function test_technician_can_update_and_delete_service_photo(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        $file = UploadedFile::fake()->image('bukti_lama.jpg');
        $path = $file->store('order_photos', 'public');

        $photo = OrderPhoto::create([
            'order_id' => $order->id,
            'photo_url' => $path,
            'photo_type' => 'sebelum',
            'caption' => 'Foto Awal',
        ]);

        // 1. Update Photo
        $responseUpdate = $this->actingAs($tech)->put('/teknisi/order/foto/' . $photo->id, [
            'photo_type' => 'sesudah',
            'caption' => 'Foto Setelah Perbaikan Bersih',
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('order_photos', [
            'id' => $photo->id,
            'photo_type' => 'sesudah',
            'caption' => 'Foto Setelah Perbaikan Bersih',
        ]);

        // 2. Delete Photo
        $responseDelete = $this->actingAs($tech)->delete('/teknisi/order/foto/' . $photo->id);
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('order_photos', [
            'id' => $photo->id,
        ]);
        Storage::disk('public')->assertMissing($path);
    }

    /**
     * Test teknisi dapat membatalkan status tiba (kembali ke dijadwalkan).
     */
    public function test_technician_can_revert_start_work(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/batal-mulai');

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);
    }

    /**
     * Test teknisi dapat menghapus catatan biaya tambahan sparepart.
     */
    public function test_technician_can_remove_sparepart(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
            'additional_amount' => 150000,
            'additional_notes' => 'Tambah Freon R32',
        ]);

        $response = $this->actingAs($tech)->delete('/teknisi/order/' . $order->id . '/sparepart');

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'additional_amount' => 0,
            'additional_notes' => null,
        ]);
    }

    /**
     * Test teknisi dapat menambah lebih dari 1 suku cadang, mengubah, dan menghapus salah satunya.
     */
    public function test_technician_can_manage_multiple_spareparts(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
            'additional_amount' => 0,
        ]);

        // 1. Tambah item pertama: Kapasitor (2 unit x 75.000 = 150.000)
        $responseItem1 = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/sparepart', [
            'item_name' => 'Kapasitor 35uF',
            'quantity' => 2,
            'price' => 75000,
        ]);
        $responseItem1->assertRedirect();
        $this->assertDatabaseHas('order_spareparts', [
            'order_id' => $order->id,
            'item_name' => 'Kapasitor 35uF',
            'quantity' => 2,
            'subtotal' => 150000,
        ]);
        $this->assertEquals(150000, $order->fresh()->additional_amount);

        // 2. Tambah item kedua: Freon R32 (1 unit x 150.000 = 150.000)
        $responseItem2 = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/sparepart', [
            'item_name' => 'Isi Freon R32',
            'quantity' => 1,
            'price' => 150000,
        ]);
        $responseItem2->assertRedirect();
        $this->assertDatabaseHas('order_spareparts', [
            'order_id' => $order->id,
            'item_name' => 'Isi Freon R32',
            'quantity' => 1,
            'subtotal' => 150000,
        ]);
        // Total akumulasi otomatis 150.000 + 150.000 = 300.000
        $this->assertEquals(300000, $order->fresh()->additional_amount);

        // 3. Edit item kedua menjadi 200.000
        $freon = \App\Models\OrderSparepart::where('order_id', $order->id)->where('item_name', 'Isi Freon R32')->first();
        $responseUpdate = $this->actingAs($tech)->put('/teknisi/order/sparepart/' . $freon->id, [
            'item_name' => 'Isi Freon R32 (Tabung Penuh)',
            'quantity' => 1,
            'price' => 200000,
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('order_spareparts', [
            'id' => $freon->id,
            'item_name' => 'Isi Freon R32 (Tabung Penuh)',
            'subtotal' => 200000,
        ]);
        // Total baru: 150.000 + 200.000 = 350.000
        $this->assertEquals(350000, $order->fresh()->additional_amount);

        // 4. Hapus item pertama (Kapasitor)
        $kapasitor = \App\Models\OrderSparepart::where('order_id', $order->id)->where('item_name', 'Kapasitor 35uF')->first();
        $responseDeleteItem = $this->actingAs($tech)->delete('/teknisi/order/sparepart/' . $kapasitor->id);
        $responseDeleteItem->assertRedirect();
        $this->assertDatabaseMissing('order_spareparts', ['id' => $kapasitor->id]);
        // Sisa total: 200.000
        $this->assertEquals(200000, $order->fresh()->additional_amount);
    }

    /**
     * Test teknisi dapat mengelola unit AC (tambah, edit, hapus) HANYA untuk masjid yang ditugaskan kepadanya.
     */
    public function test_technician_can_manage_ac_units_for_assigned_masjid_only(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $otherTech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Ikhlas']);

        $assignedOrder = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        $unassignedOrder = Order::factory()->create([
            'technician_id' => $otherTech->id,
            'status' => Order::STATUS_DIKERJAKAN,
        ]);

        // 1. Teknisi berhasil menambah unit AC pada masjid yang ditugaskan kepadanya
        $responseAdd = $this->actingAs($tech)->post('/teknisi/order/' . $assignedOrder->id . '/ac', [
            'room_name' => 'Shaf Utama Depan',
            'ac_type' => '2 PK',
            'brand' => 'Daikin',
            'quantity' => 4,
        ]);
        $responseAdd->assertRedirect();
        $this->assertDatabaseHas('ac_units', [
            'masjid_id' => $masjid->id,
            'room_name' => 'Shaf Utama Depan',
            'ac_type' => '2 PK',
            'quantity' => 4,
        ]);

        $acUnit = \App\Models\AcUnit::where('masjid_id', $masjid->id)->first();

        // 2. Teknisi berhasil mengedit unit AC masjid tersebut
        $responseEdit = $this->actingAs($tech)->put('/teknisi/order/' . $assignedOrder->id . '/ac/' . $acUnit->id, [
            'room_name' => 'Shaf Utama Depan Kanan',
            'ac_type' => '2 PK',
            'brand' => 'Daikin Inverter',
            'quantity' => 5,
        ]);
        $responseEdit->assertRedirect();
        $this->assertDatabaseHas('ac_units', [
            'id' => $acUnit->id,
            'room_name' => 'Shaf Utama Depan Kanan',
            'quantity' => 5,
        ]);

        // 3. Teknisi TIDAK BISA mengelola AC di order masjid yang BUKAN ditugaskan kepadanya (403 Forbidden)
        $responseForbidden = $this->actingAs($tech)->post('/teknisi/order/' . $unassignedOrder->id . '/ac', [
            'room_name' => 'Ruang DKM',
            'ac_type' => '1 PK',
            'quantity' => 1,
        ]);
        $responseForbidden->assertStatus(403);

        // 4. Teknisi berhasil menghapus unit AC pada masjid yang ditugaskan
        $responseDelete = $this->actingAs($tech)->delete('/teknisi/order/' . $assignedOrder->id . '/ac/' . $acUnit->id);
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('ac_units', [
            'id' => $acUnit->id,
        ]);
    }

    /**
     * Test dashboard dan lembar kerja teknisi menampilkan kartu info pesanan secara konsisten dan mudah dibaca.
     */
    public function test_technician_dashboard_and_worksheet_display_consistent_order_info(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Al-Furqon',
            'pic_name' => 'Bapak Abdul',
            'pic_phone' => '0881010303653',
        ]);

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'ac_count' => 8,
            'base_amount' => 710000,
            'dkm_complaint' => '6x 2 PK (Cuci Rutin [JAMAAH]), 2x 5 PK (Cuci Rutin [IMAM])',
        ]);

        OrderServiceItem::create([
            'order_id' => $order->id,
            'room_name' => 'JAMAAH',
            'ac_type' => '2 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 6,
            'price_per_unit' => 75000,
            'subtotal' => 450000,
        ]);

        OrderServiceItem::create([
            'order_id' => $order->id,
            'room_name' => 'IMAM',
            'ac_type' => '5 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 2,
            'price_per_unit' => 130000,
            'subtotal' => 260000,
        ]);

        foreach (['/teknisi', '/teknisi/order/' . $order->id] as $url) {
            $response = $this->actingAs($tech)->get($url);
            $response->assertStatus(200);
            $response->assertSee('Pengurus DKM');
            $response->assertSee('Jadwal Kunjungan');
            $response->assertSee('Pekerjaan Servis');
            $response->assertSee('6x 2 PK');
            $response->assertSee('Ruang: JAMAAH');
            $response->assertSee('2x 5 PK');
            $response->assertSee('Ruang: IMAM');
        }
    }

    /**
     * Test teknisi tidak dapat mengirim laporan pembayaran jika foto bukti pembayaran belum dilampirkan.
     */
    public function test_technician_cannot_submit_payment_report_without_photo_proof(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
            'payment_proof' => null,
        ]);

        foreach (['transfer', 'cash'] as $method) {
            $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/lapor-bayar', [
                'payment_method' => $method,
            ]);

            $response->assertSessionHasErrors('payment_proof');
            $this->assertEquals(Order::STATUS_PEKERJAAN_SELESAI, $order->fresh()->status);
            $this->assertNull($order->fresh()->payment_proof);
        }
    }

    /**
     * Test teknisi dapat memperbarui metode pembayaran tanpa mengunggah ulang foto jika foto bukti sudah ada.
     */
    public function test_technician_can_update_payment_method_when_proof_already_exists(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
            'payment_method' => 'transfer',
            'payment_proof' => 'payment_proofs/bukti_lama.jpg',
        ]);

        $response = $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/lapor-bayar', [
            'payment_method' => 'qris',
        ]);

        $response->assertRedirect('/teknisi/order/' . $order->id . '/pembayaran');
        $response->assertSessionHas('success');

        $freshOrder = $order->fresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_VERIFIKASI, $freshOrder->status);
        $this->assertEquals('qris', $freshOrder->payment_method);
        $this->assertEquals('payment_proofs/bukti_lama.jpg', $freshOrder->payment_proof);
    }

    /**
     * Test pesan WhatsApp teknisi ke DKM jelas dan tidak menggandakan kata sapaan (contoh: Pak Bapak).
     */
    public function test_technician_whatsapp_message_is_clear_and_avoids_duplicate_salutation(): void
    {
        $tech = User::factory()->create([
            'role' => User::ROLE_TECHNICIAN,
            'name' => 'Rifa Khoirul Syarif',
        ]);

        $masjidWithPrefix = Masjid::factory()->create([
            'name' => 'Masjid Al-Falah',
            'pic_name' => 'Bapak Somad',
            'pic_phone' => '085943779673',
        ]);
        $masjidUstadz = Masjid::factory()->create(['pic_name' => 'Ust. Fauzi']);
        $masjidPlain = Masjid::factory()->create(['pic_name' => 'H. Abdullah']);

        $this->assertSame('Bapak Somad', $masjidWithPrefix->picSalutation());
        $this->assertSame('Ust. Fauzi', $masjidUstadz->picSalutation());
        $this->assertSame('Bapak H. Abdullah', $masjidPlain->picSalutation());

        $order = Order::factory()->create([
            'masjid_id' => $masjidWithPrefix->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'service_date' => '2026-12-06',
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        foreach (['/teknisi', '/teknisi/order/' . $order->id] as $url) {
            $response = $this->actingAs($tech)->get($url);
            $response->assertStatus(200);
            $response->assertSee(rawurlencode('Assalamualaikum Wr. Wb. Bapak Somad'), false);
            $response->assertSee(rawurlencode('mengonfirmasi kedatangan teknisi ke lokasi'), false);
            $response->assertDontSee(rawurlencode('Pak Bapak'), false);
        }
    }

    /**
     * Test teknisi dapat menyesuaikan item layanan di lokasi (misal 2 PK -> 1 PK) dan biaya awal otomatis dihitung ulang.
     */
    public function test_technician_can_adjust_service_items_on_site_and_recalculate_base_amount(): void
    {
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $otherTech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create();

        $rate2Pk = AcPricingService::getRate('Cuci Rutin', '2 PK');
        $rate1Pk = AcPricingService::getRate('Cuci Rutin', '1 PK');
        $rateBocor2Pk = AcPricingService::getRate('Kurang Dingin / Bocor Air', '2 PK');

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'ac_count' => 4,
            'base_amount' => $rate2Pk * 4,
            'dkm_complaint' => '4x 2 PK (Cuci Rutin [Ruang Utama])',
        ]);

        $item = OrderServiceItem::create([
            'order_id' => $order->id,
            'room_name' => 'Ruang Utama',
            'ac_type' => '2 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
            'price_per_unit' => $rate2Pk,
            'subtotal' => $rate2Pk * 4,
        ]);

        // Saat status masih dijadwalkan, UI edit tidak muncul dan endpoint adjustment ditolak
        $this->actingAs($tech)->get('/teknisi/order/' . $order->id)
            ->assertStatus(200)
            ->assertDontSee('Sesuaikan item di bawah ini');

        $this->actingAs($tech)->put('/teknisi/order/service-item/' . $item->id, [
            'room_name' => 'Ruang Utama',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
        ])->assertSessionHas('error');

        $this->assertSame('2 PK', $item->fresh()->ac_type);

        // Saat teknisi tiba / status dikerjakan, kontrol penyesuaian muncul
        $order->update(['status' => Order::STATUS_DIKERJAKAN]);

        $this->actingAs($tech)->get('/teknisi/order/' . $order->id)
            ->assertStatus(200)
            ->assertSee('Sesuaikan item di bawah ini');

        // Guard 403 untuk teknisi lain yang tidak ditugaskan
        $this->actingAs($otherTech)->post('/teknisi/order/' . $order->id . '/service-item', [
            'room_name' => 'Ruang Imam',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 1,
        ])->assertStatus(403);

        $this->actingAs($otherTech)->put('/teknisi/order/service-item/' . $item->id, [
            'room_name' => 'Ruang Utama',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
        ])->assertStatus(403);

        $this->actingAs($otherTech)->delete('/teknisi/order/service-item/' . $item->id)
            ->assertStatus(403);

        // Teknisi mengubah 4x 2 PK menjadi 4x 1 PK -> base_amount dan dkm_complaint otomatis disesuaikan
        $this->actingAs($tech)->put('/teknisi/order/service-item/' . $item->id, [
            'room_name' => 'Musala Utama',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
        ])->assertRedirect()->assertSessionHas('success');

        $freshItem = $item->fresh();
        $this->assertSame('1 PK', $freshItem->ac_type);
        $this->assertSame('Musala Utama', $freshItem->room_name);
        $this->assertEquals($rate1Pk, (float) $freshItem->price_per_unit);
        $this->assertEquals($rate1Pk * 4, (float) $freshItem->subtotal);

        $freshOrder = $order->fresh();
        $this->assertSame(4, $freshOrder->ac_count);
        $this->assertEquals($rate1Pk * 4, (float) $freshOrder->base_amount);
        $this->assertStringContainsString('4x 1 PK (Cuci Rutin [Musala Utama])', $freshOrder->dkm_complaint);

        // Tambah item kedua di lokasi
        $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/service-item', [
            'room_name' => 'Ruang Imam',
            'ac_type' => '2 PK',
            'service_category' => 'Kurang Dingin / Bocor Air',
            'quantity' => 2,
        ])->assertRedirect()->assertSessionHas('success');

        $freshOrder = $order->fresh();
        $this->assertSame(6, $freshOrder->ac_count);
        $this->assertEquals(($rate1Pk * 4) + ($rateBocor2Pk * 2), (float) $freshOrder->base_amount);

        $secondItem = OrderServiceItem::where('order_id', $order->id)
            ->where('id', '!=', $item->id)
            ->firstOrFail();

        // Hapus item kedua berhasil, lalu hapus item terakhir ditolak (minimal 1 item)
        $this->actingAs($tech)->delete('/teknisi/order/service-item/' . $secondItem->id)
            ->assertRedirect()->assertSessionHas('success');

        $freshOrder = $order->fresh();
        $this->assertSame(4, $freshOrder->ac_count);
        $this->assertEquals($rate1Pk * 4, (float) $freshOrder->base_amount);

        $this->actingAs($tech)->delete('/teknisi/order/service-item/' . $item->id)
            ->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('order_service_items', ['id' => $item->id]);

        // Setelah pekerjaan selesai, perubahan item layanan terkunci
        $order->update(['status' => Order::STATUS_PEKERJAAN_SELESAI]);

        $this->actingAs($tech)->put('/teknisi/order/service-item/' . $item->id, [
            'room_name' => 'Musala Utama',
            'ac_type' => '2 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($tech)->post('/teknisi/order/' . $order->id . '/service-item', [
            'room_name' => 'Teras',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 1,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame('1 PK', $item->fresh()->ac_type);
        $this->assertSame(1, OrderServiceItem::where('order_id', $order->id)->count());
    }
}
