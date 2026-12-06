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
     * Test admin dapat mencari akun petugas, memakai tombol reset, dan tanggal memakai format hari Indonesia.
     */
    public function test_admin_can_search_users_and_dates_use_indonesian_locale(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Pengelola',
            'role' => User::ROLE_ADMIN,
        ]);

        User::factory()->create([
            'name' => 'Rahmat Hidayat',
            'email' => 'rahmat@servisac.com',
            'phone' => '081255556666',
            'role' => User::ROLE_TECHNICIAN,
        ]);

        User::factory()->create([
            'name' => 'Budi Teknisi',
            'email' => 'budi.unik@servisac.com',
            'phone' => '081277778888',
            'role' => User::ROLE_TECHNICIAN,
        ]);

        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Ikhlas']);

        // 1. Pencarian petugas menampilkan hasil cocok + tombol Reset
        $userSearchResponse = $this->actingAs($admin)->get('/admin/users?search=Rahmat');
        $userSearchResponse->assertStatus(200);
        $userSearchResponse->assertSee('Rahmat Hidayat');
        $userSearchResponse->assertDontSee('budi.unik@servisac.com');
        $userSearchResponse->assertSee('Reset');

        // 2. Pencarian masjid menampilkan tombol Reset
        $masjidSearchResponse = $this->actingAs($admin)->get('/admin/masjids?search=Ikhlas');
        $masjidSearchResponse->assertStatus(200);
        $masjidSearchResponse->assertSee('Masjid Al-Ikhlas');
        $masjidSearchResponse->assertSee('Reset');

        // 3. Locale Carbon menggunakan bahasa Indonesia
        $this->assertEquals('Jumat', \Carbon\Carbon::parse('2026-11-27')->translatedFormat('l'));
    }

    /**
     * Test admin dapat mengunggah, menampilkan di kuitansi admin & publik, lalu menghapus tanda tangan kuitansi.
     */
    public function test_admin_can_upload_update_and_delete_receipt_signature(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $order = Order::factory()->create([
            'status' => Order::STATUS_SELESAI,
            'payment_method' => 'transfer',
            'paid_at' => now(),
        ]);

        // Teknisi tidak boleh mengakses endpoint pengaturan tanda tangan (dialihkan oleh EnsureRole)
        $this->actingAs($tech)->post('/admin/receipt-signature', [
            'signer_name' => 'Ilegal',
        ])->assertRedirect('/teknisi');

        $this->actingAs($tech)->delete('/admin/receipt-signature')
            ->assertRedirect('/teknisi');

        // Admin mengunggah gambar TTD beserta jabatan & nama penanda tangan
        $file = \Illuminate\Http\UploadedFile::fake()->image('ttd.png', 200, 100);
        $uploadResponse = $this->actingAs($admin)->post('/admin/receipt-signature', [
            'signature' => $file,
            'signer_role' => 'Ketua Posyantek Bekasi',
            'signer_name' => 'H. Ahmad Fauzi',
        ]);
        $uploadResponse->assertRedirect();

        \Illuminate\Support\Facades\Storage::disk('public')->assertExists('receipt/signature.png');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists('receipt/settings.json');

        // Kuitansi admin menampilkan gambar TTD dan nama penanda tangan
        $adminReceipt = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt');
        $adminReceipt->assertStatus(200);
        $adminReceipt->assertSee('storage/receipt/signature.png');
        $adminReceipt->assertSee('Ketua Posyantek Bekasi');
        $adminReceipt->assertSee('H. Ahmad Fauzi');

        // Kuitansi publik untuk DKM juga ikut menampilkan TTD yang sama (tanpa tombol Upload Admin)
        auth()->logout();
        $publicReceipt = $this->get('/pesan/kuitansi/' . $order->order_number);
        $publicReceipt->assertStatus(200);
        $publicReceipt->assertSee('storage/receipt/signature.png');
        $publicReceipt->assertSee('Ketua Posyantek Bekasi');
        $publicReceipt->assertSee('H. Ahmad Fauzi');
        $publicReceipt->assertDontSee('Upload / Atur Tanda Tangan');

        // Admin menghapus gambar TTD dan kembali ke fallback Terverifikasi Lunas
        $deleteResponse = $this->actingAs($admin)->delete('/admin/receipt-signature');
        $deleteResponse->assertRedirect();

        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing('receipt/signature.png');

        $receiptAfterDelete = $this->actingAs($admin)->get('/admin/order/' . $order->id . '/receipt');
        $receiptAfterDelete->assertStatus(200);
        $receiptAfterDelete->assertDontSee('storage/receipt/signature.png');
        $receiptAfterDelete->assertSee('Terverifikasi Lunas');
    }

    /**
     * Test admin tidak bisa mengubah jadwal atau teknisi jika status pesanan sudah sedang dikerjakan.
     */
    public function test_admin_cannot_reschedule_order_once_technician_starts_working(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech1 = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Budi Teknisi']);
        $tech2 = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Andi Teknisi']);
        $originalDate = now()->addDay()->toDateString();
        $originalSlot = 'Pagi (08:30 - 11:30 WIB)';

        $order = Order::factory()->create([
            'status' => Order::STATUS_DIKERJAKAN,
            'technician_id' => $tech1->id,
            'service_date' => $originalDate,
            'service_time' => $originalSlot,
        ]);

        // Tab Berjalan tidak menampilkan tombol Ubah Jadwal dan menampilkan indikator sedang dikerjakan di lokasi
        $boardResponse = $this->actingAs($admin)->get('/admin?tab=berjalan');
        $boardResponse->assertStatus(200);
        $boardResponse->assertDontSee('Ubah Jadwal');
        $boardResponse->assertSee('Sedang Dikerjakan di Lokasi');

        // Permintaan POST ubah jadwal harus ditolak backend
        $rescheduleResponse = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/assign', [
            'technician_id' => $tech2->id,
            'service_date' => now()->addDays(3)->toDateString(),
            'service_time' => "Sore Ba'da Ashar (16:00 - 17:30 WIB)",
        ]);

        $rescheduleResponse->assertRedirect();
        $rescheduleResponse->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_DIKERJAKAN,
            'technician_id' => $tech1->id,
            'service_time' => $originalSlot,
        ]);
        $this->assertEquals($originalDate, $order->fresh()->service_date?->toDateString());
    }

    /**
     * Test meja operasional admin menampilkan hari dan tanggal kunjungan serta rincian item layanan terstruktur.
     */
    public function test_admin_operations_board_displays_service_date_and_structured_items(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Furqon Bekasi']);
        $serviceDate = now()->addDays(2)->startOfDay();
        $expectedDateLabel = $serviceDate->locale('id')->translatedFormat('l, d F Y');

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => $serviceDate->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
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

        $response = $this->actingAs($admin)->get('/admin?tab=pesanan_baru');

        $response->assertStatus(200);
        $response->assertSee($expectedDateLabel);
        $response->assertSee('6x 2 PK');
        $response->assertSee('Ruang: JAMAAH');
        $response->assertSee('2x 5 PK');
        $response->assertSee('Ruang: IMAM');
    }

    /**
     * Test admin dapat mencari pesanan pada setiap tab flow di meja operasional.
     */
    public function test_admin_can_search_orders_across_each_operations_board_tab(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $techAhmad = User::factory()->create(['name' => 'Teknisi Ahmad', 'role' => User::ROLE_TECHNICIAN]);
        $techBudi = User::factory()->create(['name' => 'Teknisi Budi', 'role' => User::ROLE_TECHNICIAN]);

        // 1. Tab Pesanan Baru
        $masjidBaruA = Masjid::factory()->create(['name' => 'Masjid Al-Ikhlas Baru']);
        $masjidBaruB = Masjid::factory()->create(['name' => 'Masjid An-Nur Baru']);
        Order::factory()->create([
            'masjid_id' => $masjidBaruA->id,
            'order_number' => 'ORD-BARU-101',
            'status' => Order::STATUS_PESANAN_BARU,
        ]);
        Order::factory()->create([
            'masjid_id' => $masjidBaruB->id,
            'order_number' => 'ORD-BARU-202',
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        $resBaru = $this->actingAs($admin)->get('/admin?tab=pesanan_baru&search=Al-Ikhlas');
        $resBaru->assertStatus(200);
        $resBaru->assertSee('Masjid Al-Ikhlas Baru');
        $resBaru->assertDontSee('Masjid An-Nur Baru');
        $resBaru->assertSee('Reset');
        $resBaru->assertSee('name="tab" value="pesanan_baru"', false);

        // 2. Tab Sedang Berjalan (cari berdasarkan nama teknisi)
        $masjidJalanA = Masjid::factory()->create(['name' => 'Masjid Istiqomah Berjalan']);
        $masjidJalanB = Masjid::factory()->create(['name' => 'Masjid Baiturrahman Berjalan']);
        Order::factory()->create([
            'masjid_id' => $masjidJalanA->id,
            'technician_id' => $techAhmad->id,
            'order_number' => 'ORD-JALAN-101',
            'status' => Order::STATUS_DIKERJAKAN,
        ]);
        Order::factory()->create([
            'masjid_id' => $masjidJalanB->id,
            'technician_id' => $techBudi->id,
            'order_number' => 'ORD-JALAN-202',
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $resJalan = $this->actingAs($admin)->get('/admin?tab=berjalan&search=Teknisi+Ahmad');
        $resJalan->assertStatus(200);
        $resJalan->assertSee('ORD-JALAN-101');
        $resJalan->assertDontSee('ORD-JALAN-202');

        // 3. Tab Verifikasi Bukti Foto (cari berdasarkan nomor order)
        $masjidVerifA = Masjid::factory()->create(['name' => 'Masjid Taqwa Verif']);
        $masjidVerifB = Masjid::factory()->create(['name' => 'Masjid Muhajirin Verif']);
        Order::factory()->create([
            'masjid_id' => $masjidVerifA->id,
            'technician_id' => $techAhmad->id,
            'order_number' => 'ORD-VERIF-777',
            'status' => Order::STATUS_MENUNGGU_VERIFIKASI,
        ]);
        Order::factory()->create([
            'masjid_id' => $masjidVerifB->id,
            'technician_id' => $techBudi->id,
            'order_number' => 'ORD-VERIF-888',
            'status' => Order::STATUS_PEKERJAAN_SELESAI,
        ]);

        $resVerif = $this->actingAs($admin)->get('/admin?tab=verifikasi_bukti&search=ORD-VERIF-777');
        $resVerif->assertStatus(200);
        $resVerif->assertSee('Masjid Taqwa Verif');
        $resVerif->assertDontSee('Masjid Muhajirin Verif');

        // 4. Tab Selesai & Lunas (cari berdasarkan ruangan item layanan)
        $masjidSelesaiA = Masjid::factory()->create(['name' => 'Masjid Al-Hidayah Lunas']);
        $masjidSelesaiB = Masjid::factory()->create(['name' => 'Masjid Darussalam Lunas']);
        $orderSelesaiA = Order::factory()->create([
            'masjid_id' => $masjidSelesaiA->id,
            'technician_id' => $techAhmad->id,
            'order_number' => 'ORD-LUNAS-101',
            'status' => Order::STATUS_SELESAI,
            'paid_at' => now(),
        ]);
        OrderServiceItem::create([
            'order_id' => $orderSelesaiA->id,
            'room_name' => 'Ruang Mihrab Khusus',
            'ac_type' => '2 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 2,
            'price_per_unit' => 75000,
            'subtotal' => 150000,
        ]);
        Order::factory()->create([
            'masjid_id' => $masjidSelesaiB->id,
            'technician_id' => $techBudi->id,
            'order_number' => 'ORD-LUNAS-202',
            'status' => Order::STATUS_SELESAI,
            'paid_at' => now()->subHour(),
        ]);

        $resSelesai = $this->actingAs($admin)->get('/admin?tab=selesai&search=Mihrab+Khusus');
        $resSelesai->assertStatus(200);
        $resSelesai->assertSee('Masjid Al-Hidayah Lunas');
        $resSelesai->assertDontSee('Masjid Darussalam Lunas');

        // 5. Hasil kosong menampilkan pesan pencarian tidak ditemukan
        $resEmpty = $this->actingAs($admin)->get('/admin?tab=selesai&search=TidakAdaSamaSekali999');
        $resEmpty->assertStatus(200);
        $resEmpty->assertSee('Tidak ditemukan pesanan untuk pencarian');
    }

    /**
     * Test admin dapat membatalkan pesanan dijadwalkan dengan alasan dan melepas jadwal teknisi.
     */
    public function test_admin_can_cancel_scheduled_order_with_reason(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create([
            'name' => 'Masjid Uji Batal Fiktif',
            'pic_phone' => '081900001111',
        ]);

        $order = Order::factory()->create([
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        // Dashboard menampilkan tombol Konfirmasi WA pada pesanan baru & dijadwalkan
        $this->actingAs($admin)->get('/admin?tab=berjalan')
            ->assertStatus(200)
            ->assertSee('Konfirmasi WA');

        $response = $this->actingAs($admin)->post('/admin/order/' . $order->id . '/cancel', [
            'reason' => 'Order fiktif nomor tidak aktif',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_BATAL,
            'technician_id' => null,
        ]);
        $this->assertStringContainsString('Order fiktif nomor tidak aktif', (string) $order->fresh()->additional_notes);
    }

    /**
     * Test admin dapat menghapus permanen order berstatus batal beserta masjid fiktifnya, namun ditolak untuk order aktif.
     */
    public function test_admin_can_permanently_delete_cancelled_order_and_orphan_fake_masjid_but_not_active_order(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $fakeMasjid = Masjid::factory()->create(['name' => 'Masjid Palsu Fiktif']);
        $cancelledOrder = Order::factory()->create([
            'masjid_id' => $fakeMasjid->id,
            'status' => Order::STATUS_BATAL,
        ]);

        $activeOrder = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        // Tidak boleh menghapus order yang masih aktif
        $rejectRes = $this->actingAs($admin)->delete('/admin/order/' . $activeOrder->id);
        $rejectRes->assertRedirect();
        $rejectRes->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $activeOrder->id]);

        // Order berstatus batal + masjid fiktif tanpa riwayat lain dapat dihapus permanen
        $deleteRes = $this->actingAs($admin)->delete('/admin/order/' . $cancelledOrder->id, [
            'delete_masjid' => '1',
        ]);
        $deleteRes->assertRedirect();
        $deleteRes->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $cancelledOrder->id]);
        $this->assertDatabaseMissing('masjids', ['id' => $fakeMasjid->id]);
    }

    /**
     * Test meja operasional admin menampilkan lencana kepercayaan otomatis dan perbedaan data pemesan.
     */
    public function test_admin_dashboard_displays_trust_badges_for_repeat_new_cancelled_and_mismatched_orders(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // 1. Masjid Langganan (2 riwayat selesai)
        $trustedMasjid = Masjid::factory()->create(['name' => 'Masjid Langganan Terpercaya']);
        Order::factory()->count(2)->create([
            'masjid_id' => $trustedMasjid->id,
            'status' => Order::STATUS_SELESAI,
            'paid_at' => now()->subDays(10),
        ]);
        Order::factory()->create([
            'masjid_id' => $trustedMasjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        // 2. Masjid Baru (belum pernah ada riwayat sebelumnya)
        $newMasjid = Masjid::factory()->create(['name' => 'Masjid Baru Pertama']);
        Order::factory()->create([
            'masjid_id' => $newMasjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        // 3. Masjid Pernah Batal (1 riwayat batal, 0 selesai)
        $cancelledHistoryMasjid = Masjid::factory()->create(['name' => 'Masjid Riwayat Batal']);
        Order::factory()->create([
            'masjid_id' => $cancelledHistoryMasjid->id,
            'status' => Order::STATUS_BATAL,
        ]);
        Order::factory()->create([
            'masjid_id' => $cancelledHistoryMasjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        // 4. Masjid punya riwayat selesai, tapi order terbaru memiliki data pemesan berbeda
        $mismatchedMasjid = Masjid::factory()->create(['name' => 'Masjid Data Berbeda']);
        Order::factory()->create([
            'masjid_id' => $mismatchedMasjid->id,
            'status' => Order::STATUS_SELESAI,
            'paid_at' => now()->subDays(5),
        ]);
        Order::factory()->create([
            'masjid_id' => $mismatchedMasjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'additional_notes' => '[Catatan pemesan: WA input: 085784561920]',
        ]);

        $response = $this->actingAs($admin)->get('/admin?tab=pesanan_baru');

        $response->assertStatus(200);
        $response->assertSee('Masjid Langganan (2x)');
        $response->assertSee('Masjid Baru • Perlu Cek');
        $response->assertSee('Pernah Batal (1x) • Cek WA');
        $response->assertSee('Data Berbeda • Cek WA');
        $response->assertSee('[Catatan pemesan: WA input: 085784561920]');
    }

    /**
     * Test modal penugasan teknisi menyimpan tanggal DKM persis tanpa pergeseran zona waktu dan mendukung semua opsi sesi jam.
     */
    public function test_admin_assign_modal_preserves_exact_dkm_service_date_and_time(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create([
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => '2026-12-10',
            'service_time' => 'Kapan Saja / Fleksibel',
        ]);

        // Serialisasi array/JSON tidak boleh bergeser 1 hari akibat UTC-7
        $this->assertSame('2026-12-10', $order->fresh()->toArray()['service_date']);

        $response = $this->actingAs($admin)->get('/admin?tab=pesanan_baru');

        $response->assertStatus(200);
        $response->assertSee('2026-12-10', false);
        $response->assertDontSee('2026-12-09T17:00:00', false);
        $response->assertSee('-- Pilih Sesi Jam Pasti --');
        $response->assertSee('DKM memilih waktu fleksibel');
        $response->assertDontSee('<option value="Kapan Saja / Fleksibel">', false);
        $response->assertSee('Jadwal Kunjungan Pilihan DKM');
    }
}
