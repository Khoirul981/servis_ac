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

            <!-- Honeypot field - hidden from humans, filled by bots -->
            <div style="display: none;" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
            </div>

            <!-- Kartu Split Seimbang (Mobile Compact Header + Desktop Side Brand Panel) -->
            <section aria-labelledby="login-heading"
                     class="bg-white rounded-2xl border border-[#D6D3C9] shadow-md overflow-hidden grid grid-cols-1 md:grid-cols-12">

                <!-- Header Ringkas Mobile (md:hidden) -->
                <div class="md:hidden emerald-lattice-bg bg-[#164236] border-b-[3px] border-[#C68B2C] px-5 py-4 flex items-center gap-3 text-white">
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
                <div class="hidden md:flex md:col-span-5 emerald-lattice-bg bg-[#164236] border-r-[3px] border-[#C68B2C] p-8 flex-col justify-between text-white">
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
                </div>

                <!-- Kolom Form Kanan -->
                <div class="md:col-span-7 p-5 sm:p-8">
                    <h1 id="login-heading" class="text-xl sm:text-2xl font-bold text-gray-900">Masuk ke Sistem</h1>
                    <p class="text-sm text-gray-600 mt-1 mb-5">Khusus Admin Pengelola dan Teknisi Lapangan</p>

                    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                        @csrf

                        <!-- Input Login (Email atau HP) -->
                        <div class="space-y-1.5">
                            <label for="login" class="block text-sm font-medium text-gray-900">
                                Alamat Email atau Nomor WhatsApp
                            </label>
                            <input type="text"
                                   name="login"
                                   id="login"
                                   value="{{ old('login') }}"
                                   autocomplete="username"
                                   required
                                   autofocus
                                   placeholder="Contoh: admin@servisac.com atau 081234567890"
                                   class="w-full min-h-[46px] px-4 py-3 bg-white border {{ $errors->has('login') ? 'border-red-500 bg-red-50/50' : 'border-[#78716C]' }} rounded-lg text-gray-900 text-base placeholder-[#1F2937] focus:outline-none focus:border-[#1E3E34] focus:ring-1 focus:ring-[#1E3E34]">
                            @error('login')
                                <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Input Password -->
                        <div class="space-y-1.5" x-data="{ show: false }">
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-medium text-gray-900">
                                    Kata Sandi
                                </label>
                                <button type="button"
                                        @click="show = !show"
                                        tabindex="-1"
                                        class="text-xs font-medium text-gray-500 hover:text-gray-800 cursor-pointer">
                                    <span x-text="show ? 'Sembunyikan' : 'Tampilkan'"></span>
                                </button>
                            </div>
                            <input :type="show ? 'text' : 'password'"
                                   name="password"
                                   id="password"
                                   autocomplete="current-password"
                                   required
                                   placeholder="Masukkan kata sandi akun"
                                   class="w-full min-h-[46px] px-4 py-3 bg-white border {{ $errors->has('password') ? 'border-red-500 bg-red-50/50' : 'border-[#78716C]' }} rounded-lg text-gray-900 text-base placeholder-[#1F2937] focus:outline-none focus:border-[#1E3E34] focus:ring-1 focus:ring-[#1E3E34]">
                            @error('password')
                                <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Ingat Saya -->
                        <label class="flex items-center gap-2 cursor-pointer select-none py-1">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded text-[#1E3E34] focus:ring-[#1E3E34] border-gray-300">
                            <span class="text-sm font-normal text-gray-700">Ingat saya di perangkat ini</span>
                        </label>

                        <button type="submit"
                                class="w-full min-h-[48px] py-3 px-6 bg-[#1E3E34] hover:bg-[#142B24] text-white font-medium text-base rounded-lg transition-colors focus:ring-2 focus:ring-[#1E3E34] focus:ring-offset-2 flex items-center justify-center cursor-pointer">
                            Masuk Sekarang
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <a href="{{ route('home') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors">
                            &larr; Kembali ke Formulir Pemesanan
                        </a>
                    </div>
                </div>
            </section>

            <!-- Akun Demo Cepat (Quick Fill) untuk Pengujian - hanya tampil saat Mode Demo aktif -->
            @if($demoMode)
            <div class="bg-white rounded-2xl border border-[#D6D3C9] p-5" x-data>
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-2.5 text-center">Akun Uji Coba Cepat (Klik untuk Isi):</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" 
                        @click="document.getElementById('login').value = 'admin@servisac.com'; document.getElementById('password').value = 'password123';"
                        class="min-h-[48px] p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-[#EBF2EE] hover:border-[#1E3E34]/30 text-left transition-colors cursor-pointer">
                    <span class="block text-xs font-semibold text-gray-900">Admin</span>
                    <span class="block text-[11px] text-gray-500 truncate">admin@servisac.com</span>
                </button>
                <button type="button" 
                        @click="document.getElementById('login').value = 'budi@servisac.com'; document.getElementById('password').value = 'password123';"
                        class="min-h-[48px] p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-[#EBF2EE] hover:border-[#1E3E34]/30 text-left transition-colors cursor-pointer">
                    <span class="block text-xs font-semibold text-gray-900">Teknisi Budi</span>
                    <span class="block text-[11px] text-gray-500 truncate">budi@servisac.com</span>
                </button>
                <button type="button" 
                        @click="document.getElementById('login').value = 'agus@servisac.com'; document.getElementById('password').value = 'password123';"
                        class="min-h-[48px] p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-[#EBF2EE] hover:border-[#1E3E34]/30 text-left transition-colors cursor-pointer">
                    <span class="block text-xs font-semibold text-gray-900">Teknisi Agus</span>
                    <span class="block text-[11px] text-gray-500 truncate">agus@servisac.com</span>
                </button>
            </div>
            </div>
            @endif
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
