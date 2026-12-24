<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test login screen can be rendered.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('Kembali ke Formulir Pemesanan');
        $response->assertSee('Masuk Sekarang');
        $response->assertSee('autocomplete="username"', false);
        $response->assertSee('autocomplete="current-password"', false);
    }

    /**
     * Test admin can login and is redirected to admin dashboard.
     */
    public function test_admin_can_login_and_redirect_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin_test@servisac.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'login' => 'admin_test@servisac.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect('/admin');
    }

    /**
     * Test technician can login and is redirected to technician dashboard.
     */
    public function test_technician_can_login_and_redirect_to_technician_dashboard(): void
    {
        $tech = User::factory()->create([
            'email' => 'tech_test@servisac.com',
            'phone' => '081299998888',
            'role' => User::ROLE_TECHNICIAN,
            'password' => bcrypt('password123'),
        ]);

        // Login via nomor telepon
        $response = $this->post('/login', [
            'login' => '081299998888',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($tech);
        $response->assertRedirect('/teknisi');
    }

    /**
     * Test user cannot login with incorrect password.
     */
    public function test_user_cannot_login_with_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'wrong_pass@servisac.com',
            'password' => bcrypt('correct_password'),
        ]);

        $response = $this->post('/login', [
            'login' => 'wrong_pass@servisac.com',
            'password' => 'invalid_password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    /**
     * Test unauthenticated user is redirected to login.
     */
    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $responseAdmin = $this->get('/admin');
        $responseAdmin->assertRedirect('/login');

        $responseTech = $this->get('/teknisi');
        $responseTech->assertRedirect('/login');
    }

    /**
     * Test technician cannot access admin dashboard.
     */
    public function test_technician_cannot_access_admin_dashboard(): void
    {
        $tech = User::factory()->create([
            'role' => User::ROLE_TECHNICIAN,
        ]);

        $response = $this->actingAs($tech)->get('/admin');

        $response->assertRedirect('/teknisi');
    }

    /**
     * Test authenticated user can logout.
     */
    public function test_user_can_logout(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $dashboard = $this->actingAs($user)->get('/admin');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('id="logout-confirm-dialog"', false);
        $dashboard->assertSee('Keluar dari Akun?');
        $dashboard->assertSee('Ya, Keluar');
        $dashboard->assertSee('data-open-logout-dialog', false);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');

        $guestPage = $this->get('/pesan');
        $guestPage->assertStatus(200);
        $guestPage->assertDontSee('id="logout-confirm-dialog"', false);
    }

    /**
     * Test login mengabaikan intended URL milik peran lain agar tidak muncul notifikasi error merah.
     */
    public function test_login_ignores_cross_role_intended_url_and_shows_success_notification(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin_cross@servisac.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password123'),
        ]);

        $tech = User::factory()->create([
            'email' => 'tech_cross@servisac.com',
            'role' => User::ROLE_TECHNICIAN,
            'password' => bcrypt('password123'),
        ]);

        // 1. Buka /admin tanpa login lalu login sebagai Teknisi -> langsung ke /teknisi dengan flash success, tanpa error
        $this->get('/admin')->assertRedirect('/login');
        $techLogin = $this->post('/login', [
            'login' => 'tech_cross@servisac.com',
            'password' => 'password123',
        ]);
        $techLogin->assertRedirect(route('technician.dashboard'));
        $techLogin->assertSessionHas('success');
        $techLogin->assertSessionMissing('error');

        $this->post('/logout');

        // 2. Buka /teknisi tanpa login lalu login sebagai Admin -> langsung ke /admin dengan flash success, tanpa error
        $this->get('/teknisi')->assertRedirect('/login');
        $adminLogin = $this->post('/login', [
            'login' => 'admin_cross@servisac.com',
            'password' => 'password123',
        ]);
        $adminLogin->assertRedirect(route('admin.dashboard'));
        $adminLogin->assertSessionHas('success');
        $adminLogin->assertSessionMissing('error');

        $this->post('/logout');

        // 3. Buka /admin/masjids tanpa login lalu login sebagai Admin -> tetap diarahkan ke intended URL yang sesuai
        $this->get('/admin/masjids')->assertRedirect('/login');
        $intendedLogin = $this->post('/login', [
            'login' => 'admin_cross@servisac.com',
            'password' => 'password123',
        ]);
        $intendedLogin->assertRedirect('/admin/masjids');
        $intendedLogin->assertSessionHas('success');
        $intendedLogin->assertSessionMissing('error');
    }

    /**
     * Test daftar akun demo tampil di halaman login saat Mode Demo aktif (default).
     */
    public function test_login_page_shows_demo_accounts_when_demo_mode_on(): void
    {
        Setting::setDemoMode(true);

        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Akun Uji Coba Cepat');
        $response->assertSee('admin@servisac.com', false);
    }

    /**
     * Test daftar akun demo disembunyikan saat Mode Demo dinonaktifkan.
     */
    public function test_login_page_hides_demo_accounts_when_demo_mode_off(): void
    {
        Setting::setDemoMode(false);

        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertDontSee('Akun Uji Coba Cepat');
    }

    /**
     * Test admin dapat menonaktifkan Mode Demo lewat tombol di Meja Operasional.
     */
    public function test_admin_can_toggle_demo_mode_off(): void
    {
        Setting::setDemoMode(true);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->post('/admin/demo-mode', ['enabled' => '0']);

        $response->assertRedirect();
        $this->assertFalse(Setting::demoMode());

        // Halaman login kini tidak menampilkan daftar demo
        $this->get('/login')->assertDontSee('Akun Uji Coba Cepat');
    }
}
