<?php

namespace Tests\Feature;

use App\Models\AcUnit;
use App\Models\Masjid;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\OrderSparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Snapshots\MatchesSnapshots;
use Tests\TestCase;

/**
 * Snapshot satu per aksi (route/controller action) untuk seluruh aplikasi.
 * Setiap aksi menghasilkan berkas snapshot HTML/JSON/teks di tests/snapshots.
 * Perbarui snapshot dengan: $env:UPDATE_SNAPSHOTS='true'; php artisan test --filter=ActionSnapshotTest
 */
class ActionSnapshotTest extends TestCase
{
    use MatchesSnapshots;
    use RefreshDatabase;

    private User $admin;

    private User $tech;

    private Masjid $masjid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 12, 0, 0));

        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@test.com',
            'phone' => '081234567890',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);

        $this->tech = User::create([
            'name' => 'Teknisi Uji',
            'email' => 'tech@test.com',
            'phone' => '081298765432',
            'role' => User::ROLE_TECHNICIAN,
            'password' => bcrypt('password'),
        ]);

        $this->masjid = Masjid::create([
            'name' => 'Masjid Al Uji',
            'address' => 'Jl. Uji No. 1, Jakarta',
            'pic_name' => 'Bapak Uji',
            'pic_phone' => '081234509876',
        ]);

        AcUnit::create([
            'masjid_id' => $this->masjid->id,
            'room_name' => 'Ruang Utama',
            'ac_type' => '1 PK',
            'brand' => 'Panasonic',
            'quantity' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'SO-20261128-'.str_pad((string) (Order::count() + 1), 6, '0', STR_PAD_LEFT),
            'masjid_id' => $this->masjid->id,
            'technician_id' => null,
            'status' => Order::STATUS_PESANAN_BARU,
            'service_date' => '2026-11-29',
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
            'ac_count' => 1,
            'base_amount' => 65000,
            'additional_amount' => 0,
            'dkm_complaint' => 'Cuci Rutin',
        ], $overrides));
    }

    private function normalizeHtml(string $html): string
    {
        $html = preg_replace('/(<input[^>]*name="_token"[^>]*value=")[^"]*(")/', '$1TOKEN$2', $html);
        $html = preg_replace('/(<meta name="csrf-token" content=")[^"]*(")/', '$1TOKEN$2', $html);
        // Signed URL punya expires+signature yang berubah tiap waktu kunci, bukan bagian yang diuji di sini.
        $html = preg_replace('/((?:expires|signature)=)[^&"\s]*/', '$1REDACTED', $html);

        return $html;
    }

    private function normalizeText(string $text): string
    {
        return preg_replace('/SO-(\d{8})-[A-Z0-9]{6}/', 'SO-$1-RANDOM', $text);
    }

    private function snapHtml($response, string $name): void
    {
        $response->assertOk();
        $this->assertMatchesHtmlSnapshot($this->normalizeHtml($response->getContent()), $name);
    }

    private function snapJson($response, string $name): void
    {
        $response->assertOk();
        $this->assertMatchesJsonSnapshot($response->json(), $name);
    }

    private function snapRedirect($response, string $name): void
    {
        $response->assertStatus(302);
        $location = $this->normalizeText((string) $response->headers->get('Location'));
        $this->assertMatchesTextSnapshot('302 '.$location, $name);
    }

    // ===================== PUBLIC ORDER =====================

    public function test_snapshot_home(): void
    {
        $this->snapHtml($this->get('/'), 'public_home');
    }

    public function test_snapshot_order_create(): void
    {
        $this->snapHtml($this->get('/pesan'), 'public_order_create');
    }

    public function test_snapshot_masjid_autocomplete(): void
    {
        $this->snapJson($this->get('/api/masjid-autocomplete?q=Masjid'), 'public_masjid_autocomplete');
    }

    public function test_snapshot_order_store(): void
    {
        $response = $this->post('/pesan', [
            'is_new_masjid' => '1',
            'new_masjid_name' => 'Masjid Baru Uji',
            'address' => 'Jl. Baru No. 2',
            'pic_name' => 'Bapak Baru',
            'pic_phone' => '081284561920',
            'service_items' => [
                ['ac_type' => '1 PK', 'service_category' => 'Cuci Rutin', 'room_name' => 'Shaf Depan', 'quantity' => 2],
            ],
        ]);
        $this->snapRedirect($response, 'public_order_store');
    }

    public function test_snapshot_order_track(): void
    {
        $order = $this->makeOrder();
        $response = $this->get('/pesan/lacak?order_number='.$order->order_number.'&contact=081234509876');
        $this->snapRedirect($response, 'public_order_track');
    }

    public function test_snapshot_order_status(): void
    {
        $order = $this->makeOrder();
        $this->snapHtml($this->get('/pesan/status/'.$order->order_number), 'public_order_status');
    }

    public function test_snapshot_order_success(): void
    {
        $order = $this->makeOrder();
        $this->snapHtml($this->get('/pesan/sukses/'.$order->order_number), 'public_order_success');
    }

    public function test_snapshot_public_receipt(): void
    {
        $order = $this->makeOrder(['status' => Order::STATUS_SELESAI, 'paid_at' => now()]);
        // Admin yang login boleh membuka kuitansi tanpa signed URL.
        $this->snapHtml($this->actingAs($this->admin)->get('/pesan/kuitansi/'.$order->order_number), 'public_receipt');
    }

    public function test_snapshot_whatsapp_redirect(): void
    {
        $order = $this->makeOrder();
        $response = $this->get('/pesan/whatsapp/'.$order->order_number.'?contact=081234509876');
        $this->snapRedirect($response, 'public_whatsapp_redirect');
    }

    // ===================== AUTH =====================

    public function test_snapshot_login(): void
    {
        $this->snapHtml($this->get('/login'), 'auth_login');
    }

    public function test_snapshot_login_post(): void
    {
        $response = $this->post('/login', ['login' => 'admin@test.com', 'password' => 'password']);
        $this->snapRedirect($response, 'auth_login_post');
    }

    public function test_snapshot_logout(): void
    {
        $response = $this->actingAs($this->admin)->post('/logout');
        $this->snapRedirect($response, 'auth_logout');
    }

    // ===================== ADMIN =====================

    public function test_snapshot_admin_dashboard(): void
    {
        $this->makeOrder();
        $this->snapHtml($this->actingAs($this->admin)->get('/admin'), 'admin_dashboard');
    }

    public function test_snapshot_admin_technician_schedule(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIJADWALKAN]);
        $this->snapJson($this->actingAs($this->admin)->get('/admin/api/technician-schedule'), 'admin_technician_schedule');
    }

    public function test_snapshot_admin_assign(): void
    {
        $order = $this->makeOrder();
        $response = $this->actingAs($this->admin)->post('/admin/order/'.$order->id.'/assign', [
            'technician_id' => $this->tech->id,
            'service_date' => '2026-11-29',
            'service_time' => 'Pagi (08:30 - 11:30 WIB)',
        ]);
        $this->snapRedirect($response, 'admin_assign');
    }

    public function test_snapshot_admin_pay(): void
    {
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_BAYAR]);
        $response = $this->actingAs($this->admin)->post('/admin/order/'.$order->id.'/pay', [
            'payment_method' => 'transfer',
            'password' => 'password',
        ]);
        $this->snapRedirect($response, 'admin_pay');
    }

    public function test_snapshot_admin_cancel(): void
    {
        $order = $this->makeOrder();
        $response = $this->actingAs($this->admin)->post('/admin/order/'.$order->id.'/cancel');
        $this->snapRedirect($response, 'admin_cancel');
    }

    public function test_snapshot_admin_receipt(): void
    {
        $order = $this->makeOrder(['status' => Order::STATUS_MENUNGGU_BAYAR]);
        $this->snapHtml($this->actingAs($this->admin)->get('/admin/order/'.$order->id.'/receipt'), 'admin_receipt');
    }

    public function test_snapshot_admin_masjids_index(): void
    {
        $this->snapHtml($this->actingAs($this->admin)->get('/admin/masjids'), 'admin_masjids_index');
    }

    public function test_snapshot_admin_masjids_store(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/masjids', [
            'name' => 'Masjid DKM Uji',
            'address' => 'Jl. DKM No. 3',
            'pic_name' => 'Pak DKM',
            'pic_phone' => '081234567891',
        ]);
        $this->snapRedirect($response, 'admin_masjids_store');
    }

    public function test_snapshot_admin_masjids_show(): void
    {
        $this->snapHtml($this->actingAs($this->admin)->get('/admin/masjids/'.$this->masjid->id), 'admin_masjids_show');
    }

    public function test_snapshot_admin_masjids_update(): void
    {
        $response = $this->actingAs($this->admin)->put('/admin/masjids/'.$this->masjid->id, [
            'name' => 'Masjid Al Uji (Diperbarui)',
            'address' => 'Jl. Uji No. 1',
            'pic_name' => 'Bapak Uji',
            'pic_phone' => '081234509876',
        ]);
        $this->snapRedirect($response, 'admin_masjids_update');
    }

    public function test_snapshot_admin_masjids_destroy(): void
    {
        $masjid = $this->makeOrder()->masjid;
        $response = $this->actingAs($this->admin)->delete('/admin/masjids/'.$masjid->id);
        $this->snapRedirect($response, 'admin_masjids_destroy');
    }

    public function test_snapshot_admin_ac_store(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/masjids/'.$this->masjid->id.'/ac', [
            'room_name' => 'Lantai 2',
            'ac_type' => '2 PK',
            'brand' => 'Daikin',
            'quantity' => 1,
        ]);
        $this->snapRedirect($response, 'admin_ac_store');
    }

    public function test_snapshot_admin_ac_update(): void
    {
        $unit = $this->masjid->acUnits()->first();
        $response = $this->actingAs($this->admin)->put('/admin/ac/'.$unit->id, [
            'room_name' => 'Ruang Utama',
            'ac_type' => '1.5 PK',
            'brand' => 'Panasonic',
            'quantity' => 3,
        ]);
        $this->snapRedirect($response, 'admin_ac_update');
    }

    public function test_snapshot_admin_ac_destroy(): void
    {
        $unit = $this->masjid->acUnits()->first();
        $response = $this->actingAs($this->admin)->delete('/admin/ac/'.$unit->id);
        $this->snapRedirect($response, 'admin_ac_destroy');
    }

    public function test_snapshot_admin_users_index(): void
    {
        $this->snapHtml($this->actingAs($this->admin)->get('/admin/users'), 'admin_users_index');
    }

    public function test_snapshot_admin_users_store(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Petugas Baru',
            'email' => 'baru@test.com',
            'phone' => '081200000000',
            'role' => 'technician',
            'password' => 'password123',
        ]);
        $this->snapRedirect($response, 'admin_users_store');
    }

    public function test_snapshot_admin_users_update(): void
    {
        $response = $this->actingAs($this->admin)->put('/admin/users/'.$this->tech->id, [
            'name' => 'Teknisi Uji (Diperbarui)',
            'email' => 'tech@test.com',
            'phone' => '081298765432',
            'role' => 'technician',
            'password' => '',
        ]);
        $this->snapRedirect($response, 'admin_users_update');
    }

    public function test_snapshot_admin_users_destroy(): void
    {
        $user = User::create([
            'name' => 'Hapus Saya',
            'email' => 'hapus@test.com',
            'phone' => '081200000001',
            'role' => User::ROLE_TECHNICIAN,
            'password' => bcrypt('password'),
        ]);
        $response = $this->actingAs($this->admin)->delete('/admin/users/'.$user->id);
        $this->snapRedirect($response, 'admin_users_destroy');
    }

    public function test_snapshot_admin_photo_update(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $photo = OrderPhoto::create(['order_id' => $order->id, 'photo_url' => 'x.jpg', 'photo_type' => 'sebelum', 'caption' => 'Awal']);
        $response = $this->actingAs($this->admin)->put('/admin/order/foto/'.$photo->id, [
            'photo_type' => 'sesudah',
            'caption' => 'Update',
            'photo' => UploadedFile::fake()->image('u.jpg'),
        ]);
        $this->snapRedirect($response, 'admin_photo_update');
    }

    public function test_snapshot_admin_photo_destroy(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $photo = OrderPhoto::create(['order_id' => $order->id, 'photo_url' => 'x.jpg', 'photo_type' => 'sebelum']);
        $response = $this->actingAs($this->admin)->delete('/admin/order/foto/'.$photo->id);
        $this->snapRedirect($response, 'admin_photo_destroy');
    }

    public function test_snapshot_admin_demo_toggle(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/demo-mode', ['enabled' => '0']);
        $this->snapRedirect($response, 'admin_demo_toggle');
    }

    // ===================== TECHNICIAN =====================

    public function test_snapshot_technician_index(): void
    {
        $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIJADWALKAN]);
        $this->snapHtml($this->actingAs($this->tech)->get('/teknisi'), 'technician_index');
    }

    public function test_snapshot_technician_show(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIJADWALKAN]);
        $this->snapHtml($this->actingAs($this->tech)->get('/teknisi/order/'.$order->id), 'technician_show');
    }

    public function test_snapshot_technician_start(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIJADWALKAN]);
        $this->snapRedirect($this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/mulai'), 'technician_start');
    }

    public function test_snapshot_technician_revert(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $this->snapRedirect($this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/batal-mulai'), 'technician_revert');
    }

    public function test_snapshot_technician_photo_upload(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $response = $this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/foto', [
            'photo' => UploadedFile::fake()->image('p.jpg'),
            'photo_type' => 'sebelum',
        ]);
        $this->snapRedirect($response, 'technician_photo_upload');
    }

    public function test_snapshot_technician_photo_update(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $photo = OrderPhoto::create(['order_id' => $order->id, 'photo_url' => 'x.jpg', 'photo_type' => 'sebelum']);
        $response = $this->actingAs($this->tech)->put('/teknisi/order/foto/'.$photo->id, [
            'photo_type' => 'sesudah',
            'caption' => 'Update',
            'photo' => UploadedFile::fake()->image('u.jpg'),
        ]);
        $this->snapRedirect($response, 'technician_photo_update');
    }

    public function test_snapshot_technician_photo_destroy(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $photo = OrderPhoto::create(['order_id' => $order->id, 'photo_url' => 'x.jpg', 'photo_type' => 'sebelum']);
        $this->snapRedirect($this->actingAs($this->tech)->delete('/teknisi/order/foto/'.$photo->id), 'technician_photo_destroy');
    }

    public function test_snapshot_technician_sparepart_add(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $response = $this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/sparepart', [
            'item_name' => 'Kapasitor',
            'quantity' => 2,
            'price' => 25000,
        ]);
        $this->snapRedirect($response, 'technician_sparepart_add');
    }

    public function test_snapshot_technician_sparepart_update(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $sp = OrderSparepart::create(['order_id' => $order->id, 'item_name' => 'Kapasitor', 'quantity' => 1, 'price' => 25000, 'subtotal' => 25000]);
        $response = $this->actingAs($this->tech)->put('/teknisi/order/sparepart/'.$sp->id, [
            'item_name' => 'Kapasitor 2',
            'quantity' => 3,
            'price' => 30000,
        ]);
        $this->snapRedirect($response, 'technician_sparepart_update');
    }

    public function test_snapshot_technician_sparepart_item_destroy(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $sp = OrderSparepart::create(['order_id' => $order->id, 'item_name' => 'Kapasitor', 'quantity' => 1, 'price' => 25000, 'subtotal' => 25000]);
        $this->snapRedirect($this->actingAs($this->tech)->delete('/teknisi/order/sparepart/'.$sp->id), 'technician_sparepart_item_destroy');
    }

    public function test_snapshot_technician_sparepart_destroy(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        OrderSparepart::create(['order_id' => $order->id, 'item_name' => 'Kapasitor', 'quantity' => 1, 'price' => 25000, 'subtotal' => 25000]);
        $this->snapRedirect($this->actingAs($this->tech)->delete('/teknisi/order/'.$order->id.'/sparepart'), 'technician_sparepart_destroy');
    }

    public function test_snapshot_technician_ac_store(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $response = $this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/ac', [
            'room_name' => 'Ruang Baru',
            'ac_type' => '1 PK',
            'brand' => 'LG',
            'quantity' => 1,
        ]);
        $this->snapRedirect($response, 'technician_ac_store');
    }

    public function test_snapshot_technician_ac_update(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $unit = AcUnit::create(['masjid_id' => $this->masjid->id, 'room_name' => 'Ruang', 'ac_type' => '1 PK', 'quantity' => 1]);
        $response = $this->actingAs($this->tech)->put('/teknisi/order/'.$order->id.'/ac/'.$unit->id, [
            'room_name' => 'Ruang Uji',
            'ac_type' => '2 PK',
            'brand' => 'LG',
            'quantity' => 2,
        ]);
        $this->snapRedirect($response, 'technician_ac_update');
    }

    public function test_snapshot_technician_ac_destroy(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        $unit = AcUnit::create(['masjid_id' => $this->masjid->id, 'room_name' => 'Ruang', 'ac_type' => '1 PK', 'quantity' => 1]);
        $this->snapRedirect($this->actingAs($this->tech)->delete('/teknisi/order/'.$order->id.'/ac/'.$unit->id), 'technician_ac_destroy');
    }

    public function test_snapshot_technician_complete(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_DIKERJAKAN]);
        OrderPhoto::create(['order_id' => $order->id, 'photo_url' => 'x.jpg', 'photo_type' => 'sebelum']);
        $this->snapRedirect($this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/selesai'), 'technician_complete');
    }

    public function test_snapshot_technician_payment_view(): void
    {
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_MENUNGGU_BAYAR]);
        $this->snapHtml($this->actingAs($this->tech)->get('/teknisi/order/'.$order->id.'/pembayaran'), 'technician_payment_view');
    }

    public function test_snapshot_technician_report_payment(): void
    {
        Storage::fake('public');
        $order = $this->makeOrder(['technician_id' => $this->tech->id, 'status' => Order::STATUS_MENUNGGU_BAYAR]);
        $response = $this->actingAs($this->tech)->post('/teknisi/order/'.$order->id.'/lapor-bayar', [
            'payment_method' => 'transfer',
            'payment_proof' => UploadedFile::fake()->image('b.jpg'),
        ]);
        $this->snapRedirect($response, 'technician_report_payment');
    }
}
