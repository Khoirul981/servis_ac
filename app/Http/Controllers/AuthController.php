<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return $user->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('technician.dashboard');
        }

        $demoMode = Setting::demoMode();

        return view('auth.login', compact('demoMode'));
    }

    /**
     * Memproses autentikasi (bisa via Email atau No. HP).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Email atau Nomor HP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginInput = trim($credentials['login']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        // Deteksi apakah input berupa alamat email atau nomor telepon.
        // Nomor telepon dinormalkan ke awalan "08" agar cocok dengan data tersimpan.
        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $field = 'email';
        } else {
            $field = 'phone';
            $digits = preg_replace('/[^0-9]/', '', $loginInput);
            if (str_starts_with($digits, '628')) {
                $digits = '08'.substr($digits, 3);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '0'.$digits;
            }
            $loginInput = $digits;
        }

        if (Auth::attempt([$field => $loginInput, 'password' => $password], $remember)) {
            $request->session()->regenerate();

            $intended = $request->session()->pull('url.intended');
            $intendedPath = is_string($intended) ? (string) parse_url($intended, PHP_URL_PATH) : '';

            /** @var User $user */
            $user = Auth::user();

            // Log successful login
            ActivityLog::record(
                category: ActivityLog::CATEGORY_AUTH,
                action: 'auth.login',
                title: 'Berhasil masuk',
                description: 'Peran: '.$user->role,
                subjectLabel: $user->name,
                meta: [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'role' => $user->role,
                ],
                actor: $user,
            );

            if ($user->isAdmin()) {
                $targetUrl = str_starts_with($intendedPath, '/admin')
                    ? (string) $intended
                    : route('admin.dashboard');

                return redirect()->to($targetUrl)
                    ->with('success', 'Selamat datang kembali, '.$user->name.' (Admin)!');
            }

            $targetUrl = str_starts_with($intendedPath, '/teknisi')
                ? (string) $intended
                : route('technician.dashboard');

            return redirect()->to($targetUrl)
                ->with('success', 'Selamat datang, '.$user->name.' (Teknisi Lapangan)!');
        }

        // Log failed login attempt
        ActivityLog::record(
            category: ActivityLog::CATEGORY_AUTH,
            action: 'auth.login_failed',
            title: 'Gagal masuk',
            description: 'Kredensial tidak cocok',
            subjectLabel: 'Sistem',
            meta: [
                'login_input' => $loginInput,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
            actor: $request->user(),
        );

        return back()->withInput($request->only('login', 'remember'))
            ->withErrors([
                'login' => 'Email/No. HP atau kata sandi tidak cocok. Silakan periksa kembali.',
            ]);
    }

    /**
     * Keluar dari sesi aplikasi.
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            ActivityLog::record(
                category: ActivityLog::CATEGORY_AUTH,
                action: 'auth.logout',
                title: 'Keluar dari aplikasi',
                description: 'Peran: '.$user->role,
                subjectLabel: $user->name,
                meta: [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'role' => $user->role,
                ],
                actor: $user,
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
