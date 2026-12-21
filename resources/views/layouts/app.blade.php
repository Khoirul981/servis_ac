<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F5F0]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Service AC Herlink' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-[#111827] bg-[#F6F5F0] flex flex-col justify-between selection:bg-[#164236] selection:text-white">

    <!-- Bilah Navigasi Atas (Header Hijau Zamrud + Garis Emas) -->
    <header class="emerald-lattice-bg bg-[#164236] text-white border-b-[3px] border-[#C68B2C] sticky top-0 z-40 shadow-sm">
        <div class="max-w-5xl mx-auto px-3 sm:px-4 py-2.5 sm:py-3 flex items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 min-w-0 select-none">
                <div class="w-11 h-11 rounded-full bg-white p-0.5 ring-2 ring-[#F2C96B] flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                    <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-full h-full object-contain rounded-full">
                </div>
                <div>
                    <span class="block text-base sm:text-lg font-bold text-gray-900 leading-tight">Service AC Herlink</span>
                    <span class="block text-xs font-normal text-gray-500">Perawatan Pendingin Ruang Ibadah</span>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 md:gap-4 lg:gap-5 shrink-0">
                @auth
                    @if(Auth::user()->isAdmin())
                        <nav class="hidden md:flex items-center gap-1 bg-[#EBF2EE] p-1 rounded-lg text-sm font-medium">
                            <a href="{{ route('admin.dashboard') }}"
                               class="px-3 py-1.5 rounded-md transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-[#1E3E34] text-white font-semibold' : 'text-gray-700 hover:text-gray-900' }}">
                                Meja Operasional
                            </a>
                            <a href="{{ route('admin.masjids.index') }}"
                               class="px-3 py-1.5 rounded-md transition-colors {{ request()->routeIs('admin.masjids.*') ? 'bg-[#1E3E34] text-white font-semibold' : 'text-gray-700 hover:text-gray-900' }}">
                                Data Masjid &amp; AC
                            </a>
                            <a href="{{ route('admin.users.index') }}"
                               class="px-3 py-1.5 rounded-md transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-[#1E3E34] text-white font-semibold' : 'text-gray-700 hover:text-gray-900' }}">
                                Akun Petugas
                            </a>
                            <a href="{{ route('admin.activity-logs.index') }}"
                               class="px-3 py-1.5 rounded-md transition-colors {{ request()->routeIs('admin.activity-logs.*') ? 'bg-[#1E3E34] text-white font-semibold' : 'text-gray-700 hover:text-gray-900' }}">
                                Log Aktivitas
                            </a>
                        </nav>

                        <div class="hidden md:block w-px h-7 bg-white/20 shrink-0" aria-hidden="true"></div>
                    @endif

                    <div class="text-right hidden sm:block">
                        <span class="block text-xs font-medium uppercase tracking-wider text-gray-500">
                            {{ Auth::user()->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                        </span>
                        <span class="block text-sm font-semibold text-gray-900 leading-none mt-0.5">
                            {{ Auth::user()->name }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center px-3.5 py-2 text-sm font-medium text-gray-700 hover:text-red-700 bg-white hover:bg-gray-50 rounded-lg transition-colors border border-gray-300 cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center px-3.5 py-2 text-sm font-medium text-gray-700 hover:text-gray-900 bg-white hover:bg-gray-50 rounded-lg transition-colors border border-gray-300">
                        Masuk Petugas
                    </a>
                @endauth

                <!-- Menu Aksi Tablet & Desktop (Inline Lengkap) -->
                <div class="hidden sm:flex items-center gap-3 lg:gap-4">
                    @auth
                        <div class="{{ Auth::user()->isAdmin() ? 'hidden lg:block' : '' }} text-right max-w-[170px]">
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#D8E7DF]/90 leading-tight">
                                {{ Auth::user()->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                            </span>
                            <span class="block text-sm font-bold text-white leading-tight mt-1 truncate">
                                {{ Auth::user()->name }}
                            </span>
                        </div>

                        <button type="button"
                                data-open-logout-dialog
                                class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-[#991B1B]/70 hover:bg-[#DC2626] border border-[#FCA5A5]/45 shadow-xs transition-all cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    @else
                        @if (! request()->routeIs('login'))
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-1.5 rounded-xl text-xs sm:text-sm font-bold text-[#164236] bg-[#FEF7E6] hover:bg-[#FDEBC2] border-2 border-[#C68B2C] shadow-xs transition-all whitespace-nowrap text-decoration-none">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Masuk Petugas</span>
                            </a>
                        @endif
                    @endauth
                </div>

                <!-- Menu Ringkas Mobile (1 Tombol Ikon + Popover Aksi) -->
                @if(Auth::check() || ! request()->routeIs('login'))
                    <div class="sm:hidden">
                        <button type="button"
                                id="mobile-header-menu-trigger"
                                popovertarget="mobile-header-menu"
                                popovertargetaction="toggle"
                                aria-controls="mobile-header-menu"
                                aria-expanded="false"
                                aria-label="Buka menu"
                                class="mobile-menu-trigger w-[42px] h-[42px] rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-white inline-flex items-center justify-center shadow-xs transition-all cursor-pointer shrink-0">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div id="mobile-header-menu"
                             popover="auto"
                             class="mobile-header-popover bg-white text-[#111827] rounded-2xl border-2 border-[#D6D3C9] shadow-xl p-3 space-y-2.5">
                            @auth
                                <div class="p-3 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9]">
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#374151]">
                                        {{ Auth::user()->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                                    </span>
                                    <strong class="block text-sm font-bold text-[#111827] mt-0.5 truncate">
                                        {{ Auth::user()->name }}
                                    </strong>
                                </div>
                            @endauth

                            @auth
                                <button type="button"
                                        data-open-logout-dialog
                                        class="w-full min-h-[46px] px-3.5 py-2.5 rounded-xl bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#B91C1C] border-2 border-[#FCA5A5] font-bold text-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            @else
                                @if (! request()->routeIs('login'))
                                    <a href="{{ route('login') }}"
                                       class="w-full min-h-[46px] px-3.5 py-2.5 rounded-xl bg-[#FEF7E6] hover:bg-[#FDEBC2] text-[#164236] border-2 border-[#C68B2C] font-bold text-sm flex items-center justify-center gap-2 transition-colors text-decoration-none">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                        </svg>
                                        <span>Masuk Petugas</span>
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @auth
            @if(Auth::user()->isAdmin())
                <nav aria-label="Navigasi admin" class="md:hidden bg-[#0F2F26] border-t border-white/15 px-2.5 py-2">
                    <div class="grid grid-cols-4 gap-1 bg-white/10 border border-white/20 p-1 rounded-xl">
                        <a href="{{ route('admin.dashboard') }}"
                           @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
                           class="min-h-[44px] px-1.5 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-[11px] sm:text-xs transition-all whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                            </svg>
                            <span>Operasional</span>
                        </a>
                        <a href="{{ route('admin.masjids.index') }}"
                           @if(request()->routeIs('admin.masjids.*')) aria-current="page" @endif
                           class="min-h-[44px] px-1.5 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-[11px] sm:text-xs transition-all whitespace-nowrap {{ request()->routeIs('admin.masjids.*') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                            <span>Masjid</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                           @if(request()->routeIs('admin.users.*')) aria-current="page" @endif
                           class="min-h-[44px] px-1.5 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-[11px] sm:text-xs transition-all whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>Petugas</span>
                        </a>
                        <a href="{{ route('admin.activity-logs.index') }}"
                           @if(request()->routeIs('admin.activity-logs.*')) aria-current="page" @endif
                           class="min-h-[44px] px-1.5 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-[11px] sm:text-xs transition-all whitespace-nowrap {{ request()->routeIs('admin.activity-logs.*') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>Log</span>
                        </a>
                    </div>
                </nav>
            @endif
        @endauth
    </header>

    <!-- Notifikasi Toast -->
    @include('partials.toasts')

    <!-- Konfirmasi Popup -->
    @include('partials.confirm')

    <!-- Konten Halaman Utama -->
    <main class="flex-1 max-w-5xl mx-auto px-3 sm:px-4 py-3 sm:py-6 w-full print:max-w-none print:p-0">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

<!-- Navigasi Bawah (Mobile) -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 z-50 flex items-center justify-around py-2">
        <a href="{{ route('home') }}" class="flex flex-col items-center text-xs {{ request()->routeIs('home') ? 'text-[#1E3E34] font-bold' : 'text-gray-600' }}">
            <span>Beranda</span>
        </a>
        <a href="{{ route('order.create') }}" class="flex flex-col items-center text-xs {{ request()->routeIs('order.create') ? 'text-[#1E3E34] font-bold' : 'text-gray-600' }}">
            <span>Pesan</span>
        </a>
        <a href="{{ route('order.track') }}" class="flex flex-col items-center text-xs {{ request()->routeIs('order.track') ? 'text-[#1E3E34] font-bold' : 'text-gray-600' }}">
            <span>Status</span>
        </a>
        <a href="https://wa.me/" class="flex flex-col items-center text-xs text-gray-600">
            <span>Bantuan</span>
        </a>
    </nav>

    <!-- Tombol Pesan Servis (Sticky, guest) -->
    @guest
    <div class="md:hidden fixed bottom-16 inset-x-0 px-4 pb-2 z-40">
        <a href="{{ route('order.create') }}" class="block w-full text-center py-3 bg-[#1E3E34] hover:bg-[#142B24] text-white font-medium text-base rounded-lg">
            Pesan Servis AC
        </a>
    </div>
    @endguest

    <!-- Kaki Halaman (Footer) -->
    <footer class="bg-white border-t border-gray-200 py-5 mt-10 mb-20 md:mb-0">
        <div class="max-w-5xl mx-auto px-4 text-center text-xs text-gray-500">
            Sistem Servis AC Masjid & Musholla &bull; Layanan Perawatan Mandiri &bull; Terhubung WhatsApp & Google Maps
        </div>
    </footer>

    @auth
        <dialog id="logout-confirm-dialog"
                closedby="any"
                aria-labelledby="logout-confirm-title"
                class="m-auto w-[min(92vw,26rem)] rounded-2xl border border-[#D6D3C9] bg-white p-0 text-[#111827] shadow-2xl">
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-[#FEE2E2] text-[#B91C1C] border border-[#FCA5A5] flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h1 id="logout-confirm-title" class="text-lg font-bold text-[#111827] leading-snug">
                                Keluar dari Akun?
                            </h1>
                            <p class="text-xs text-[#6B7280] mt-0.5 truncate">
                                {{ Auth::user()->name }} &bull; {{ Auth::user()->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                            </p>
                        </div>
                    </div>
                    <form method="dialog">
                        <button type="submit"
                                value="cancel"
                                aria-label="Tutup dialog"
                                class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </form>
                </div>

                <p class="text-sm text-[#374151] leading-relaxed">
                    Anda akan keluar dari sesi saat ini dan perlu masuk kembali untuk mengakses halaman petugas.
                </p>

                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-[#E7E5DC]">
                    <form method="dialog">
                        <button type="submit"
                                value="cancel"
                                autofocus
                                class="w-full min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer transition-colors">
                            Batal
                        </button>
                    </form>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full min-h-[46px] px-4 py-2 rounded-xl bg-[#B91C1C] hover:bg-[#991B1B] text-white font-bold text-sm cursor-pointer transition-colors">
                            Ya, Keluar
                        </button>
                    </form>
                </div>
            </div>
        </dialog>
    @endauth

    <script>
        // Sinkronisasi aria-expanded & fallback popover menu header mobile
        const mobileMenuTrigger = document.getElementById('mobile-header-menu-trigger');
        const mobileMenuPopover = document.getElementById('mobile-header-menu');
        if (mobileMenuTrigger && mobileMenuPopover) {
            if (Object.hasOwn(HTMLElement.prototype, 'popover')) {
                mobileMenuPopover.addEventListener('toggle', (e) => {
                    mobileMenuTrigger.setAttribute('aria-expanded', e.newState === 'open' ? 'true' : 'false');
                });
            } else {
                mobileMenuPopover.removeAttribute('popover');
                mobileMenuTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const opened = mobileMenuPopover.classList.toggle('is-open-fallback');
                    mobileMenuTrigger.setAttribute('aria-expanded', opened ? 'true' : 'false');
                });
                document.addEventListener('click', (e) => {
                    if (!mobileMenuPopover.contains(e.target) && !mobileMenuTrigger.contains(e.target)) {
                        mobileMenuPopover.classList.remove('is-open-fallback');
                        mobileMenuTrigger.setAttribute('aria-expanded', 'false');
                    }
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        mobileMenuPopover.classList.remove('is-open-fallback');
                        mobileMenuTrigger.setAttribute('aria-expanded', 'false');
                    }
                });
            }
        }

        // Dialog konfirmasi keluar akun agar tidak tertekan tidak sengaja
        const logoutDialog = document.getElementById('logout-confirm-dialog');
        if (logoutDialog) {
            document.querySelectorAll('[data-open-logout-dialog]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (mobileMenuPopover) {
                        if (typeof mobileMenuPopover.hidePopover === 'function' && mobileMenuPopover.matches(':popover-open')) {
                            mobileMenuPopover.hidePopover();
                        } else {
                            mobileMenuPopover.classList.remove('is-open-fallback');
                            mobileMenuTrigger?.setAttribute('aria-expanded', 'false');
                        }
                    }
                    logoutDialog.showModal();
                });
            });

            logoutDialog.addEventListener('close', () => {
                logoutDialog.returnValue = '';
            });

            if (!('closedBy' in HTMLDialogElement.prototype)) {
                const isOutsideDialog = (e) => {
                    const r = logoutDialog.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                let pressedOutsideLogoutDialog = false;
                logoutDialog.addEventListener('pointerdown', (e) => {
                    pressedOutsideLogoutDialog = isOutsideDialog(e);
                });
                logoutDialog.addEventListener('pointerup', (e) => {
                    if (pressedOutsideLogoutDialog && isOutsideDialog(e)) {
                        logoutDialog.close();
                    }
                });
            }
        }

        // Format angka & validasi aksesibel untuk semua input nomor WhatsApp (.wa-phone-input)
        const linkPhoneError = (el, shown) => {
            const errorId = el.dataset.error;
            if (!errorId) return;
            const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errorId);
            if (shown) ids.push(errorId);
            if (ids.length) {
                el.setAttribute('aria-describedby', ids.join(' '));
            } else {
                el.removeAttribute('aria-describedby');
            }
        };

        const phoneFlagged = new WeakSet();
        const syncPhoneAria = (el) => {
            if (!el.classList?.contains('wa-phone-input')) return;
            const invalid = el.matches(':user-invalid');
            if (invalid) {
                el.setAttribute('aria-invalid', 'true');
                linkPhoneError(el, true);
                phoneFlagged.add(el);
            } else if (phoneFlagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
                el.setAttribute('aria-invalid', 'false');
                linkPhoneError(el, false);
                phoneFlagged.delete(el);
            }
        };

        document.querySelectorAll('.wa-phone-input').forEach((el) => syncPhoneAria(el));

        document.addEventListener('input', (e) => {
            const el = e.target;
            if (!el.classList?.contains('wa-phone-input')) return;
            const digits = el.value.replace(/\D/g, '').slice(0, 15);
            if (el.value !== digits) {
                el.value = digits;
            }
            el.setCustomValidity('');
            if (el.hasAttribute('aria-invalid')) {
                syncPhoneAria(el);
            }
        }, true);

        document.addEventListener('blur', (e) => {
            syncPhoneAria(e.target);
        }, true);

        document.addEventListener('invalid', (e) => {
            const el = e.target;
            if (!el.classList?.contains('wa-phone-input')) return;
            el.setCustomValidity('Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit), contoh: 081284561920.');
            syncPhoneAria(el);
        }, true);
    </script>

    @stack('scripts')

</body>
</html>
