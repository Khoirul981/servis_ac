<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F5F0]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Petugas - Herlink</title>
    <link rel="icon" type="image/png" href="{{ asset('images/posyantek.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh font-sans antialiased bg-[#F6F5F0] text-[#111827] flex flex-col justify-between selection:bg-[#164236] selection:text-white"
      x-data="loginForm()">

    <main class="flex-1 flex items-center justify-center px-4 py-6 sm:py-10">
        <div class="w-full max-w-[820px] space-y-4">

            <!-- Tombol Kembali (Konsisten & Sejajar Kiri Kartu) -->
            <div>
                <a href="{{ route('home') }}"
                   class="min-h-[42px] px-4 py-2 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] text-xs sm:text-sm font-bold text-[#164236] inline-flex items-center gap-1.5 shadow-xs transition-colors text-decoration-none">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                    <span>Kembali ke Formulir Pemesanan</span>
                </a>
            </div>

            <!-- Kartu Split Seimbang (Mobile Compact Header + Desktop Side Brand Panel) -->
            <section aria-labelledby="login-heading"
                     class="bg-white rounded-2xl border border-[#D6D3C9] shadow-md overflow-hidden grid grid-cols-1 md:grid-cols-12">

                <!-- Header Ringkas Mobile (md:hidden) -->
                <div class="md:hidden emerald-lattice-bg border-b-[3px] border-[#C68B2C] px-5 py-4 flex items-center gap-3 text-white">
                    <div class="w-11 h-11 rounded-full bg-white p-0.5 ring-2 ring-[#F2C96B] shrink-0 overflow-hidden shadow-xs">
                        <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-full h-full object-contain rounded-full">
                    </div>
                    <div class="w-[2px] h-8 rounded-full bg-gradient-to-b from-[#FFF5CC] via-[#F2C96B] to-[#C68B2C] shrink-0" aria-hidden="true"></div>
                    <div class="min-w-0">
                        <span class="brand-herlink block text-xl leading-none">Herlink</span>
                        <span class="block text-xs text-[#D8E7DF] mt-1 truncate">Portal Petugas &bull; Forum Posyantek</span>
                    </div>
                </div>

                <!-- Panel Identitas Kiri Desktop (hidden md:flex) -->
                <div class="hidden md:flex md:col-span-5 emerald-lattice-bg border-r-[3px] border-[#C68B2C] p-8 flex-col justify-between text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-14 h-14 rounded-full bg-white p-0.5 ring-2 ring-[#F2C96B] shrink-0 overflow-hidden shadow-sm">
                            <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-full h-full object-contain rounded-full">
                        </div>
                        <div>
                            <span class="brand-herlink block text-2xl leading-none">Herlink</span>
                            <span class="block text-xs text-[#D8E7DF] mt-1">Forum Posyantek Kota Bekasi</span>
                        </div>
                    </div>

                    <div class="space-y-3 my-auto py-8">
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/10 border border-[#F2C96B]/45 text-[#F2C96B] text-[11px] font-bold uppercase tracking-wider">
                            Portal Petugas
                        </span>
                        <h2 class="text-2xl font-bold leading-snug text-white">
                            Perawatan Pendingin Ruang Ibadah
                        </h2>
                        <p class="text-sm text-[#D8E7DF] leading-relaxed">
                            Masuk untuk mengelola penjadwalan servis, dokumentasi lapangan, dan kuitansi digital masjid.
                        </p>
                    </div>

                    <div class="pt-4 border-t border-white/15 text-xs text-[#D8E7DF]">
                        Admin Pengelola &bull; Teknisi Lapangan
                    </div>
                </div>

                <!-- Panel Form Masuk (Fokus Utama) -->
                <div class="md:col-span-7 p-5 sm:p-8 bg-white space-y-5">
                    <div class="pb-4 border-b border-[#E7E5DC] space-y-1 text-center md:text-left">
                        <h1 id="login-heading" class="text-2xl font-bold text-[#111827] tracking-tight">
                            Masuk ke Sistem
                        </h1>
                        <p class="text-sm text-[#374151]">
                            Gunakan email atau nomor WhatsApp petugas yang terdaftar.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="p-3.5 rounded-xl bg-[#DCFCE7] border border-[#86EFAC] text-[#15803D] text-sm font-semibold">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#B91C1C] text-sm font-semibold">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                        @csrf

                        <!-- Email / Nomor WhatsApp -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="login" class="block text-sm font-bold text-[#111827]">
                                    Email atau Nomor WhatsApp
                                </label>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border transition-colors"
                                      :class="loginMode === 'email'
                                          ? 'bg-[#EBF2EE] text-[#164236] border-[#164236]/25'
                                          : (loginMode === 'whatsapp'
                                              ? 'bg-[#DCFCE7] text-[#15803D] border-[#86EFAC]'
                                              : 'bg-[#FAF9F6] text-[#6B7280] border-[#D6D3C9]')"
                                      x-text="loginMode === 'email' ? 'Mode Email' : (loginMode === 'whatsapp' ? 'Mode WhatsApp' : 'Email / WA')"></span>
                            </div>

                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#6B7280]">
                                    <svg x-show="loginMode !== 'whatsapp'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                    </svg>
                                    <svg x-show="loginMode === 'whatsapp'" x-cloak class="w-4 h-4 text-[#15803D]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                    </svg>
                                </span>
                                <input type="text"
                                       name="login"
                                       id="login"
                                       x-model="loginValue"
                                       value="{{ old('login') }}"
                                       autocomplete="username"
                                       spellcheck="false"
                                       autocapitalize="none"
                                       autocorrect="off"
                                       enterkeyhint="next"
                                       required
                                       autofocus
                                       placeholder="admin@servisac.com atau 0812..."
                                       class="login-input w-full min-h-[48px] pl-10 pr-4 py-2.5 bg-white border {{ $errors->has('login') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-sm sm:text-base placeholder-[#6B7280] focus:border-[#164236] focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[#164236]">
                            </div>
                            @error('login')
                                <p class="text-xs sm:text-sm font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Kata Sandi -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="password" class="block text-sm font-bold text-[#111827]">
                                    Kata Sandi
                                </label>
                                <button type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-pressed="showPassword.toString()"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-[#164236] hover:text-[#103128] cursor-pointer">
                                    <svg x-show="!showPassword" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                    <span x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'"></span>
                                </button>
                            </div>

                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#6B7280]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                </span>
                                <input :type="showPassword ? 'text' : 'password'"
                                       name="password"
                                       id="password"
                                       autocomplete="current-password"
                                       enterkeyhint="done"
                                       required
                                       placeholder="Masukkan kata sandi akun"
                                       class="login-input w-full min-h-[48px] pl-10 pr-4 py-2.5 bg-white border {{ $errors->has('password') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-sm sm:text-base placeholder-[#6B7280] focus:border-[#164236] focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[#164236]">
                            </div>
                            @error('password')
                                <p class="text-xs sm:text-sm font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Ingat Saya -->
                        <div class="flex items-center justify-between pt-0.5">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="checkbox"
                                       name="remember"
                                       @checked(old('remember'))
                                       class="w-4 h-4 rounded accent-[#164236] border-[#A8A29E]">
                                <span class="text-sm text-[#374151]">Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        <!-- Tombol Masuk -->
                        <button type="submit"
                                class="btn-cta-sheen w-full min-h-[50px] py-3 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl border-b-[3px] border-[#C68B2C] shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#164236] inline-flex items-center justify-center gap-2 cursor-pointer">
                            <span>Masuk Sekarang</span>
                        </button>
                    </form>

                    <!-- Quick-Fill Akun Uji Coba -->
                    <div class="pt-4 border-t border-[#E7E5DC] space-y-2">
                        <p class="text-[11px] font-bold text-[#6B7280] uppercase tracking-wider text-center">
                            Akun Uji Coba Cepat
                        </p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button"
                                    @click="fillDemo('admin', 'admin@servisac.com')"
                                    :class="selectedDemo === 'admin' ? 'border-[#164236] bg-[#EBF2EE]' : 'border-[#D6D3C9] bg-[#FAF9F6] hover:bg-[#EBF2EE] hover:border-[#164236]/60'"
                                    class="min-h-[48px] px-3 py-2 rounded-xl border text-left transition-colors cursor-pointer">
                                <span class="block text-xs sm:text-sm font-bold text-[#111827]">Admin</span>
                                <span class="block text-[11px] text-[#374151] truncate font-mono">admin@servisac.com</span>
                            </button>

                            <button type="button"
                                    @click="fillDemo('technician', 'budi@servisac.com')"
                                    :class="selectedDemo === 'technician' ? 'border-[#164236] bg-[#EBF2EE]' : 'border-[#D6D3C9] bg-[#FAF9F6] hover:bg-[#EBF2EE] hover:border-[#164236]/60'"
                                    class="min-h-[48px] px-3 py-2 rounded-xl border text-left transition-colors cursor-pointer">
                                <span class="block text-xs sm:text-sm font-bold text-[#111827]">Teknisi Budi</span>
                                <span class="block text-[11px] text-[#374151] truncate font-mono">budi@servisac.com</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Kaki Halaman Minimalis -->
    <footer class="py-4 px-4 text-center text-xs text-[#6B7280]">
        Herlink &bull; Perawatan Pendingin Ruang Ibadah &bull; Forum Posyantek Kota Bekasi
    </footer>

    <script>
        function loginForm() {
            return {
                loginValue: @js(old('login', '')),
                showPassword: false,
                selectedDemo: '',

                get loginMode() {
                    const v = this.loginValue.trim();
                    if (/^(\+?62|0)[0-9\s-]{3,}$/.test(v)) {
                        return 'whatsapp';
                    }
                    if (v.includes('@')) {
                        return 'email';
                    }
                    return 'auto';
                },

                fillDemo(role, email) {
                    this.selectedDemo = role;
                    this.loginValue = email;
                    const loginEl = document.getElementById('login');
                    const passwordEl = document.getElementById('password');
                    if (loginEl) {
                        loginEl.value = email;
                    }
                    if (passwordEl) {
                        passwordEl.value = 'password123';
                        passwordEl.focus();
                    }
                },
            };
        }
    </script>
</body>
</html>
