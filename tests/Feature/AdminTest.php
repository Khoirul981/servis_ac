<?php

namespace Tests\Feature;

use App\Models\AcUnit;
use App\Models\Masjid;
use App\Models\Order;
use App\Models\OrderServiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test admin dapat mengakses seluruh tab di papan operasional.
     */
    public function test_admin_can_view_operations_board_tabs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get('/admin?tab=pesanan_baru')->assertStatus(200)->assertSee('Pesanan Baru');
        $this->actingAs($admin)->get('/admin?tab=berjalan')->assertStatus(200)->assertSee('Sedang Berjalan');
        $this->actingAs($admin)->get('/admin?tab=verifikasi_bukti')->assertStatus(200)->assertSee('Verifikasi Bukti Foto');
        $this->actingAs($admin)->get('/admin?tab=menunggu_bayar')->assertStatus(200)->assertSee('Verifikasi Bukti Foto');
        $this->actingAs($admin)->get('/admin?tab=selesai')->assertStatus(200)->assertSee('Selesai');
    }

    /**
     * Test admin dapat menugaskan teknisi dan menjadwalkan pesanan.
     */
    public function test_admin_can_assign_technician_and_schedule_order(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);

        $order = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
            'technician_id' => null,
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/assign', [
            'technician_id' => $tech->id,
            'service_date' => now()->addDays(2)->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);
    }

    /**
     * Test admin dicegah menugaskan teknisi jika jadwal bentrok (tanggal & sesi jam sama persis).
     */
    public function test_admin_cannot_assign_technician_when_schedule_conflicts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);
        $targetDate = now()->addDays(2)->toDateString();
        $targetSlot = 'Pagi (08:30 - 11:30 WIB)';

        // Pesanan 1 sudah dijadwalkan dengan teknisi ini di tanggal & jam tersebut
        $order1 = Order::factory()->create([
            'status' => Order::STATUS_DIJADWALKAN,
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => $targetSlot,
        ]);

        // Pesanan 2 baru
        $order2 = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
            'technician_id' => null,
        ]);

        // Admin mencoba menugaskan teknisi yang sama di tanggal & jam yang sama
        $response = $this->actingAs($admin)->post('/admin/order/' . $order2->id . '/assign', [
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => $targetSlot,
        ]);

        // Penugasan harus ditolak dengan error bentrok
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Jadwal Bentrok', session('error'));

        // Pesanan 2 tetap berstatus pesanan_baru dan belum ditugaskan
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'technician_id' => null,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);
    }

    /**
     * Test bentrok tetap terdeteksi saat jadwal lama memakai format jam tunggal (mis. "09:00 WIB").
     */
    public function test_admin_cannot_assign_technician_when_legacy_time_overlaps_slot(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);
        $targetDate = now()->addDays(2)->toDateString();

        Order::factory()->create([
            'status' => Order::STATUS_DIJADWALKAN,
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => '09:00 WIB',
        ]);

        $order2 = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
            'technician_id' => null,
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/'.$order2->id.'/assign', [
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Jadwal Bentrok', session('error'));
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'technician_id' => null,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);
    }

    /**
     * Test admin dapat menugaskan teknisi di hari yang sama namun pada sesi jam berbeda (tidak bentrok).
     */
    public function test_admin_can_assign_technician_on_different_slot_same_day(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);
        $targetDate = now()->addDays(2)->toDateString();

        // Pesanan 1 di sesi Pagi
        $order1 = Order::factory()->create([
            'status' => Order::STATUS_DIJADWALKAN,
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        // Pesanan 2 ditugaskan ke teknisi yang sama tapi sesi Siang
        $order2 = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
            'technician_id' => null,
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/' . $order2->id . '/assign', [
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => "Siang Ba'da Dzuhur (13:00 - 15:00 WIB)",
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'service_time' => "Siang Ba'da Dzuhur (13:00 - 15:00 WIB)",
        ]);
    }

    /**
     * Test API endpoint ketersediaan jadwal teknisi mengembalikan data jadwal akurat.
     */
    public function test_admin_can_check_technician_schedule_via_api(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);
        $targetDate = now()->addDays(3)->toDateString();

        $order = Order::factory()->create([
            'status' => Order::STATUS_DIJADWALKAN,
            'technician_id' => $tech->id,
            'service_date' => $targetDate,
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
            'ac_count' => 5,
        ]);

        $response = $this->actingAs($admin)->getJson('/admin/api/technician-schedule?date=' . $targetDate);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'date',
            'technicians' => [
                '*' => ['id', 'name', 'phone', 'task_count', 'total_ac_units', 'estimated_minutes', 'tasks'],
            ],
        ]);

        $data = $response->json();
        $techData = collect($data['technicians'])->firstWhere('id', $tech->id);
        $this->assertNotNull($techData);
        $this->assertEquals(1, $techData['task_count']);
        $this->assertEquals(5, $techData['total_ac_units']);
        $this->assertEquals(200, $techData['estimated_minutes']);
        $this->assertEquals('Pagi (08:30 - 11:30 WIB)', $techData['tasks'][0]['service_time']);
        $this->assertEquals(5, $techData['tasks'][0]['ac_count']);
        $this->assertEquals(200, $techData['tasks'][0]['estimated_minutes']);
    }

    /**
     * Test admin dapat memverifikasi pembayaran dan menandai pesanan selesai.
     */
    public function test_admin_can_verify_payment_and_complete_order(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $order = Order::factory()->create([
            'status' => Order::STATUS_MENUNGGU_BAYAR,
            'payment_method' => 'transfer',
            'payment_proof' => 'payment_proofs/transfer_bukti.jpg',
            'base_amount' => 150000,
            'additional_amount' => 50000,
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/pay', [
            'payment_method' => 'transfer',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin/order/' . $order->id . '/receipt');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'transfer',
        ]);

        $this->assertNotNull($order->fresh()->paid_at);
    }

    /**
     * Test admin wajib memvalidasi pembayaran jika pembayar berbeda dari contact person DKM.
     */
    public function test_admin_must_validate_payment_by_different_payer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = \App\Models\Masjid::factory()->create(['pic_name' => 'Pak Ahmad']);
        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
            'payment_method' => 'transfer',
            'payment_proof' => 'payment_proofs/bukti.jpg',
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/'.$order->id.'/pay', [
            'payment_method' => 'transfer',
            'password' => 'password',
            'payer_name' => 'Bu Siti (Bendahara)',
            'payer_relation' => 'Bendahara DKM',
        ]);

        $response->assertSessionHasErrors('payer_verified');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $response2 = $this->actingAs($admin)->post('/admin/order/'.$order->id.'/pay', [
            'payment_method' => 'transfer',
            'password' => 'password',
            'payer_name' => 'Bu Siti (Bendahara)',
            'payer_relation' => 'Bendahara DKM',
            'payer_verified' => '1',
        ]);

        $response2->assertRedirect('/admin/order/'.$order->id.'/receipt');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_SELESAI,
            'payer_name' => 'Bu Siti (Bendahara)',
            'payer_relation' => 'Bendahara DKM',
        ]);
    }

    /**
     * Test admin dashboard menampilkan foto bukti pembayaran yang diunggah teknisi pada tab verifikasi bukti.
     */
    public function test_admin_dashboard_displays_payment_proof(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $orderVerifikasi = Order::factory()->create([
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
            'payment_method' => 'transfer',
            'payment_proof' => 'payment_proofs/bukti_dkm.jpg',
        ]);

        Order::factory()->create([
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
            'payment_method' => 'qris',
            'payment_proof' => 'payment_proofs/bukti_qris.jpg',
        ]);

        Order::factory()->create([
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
            'payment_method' => 'cash',
            'payment_proof' => 'payment_proofs/bukti_cash.jpg',
        ]);

        $orderPekerjaanSelesai = Order::factory()->create([
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
            'payment_proof' => null,
        ]);

        $response = $this->actingAs($admin)->get('/admin?tab=verifikasi_bukti');

        $response->assertStatus(200);
        $response->assertSee('Bukti Transfer Tersedia');
        $response->assertSee('Bukti QRIS Tersedia');
        $response->assertSee('Bukti Tunai Tersedia');
        $response->assertSee('Bukti Siap Diverifikasi');
        $response->assertSee('Verifikasi Bukti');
        $response->assertSee('Nunggu Bukti Teknisi');
        $response->assertSee('Menunggu Teknisi');
    }

    /**
     * Test admin dapat melihat lembar kuitansi resmi lunas.
     */
    public function test_admin_can_view_official_receipt(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $order = Order::factory()->create([
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt');

        $response->assertStatus(200);
        $response->assertSee('KUITANSI RESMI HERLINK');
        $response->assertSee('Herlink');
        $response->assertDontSee('SERVIS AC MASJID');
        $response->assertSee($order->order_number);
        $response->assertSee('LUNAS &amp; BERES', false);
    }

    /**
     * Test admin dapat membatalkan pesanan.
     */
    public function test_admin_can_cancel_order(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $order = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        $response = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/cancel', [
            'reason' => 'Masjid sedang renovasi atap',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_BATAL,
        ]);
    }

    /**
     * Test admin dapat mengelola data masjid dan menambah unit AC.
     */
    public function test_admin_can_manage_masjid_and_add_ac_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Raya Al-Falah']);

        // Buka daftar masjid
        $this->actingAs($admin)->get('/admin/masjids')->assertStatus(200)->assertSee('Masjid Raya Al-Falah');

        // Buka detail masjid
        $this->actingAs($admin)->get('/admin/masjids/' . $masjid->id)->assertStatus(200);

        // Tambah unit AC
        $response = $this->actingAs($admin)->post('/admin/masjids/' . $masjid->id . '/ac', [
            'room_name' => 'Shaf Utama Depan',
            'ac_type' => '2 PK',
            'brand' => 'Panasonic',
            'quantity' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ac_units', [
            'masjid_id' => $masjid->id,
            'room_name' => 'Shaf Utama Depan',
            'ac_type' => '2 PK',
            'brand' => 'Panasonic',
            'quantity' => 3,
        ]);
    }

    /**
     * Test admin dapat mendaftarkan akun teknisi baru.
     */
    public function test_admin_can_register_new_technician(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $usersPage = $this->actingAs($admin)->get('/admin/users');
        $usersPage->assertStatus(200);
        $usersPage->assertSee('create-user-password');
        $usersPage->assertSee('edit-user-password');
        $usersPage->assertSee('Tampilkan');

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Rahmat Hidayat',
            'email' => 'rahmat@servisac.com',
            'phone' => '081255556666',
            'role' => 'technician',
            'password' => 'password123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'rahmat@servisac.com',
            'role' => 'technician',
            'phone' => '081255556666',
        ]);
    }

    /**
     * Test admin dapat membuat, memperbarui, dan menghapus data masjid.
     */
    public function test_admin_can_create_update_and_delete_masjid(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // 1. Create Masjid
        $responseCreate = $this->actingAs($admin)->post('/admin/masjids', [
            'name' => 'Masjid Nurul Huda',
            'address' => 'Jl. Kebon Jeruk No. 12',
            'pic_name' => 'Pak Haji Syahril',
            'pic_phone' => '081233445566',
        ]);
        $responseCreate->assertRedirect();
        $this->assertDatabaseHas('masjids', [
            'name' => 'Masjid Nurul Huda',
            'pic_phone' => '081233445566',
        ]);

        $masjid = Masjid::where('name', 'Masjid Nurul Huda')->first();

        // 2. Update Masjid
        $responseUpdate = $this->actingAs($admin)->put('/admin/masjids/' . $masjid->id, [
            'name' => 'Masjid Nurul Huda Updated',
            'address' => 'Jl. Kebon Jeruk No. 12 Baru',
            'pic_name' => 'Pak Haji Syahril',
            'pic_phone' => '081233445566',
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('masjids', [
            'id' => $masjid->id,
            'name' => 'Masjid Nurul Huda Updated',
        ]);

        // 3. Delete Masjid
        $responseDelete = $this->actingAs($admin)->delete('/admin/masjids/' . $masjid->id);
        $responseDelete->assertRedirect('/admin/masjids');
        $this->assertDatabaseMissing('masjids', [
            'id' => $masjid->id,
        ]);
    }

    /**
     * Test admin dapat memperbarui dan menghapus unit AC.
     */
    public function test_admin_can_update_and_delete_ac_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create();
        $unit = \App\Models\AcUnit::create([
            'masjid_id' => $masjid->id,
            'room_name' => 'Ruang Imam',
            'ac_type' => '1 PK',
            'brand' => 'Daikin',
        ]);

        // Detail page renders header actions and field labels for adding new AC unit
        $responseShow = $this->actingAs($admin)->get('/admin/masjids/' . $masjid->id);
        $responseShow->assertStatus(200);
        $responseShow->assertSee('Edit Profil Masjid');
        $responseShow->assertSee('Hapus Masjid');
        $responseShow->assertSee('Nama Ruangan / Posisi AC');
        $responseShow->assertSee('Tipe / Kapasitas PK');
        $responseShow->assertSee('Merk AC');
        $responseShow->assertSee('Jumlah Unit');
        $responseShow->assertSee('0.5 PK (1/2 PK)');
        $responseShow->assertSee('5 PK (Standing / Cassette)');

        // Reject invalid capacity option outside CAPACITY_OPTIONS
        $responseInvalid = $this->actingAs($admin)->post('/admin/masjids/' . $masjid->id . '/ac', [
            'room_name' => 'Ruang Invalid',
            'ac_type' => '99 PK',
            'quantity' => 1,
        ]);
        $responseInvalid->assertSessionHasErrors('ac_type');

        // Update AC Unit
        $responseUpdate = $this->actingAs($admin)->put('/admin/ac/' . $unit->id, [
            'room_name' => 'Ruang Imam Baru',
            'ac_type' => '2.5 PK',
            'brand' => 'Panasonic',
            'quantity' => 4,
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('ac_units', [
            'id' => $unit->id,
            'room_name' => 'Ruang Imam Baru',
            'ac_type' => '2.5 PK',
            'brand' => 'Panasonic',
            'quantity' => 4,
        ]);

        // Delete AC Unit
        $responseDelete = $this->actingAs($admin)->delete('/admin/ac/' . $unit->id);
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('ac_units', [
            'id' => $unit->id,
        ]);
    }

    /**
     * Test admin dapat memperbarui dan menghapus akun pengguna serta dicegah menghapus diri sendiri.
     */
    public function test_admin_can_update_and_delete_user_and_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create([
            'name' => 'Bambang',
            'email' => 'bambang@servisac.com',
            'phone' => '081299887766',
            'role' => User::ROLE_TECHNICIAN,
        ]);

        // Update User
        $responseUpdate = $this->actingAs($admin)->put('/admin/users/' . $tech->id, [
            'name' => 'Bambang Pamungkas',
            'email' => 'bambang.baru@servisac.com',
            'phone' => '081299887766',
            'role' => User::ROLE_TECHNICIAN,
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $tech->id,
            'name' => 'Bambang Pamungkas',
            'email' => 'bambang.baru@servisac.com',
        ]);

        // Admin cannot delete self
        $responseSelfDelete = $this->actingAs($admin)->delete('/admin/users/' . $admin->id);
        $responseSelfDelete->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Admin can delete other user
        $responseDelete = $this->actingAs($admin)->delete('/admin/users/' . $tech->id);
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $tech->id]);
    }

    /**
     * Test admin dapat memperbarui dan menghapus foto bukti servis.
     */
    public function test_admin_can_update_and_delete_service_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create();

        $file = \Illuminate\Http\UploadedFile::fake()->image('bukti_admin.jpg');
        $path = $file->store('order_photos', 'public');

        $photo = \App\Models\OrderPhoto::create([
            'order_id' => $order->id,
            'photo_url' => $path,
            'photo_type' => 'sebelum',
            'caption' => 'Foto Dari Lapangan',
        ]);

        // Admin Update Photo
        $responseUpdate = $this->actingAs($admin)->put('/admin/order/foto/' . $photo->id, [
            'photo_type' => 'sesudah',
            'caption' => 'Keterangan diperbarui oleh Admin',
        ]);
        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('order_photos', [
            'id' => $photo->id,
            'photo_type' => 'sesudah',
            'caption' => 'Keterangan diperbarui oleh Admin',
        ]);

        // Admin Delete Photo
        $responseDelete = $this->actingAs($admin)->delete('/admin/order/foto/' . $photo->id);
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('order_photos', [
            'id' => $photo->id,
        ]);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($path);
    }

    /**
     * Test penugasan menolak teknisi yang sudah punya tugas di tanggal & sesi yang sama.
     */
    public function test_assign_rejects_same_technician_same_date_and_time(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);

        Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'service_date' => '2026-11-29',
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        $order = Order::factory()->create(['status' => Order::STATUS_PESANAN_BARU, 'technician_id' => null]);

        $response = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/assign', [
            'technician_id' => $tech->id,
            'service_date' => '2026-11-29',
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_PESANAN_BARU]);
    }

    /**
     * Test jadwal teknisi menghitung pekerjaan aktif lintas tanggal (bukan hanya tanggal terpilih).
     */
    public function test_technician_schedule_counts_active_jobs_across_dates(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Agus Teknisi']);

        // Pekerjaan aktif pada tanggal BESOK (bukan tanggal yang sedang ditinjau).
        Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
            'service_date' => now()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/api/technician-schedule?date=' . now()->toDateString());

        $response->assertOk()->assertJsonPath(
            'technicians.0.task_count',
            1
        );
    }
}
