<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Masjid;
use App\Models\Order;
use App\Models\OrderServiceItem;
use App\Models\User;
use App\Services\AcPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test aktivitas teknisi di lokasi (pesanan dan unit AC master) tercatat ke tabel activity_logs.
     */
    public function test_technician_order_and_master_ac_actions_are_recorded_in_activity_logs(): void
    {
        Storage::fake('public');

        $tech = User::factory()->create([
            'role' => User::ROLE_TECHNICIAN,
            'name' => 'Rifa Khoirul Syarif',
        ]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Falah']);

        $rate2Pk = AcPricingService::getRate('Cuci Rutin', '2 PK');
        $order = Order::factory()->create([
            'order_number' => 'SO-20261205-001',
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

        // 1. Mulai pekerjaan
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/mulai')->assertRedirect();

        // 2. Sesuaikan item layanan (2 PK -> 1 PK)
        $this->actingAs($tech)->put('/teknisi/order/service-item/'.$item->id, [
            'room_name' => 'Ruang Utama',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 4,
        ])->assertRedirect();

        $serviceLog = ActivityLog::where('action', 'service_item.updated')->firstOrFail();
        $this->assertSame(ActivityLog::CATEGORY_SERVICE, $serviceLog->category);
        $this->assertSame($order->id, $serviceLog->order_id);
        $this->assertSame('Rifa Khoirul Syarif', $serviceLog->actor_name);
        $this->assertStringContainsString('4x 2 PK', (string) ($serviceLog->meta['before'] ?? ''));
        $this->assertStringContainsString('4x 1 PK', (string) ($serviceLog->meta['after'] ?? ''));

        // 3. Tambah suku cadang
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/sparepart', [
            'item_name' => 'Kapasitor 25 uF',
            'quantity' => 1,
            'price' => 100000,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'category' => ActivityLog::CATEGORY_SPAREPART,
            'action' => 'sparepart.created',
        ]);

        // 4. Unggah foto sebelum & sesudah lalu selesaikan pekerjaan + unggah bukti bayar
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/foto', [
            'photo_type' => 'sebelum',
            'photo' => UploadedFile::fake()->image('sebelum.jpg'),
        ])->assertRedirect();
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/foto', [
            'photo_type' => 'sesudah',
            'photo' => UploadedFile::fake()->image('sesudah.jpg'),
        ])->assertRedirect();

        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/selesai')->assertRedirect();
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/lapor-bayar', [
            'payment_method' => 'transfer',
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'category' => ActivityLog::CATEGORY_STATUS,
            'action' => 'order.completed',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'category' => ActivityLog::CATEGORY_PAYMENT,
            'action' => 'payment.proof_uploaded',
        ]);

        // 5. Tambah unit AC master oleh teknisi tercatat sebagai Data Master (order_id null)
        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/ac', [
            'room_name' => 'Ruang Imam',
            'ac_type' => '1 PK',
            'brand' => 'Daikin',
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'order_id' => null,
            'category' => ActivityLog::CATEGORY_MASTER,
            'action' => 'ac_unit.created',
            'subject_label' => 'Master Unit AC • Masjid Al-Falah',
        ]);
    }

    /**
     * Test aktivitas Admin (pesanan, tanda tangan kuitansi, master masjid, akun petugas) tercatat aman tanpa membocorkan password.
     */
    public function test_admin_order_and_master_data_actions_are_recorded_without_leaking_passwords(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Syarif']);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN, 'name' => 'Teknisi Budi']);
        $masjid = Masjid::factory()->create(['name' => 'Musholla Al-Ikhlas']);

        $order = Order::factory()->create([
            'order_number' => 'SO-20261205-002',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => now()->addDay()->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);

        $cancelledOrder = Order::factory()->create([
            'order_number' => 'SO-20261205-003',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        // Penugasan & verifikasi pembayaran
        $this->actingAs($admin)->post('/admin/order/'.$order->id.'/assign', [
            'technician_id' => $tech->id,
            'service_date' => now()->addDay()->toDateString(),
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ])->assertRedirect();

        $order->update(['status' => Order::STATUS_MENUNGGU_VERIFIKASI]);
        $this->actingAs($admin)->post('/admin/order/'.$order->id.'/pay', [
            'payment_method' => 'qris',
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'category' => ActivityLog::CATEGORY_STATUS,
            'action' => 'order.assigned',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'category' => ActivityLog::CATEGORY_PAYMENT,
            'action' => 'payment.confirmed',
        ]);

        // Pembatalan dan penghapusan permanen order tetap menyimpan log order_number
        $this->actingAs($admin)->post('/admin/order/'.$cancelledOrder->id.'/cancel', [
            'reason' => 'Order fiktif',
        ])->assertRedirect();
        $this->actingAs($admin)->delete('/admin/order/'.$cancelledOrder->id)->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'order_number' => 'SO-20261205-003',
            'action' => 'order.deleted',
        ]);

        // Tanda tangan kuitansi
        $this->actingAs($admin)->post('/admin/receipt-signature', [
            'signature' => UploadedFile::fake()->image('ttd.png', 200, 80),
            'signer_role' => 'Pengelola Servis AC',
            'signer_name' => 'Syarif',
        ])->assertRedirect();

        // Master Masjid CRUD
        $this->actingAs($admin)->post('/admin/masjids', [
            'name' => 'Masjid At-Taqwa',
            'address' => 'Jl. Merdeka No. 10',
            'pic_name' => 'Pak Hasan',
            'pic_phone' => '081211223344',
        ])->assertRedirect();

        $newMasjid = Masjid::where('name', 'Masjid At-Taqwa')->firstOrFail();
        $this->actingAs($admin)->put('/admin/masjids/'.$newMasjid->id, [
            'name' => 'Masjid At-Taqwa',
            'address' => 'Jl. Merdeka No. 99',
            'pic_name' => 'Pak Hasan',
            'pic_phone' => '081211223344',
        ])->assertRedirect();
        $this->actingAs($admin)->delete('/admin/masjids/'.$newMasjid->id)->assertRedirect();

        // Master User CRUD — pastikan password mentah tidak pernah tercatat ke log
        $secretPass = 'RahasiaSuperAman99!';
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@herlink.test',
            'phone' => '081299001122',
            'role' => User::ROLE_TECHNICIAN,
            'password' => $secretPass,
        ])->assertRedirect();

        $createdTech = User::where('email', 'ahmad@herlink.test')->firstOrFail();
        $newSecretPass = 'GantiPasswordBaru88!';
        $this->actingAs($admin)->put('/admin/users/'.$createdTech->id, [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@herlink.test',
            'phone' => '081299001122',
            'role' => User::ROLE_TECHNICIAN,
            'password' => $newSecretPass,
        ])->assertRedirect();

        foreach (ActivityLog::all() as $log) {
            $serialized = json_encode($log->toArray());
            $this->assertStringNotContainsString($secretPass, (string) $serialized);
            $this->assertStringNotContainsString($newSecretPass, (string) $serialized);
        }

        // Guard akses halaman Log Aktivitas
        auth()->logout();
        $this->get('/admin/activity-logs')->assertRedirect('/login');
        $this->actingAs($tech)->get('/admin/activity-logs')->assertRedirect('/teknisi');

        // Halaman Log Aktivitas Admin + filter Data Master & pencarian
        $page = $this->actingAs($admin)->get('/admin/activity-logs');
        $page->assertStatus(200);
        $page->assertSee('Log Aktivitas Operasional');
        $page->assertSee('Data Master');

        $masterFiltered = $this->actingAs($admin)->get('/admin/activity-logs?category=master&search=Ahmad');
        $masterFiltered->assertStatus(200);
        $masterFiltered->assertSee('Ahmad Fauzi');
        $masterFiltered->assertDontSee('SO-20261205-002');
    }

    /**
     * Test aksi autentikasi dan status pengerjaan teknisi masuk ke activity_logs (bukan activity_log Spatie).
     */
    public function test_auth_and_work_status_actions_are_recorded_in_activity_logs(): void
    {
        $tech = User::factory()->create([
            'role' => User::ROLE_TECHNICIAN,
            'email' => 'tech@herlink.test',
            'password' => bcrypt('password'),
        ]);
        $order = Order::factory()->create([
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $this->post('/login', ['login' => 'tech@herlink.test', 'password' => 'salah'])
            ->assertSessionHasErrors('login');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_failed']);

        $this->post('/login', ['login' => 'tech@herlink.test', 'password' => 'password'])
            ->assertRedirect('/teknisi');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login',
            'actor_name' => $tech->name,
            'category' => ActivityLog::CATEGORY_AUTH,
        ]);

        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/mulai')->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'action' => 'order.work_started',
            'category' => ActivityLog::CATEGORY_STATUS,
        ]);

        $this->actingAs($tech)->post('/teknisi/order/'.$order->id.'/batal-mulai')->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'order_id' => $order->id,
            'action' => 'order.work_reverted',
        ]);

        $this->actingAs($tech)->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout']);

        $this->assertSame(0, DB::table('activity_log')->count());
    }

    /**
     * Test navbar Admin menampilkan 4 tab ringkas dan dashboard menampilkan tombol Riwayat per pesanan.
     */
    public function test_admin_header_displays_four_tabs_and_dashboard_shows_order_history_trigger(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Baitussalam']);
        $order = Order::factory()->create([
            'order_number' => 'SO-20261205-010',
            'masjid_id' => $masjid->id,
            'status' => Order::STATUS_PESANAN_BARU,
        ]);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_SERVICE,
            action: 'service_item.updated',
            title: 'Penyesuaian PK AC di lokasi',
            order: $order,
            actor: $admin,
        );

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Operasional');
        $response->assertSee('Data Masjid & AC');
        $response->assertSee('Petugas');
        $response->assertSee('Log Aktivitas');
        $response->assertSee('Riwayat Pesanan');
        $response->assertSee('Riwayat Perubahan Pesanan');
        $response->assertSee('Penyesuaian PK AC di lokasi');
    }

    /**
     * Test klik nomor pesanan di Log Aktivitas langsung mengarah ke tab status pesanan yang sesuai (atau label Dihapus jika order sudah dihapus).
     */
    public function test_activity_log_order_number_links_directly_to_matching_admin_dashboard_tab(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tech = User::factory()->create(['role' => User::ROLE_TECHNICIAN]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Darussalam']);

        $scheduledOrder = Order::factory()->create([
            'order_number' => 'SO-20261202-004',
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_DIJADWALKAN,
        ]);

        $completedOrder = Order::factory()->create([
            'order_number' => 'SO-20261202-005',
            'masjid_id' => $masjid->id,
            'technician_id' => $tech->id,
            'status' => Order::STATUS_SELESAI,
            'paid_at' => now(),
        ]);

        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.assigned',
            title: 'Menugaskan teknisi & menetapkan jadwal kunjungan',
            order: $scheduledOrder,
            actor: $admin,
        );

        ActivityLog::record(
            category: ActivityLog::CATEGORY_PAYMENT,
            action: 'payment.confirmed',
            title: 'Memverifikasi pembayaran LUNAS',
            order: $completedOrder,
            actor: $admin,
        );

        ActivityLog::record(
            category: ActivityLog::CATEGORY_STATUS,
            action: 'order.deleted',
            title: 'Menghapus permanen pesanan dibatalkan / fiktif',
            subjectLabel: 'Masjid Darussalam',
            actor: $admin,
            orderNumberOverride: 'SO-20261202-099',
        );

        $logsPage = $this->actingAs($admin)->get('/admin/activity-logs');
        $logsPage->assertStatus(200);
        $logsPage->assertSee(route('admin.dashboard', ['tab' => 'berjalan', 'search' => 'SO-20261202-004']));
        $logsPage->assertSee(route('admin.dashboard', ['tab' => 'selesai', 'search' => 'SO-20261202-005']));
        $logsPage->assertSee('SO-20261202-099 (Dihapus)');

        // Pastikan tautan tab yang dituju benar-benar menampilkan pesanan terkait
        $targetRes = $this->actingAs($admin)->get(route('admin.dashboard', [
            'tab' => $scheduledOrder->adminDashboardTab(),
            'search' => $scheduledOrder->order_number,
        ]));
        $targetRes->assertStatus(200);
        $targetRes->assertSee('SO-20261202-004');
        $targetRes->assertSee('Masjid Darussalam');
    }
}
