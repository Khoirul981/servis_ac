<?php

namespace Tests\Browser;

use App\Models\Order;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Mengambil screenshot (PNG) tiap aksi/halaman ke tests/Browser/screenshots.
 * Jalankan dengan server aktif:
 *   php artisan serve
 *   php artisan dusk --filter=ActionScreenshotTest
 */
class ActionScreenshotTest extends DuskTestCase
{
    public function test_action_screenshots(): void
    {
        $this->seedDatabase();

        $order = Order::with('masjid')->firstOrFail();
        $techOrder = Order::whereNotNull('technician_id')->first() ?? $order;

        $masjidId = $order->masjid_id;
        $orderId = $order->id;
        $orderNumber = $order->order_number;
        $techOrderId = $techOrder->id;

        $this->browse(function (Browser $browser) use ($masjidId, $orderId, $orderNumber, $techOrderId) {
            // ---------- AUTH ----------
            $browser->visit('/login')
                ->screenshot('01-auth-login');

            // ---------- ADMIN ----------
            $browser->type('#login', 'admin@servisac.com')
                ->type('#password', 'password123')
                ->press('Masuk Sekarang')
                ->waitForLocation('/admin', 15)
                ->screenshot('02-admin-dashboard');

            $browser->visit('/admin/masjids')->screenshot('03-admin-masjids-index');
            $browser->visit('/admin/users')->screenshot('04-admin-users-index');
            $browser->visit('/admin/masjids/' . $masjidId)->screenshot('05-admin-masjid-show');
            $browser->visit('/admin/order/' . $orderId . '/receipt')->screenshot('06-admin-receipt');

            $browser->press('Keluar')
                ->waitForLocation('/login', 15);

            // ---------- PUBLIC ----------
            $browser->visit('/')->screenshot('07-public-home');
            $browser->visit('/pesan')->screenshot('08-public-order-create');
            $browser->visit('/pesan/status/' . $orderNumber)->screenshot('09-public-order-status');
            $browser->visit('/pesan/sukses/' . $orderNumber)->screenshot('10-public-order-success');

            // ---------- TECHNICIAN ----------
            $browser->visit('/login')
                ->type('#login', 'budi@servisac.com')
                ->type('#password', 'password123')
                ->press('Masuk Sekarang')
                ->waitForLocation('/teknisi', 15)
                ->screenshot('11-technician-dashboard');

            $browser->visit('/teknisi/order/' . $techOrderId)->screenshot('12-technician-order-show');
            $browser->visit('/teknisi/order/' . $techOrderId . '/pembayaran')->screenshot('13-technician-payment');
        });
    }

    private function seedDatabase(): void
    {
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }
}