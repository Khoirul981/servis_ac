<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use Symfony\Component\Process\Process;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (static::runningInSail()) {
            return;
        }

        $binary = __DIR__ . '/Browser/chromedriver.exe';

        if (! is_file($binary)) {
            // Fallback: biarkan Dusk mengunduh driver bila binary lokal tidak ada.
            static::startChromeDriver(['--port=9515']);

            return;
        }

        // Hentikan driver lama bila ada, lalu jalankan driver lokal.
        (new Process(['taskkill', '/F', '/IM', 'chromedriver.exe']))->run();

        $process = new Process([$binary, '--port=9515']);
        $process->start();
        sleep(2);
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1280,1800',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--force-device-scale-factor=1',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }
}