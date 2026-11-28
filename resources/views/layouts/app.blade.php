<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F5F0]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Herlink - Perawatan Pendingin Ruang Ibadah' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/posyantek.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">

    <script>
        if (localStorage.getItem('servisac_font_scale') === 'large') {
            document.documentElement.classList.add('font-large');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-[#111827] bg-[#F6F5F0] flex flex-col justify-between selection:bg-[#164236] selection:text-white">

    <!-- Bilah Navigasi Atas (Header Hijau Zamrud + Garis Emas) -->
    <header class="bg-[#164236] text-white border-b-[3px] border-[#C68B2C] sticky top-0 z-40 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0 select-none">
                <div class="w-11 h-11 rounded-full bg-white p-0.5 ring-2 ring-[#F2C96B] flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                    <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-full h-full object-contain rounded-full">
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="brand-herlink block text-xl sm:text-2xl leading-none truncate">Herlink</span>
                        <svg class="w-3.5 h-3.5 text-[#F2C96B] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 1.5 14.7 9.3 22.5 12l-7.8 2.7L12 22.5l-2.7-7.8L1.5 12l7.8-2.7L12 1.5Z"/>
                        </svg>
                    </div>
                    <div class="h-[1.5px] w-20 mt-1 mb-0.5 bg-gradient-to-r from-[#F2C96B] via-[#C68B2C]/70 to-transparent rounded-full"></div>
                    <span class="block text-xs sm:text-sm font-normal text-[#D8E7DF] leading-tight truncate">Perawatan Pendingin Ruang Ibadah</span>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @auth
                    @if(Auth::user()->isAdmin())
                        <nav class="hidden md:flex items-center gap-1 bg-white/10 border border-white/20 p-1 rounded-xl text-sm font-medium">
                            <a href="{{ route('admin.dashboard') }}"
                               class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-white text-[#164236] font-bold shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                                Meja Operasional
                            </a>
                            <a href="{{ route('admin.masjids.index') }}"
                               class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('admin.masjids.*') ? 'bg-white text-[#164236] font-bold shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                                Data Masjid &amp; AC
                            </a>
                            <a href="{{ route('admin.users.index') }}"
                               class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-white text-[#164236] font-bold shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                                Akun Petugas
                            </a>
                        </nav>
                    @endif
                @endauth

                <!-- Menu Aksi Tablet & Desktop (Inline Lengkap) -->
                <div class="hidden sm:flex items-center gap-2 sm:gap-3">
                    <!-- Tombol Toggle Ukuran Huruf (Normal / Besar A+) -->
                    <button type="button"
                            id="fontScaleToggle"
                            aria-pressed="false"
                            onclick="toggleGlobalFontScale()"
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-white font-semibold text-xs sm:text-sm inline-flex items-center gap-2 shadow-xs transition-all cursor-pointer whitespace-nowrap">
                        <span id="fontScaleBadge" class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-md bg-[#C68B2C] text-white font-extrabold text-[11px] leading-none">A+</span>
                        <span id="fontScaleLabel">Huruf Besar</span>
                    </button>

                    @auth
                        <div class="text-right">
                            <span class="block text-xs font-medium uppercase tracking-wider text-[#D8E7DF]">
                                {{ Auth::user()->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                            </span>
                            <span class="block text-sm font-bold text-white leading-none mt-0.5">
                                {{ Auth::user()->name }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-[#991B1B]/70 hover:bg-[#DC2626] border border-[#FCA5A5]/45 shadow-xs transition-all cursor-pointer whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    @else
                        @if (! request()->routeIs('login'))
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-1.5 rounded-xl text-xs sm:text-sm font-bold text-[#164236] bg-[#FEF7E6] hover:bg-white border border-[#C68B2C] shadow-xs transition-all whitespace-nowrap text-decoration-none">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Masuk Petugas</span>
                            </a>
                        @endif
                    @endauth
                </div>

                <!-- Menu Ringkas Mobile (1 Tombol Ikon + Popover Aksi) -->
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

                        <button type="button"
                                id="mobileFontScaleToggle"
                                aria-pressed="false"
                                onclick="toggleGlobalFontScale()"
                                class="w-full min-h-[46px] px-3.5 py-2.5 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm flex items-center justify-between gap-2 transition-colors cursor-pointer">
                            <span class="inline-flex items-center gap-2">
                                <span id="mobileFontScaleBadge" class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-md bg-[#C68B2C] text-white font-extrabold text-xs leading-none">A+</span>
                                <span id="mobileFontScaleLabel">Huruf Besar</span>
                            </span>
                            <span id="mobileFontScaleStatus" class="text-xs font-bold px-2 py-0.5 rounded-md bg-[#F6F5F0] text-[#374151]">Normal</span>
                        </button>

                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="w-full min-h-[46px] px-3.5 py-2.5 rounded-xl bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#B91C1C] border-2 border-[#FCA5A5] font-bold text-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        @else
                            @if (! request()->routeIs('login'))
                                <a href="{{ route('login') }}"
                                   class="w-full min-h-[46px] px-3.5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white border-2 border-[#164236] font-bold text-sm flex items-center justify-center gap-2 transition-colors text-decoration-none">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                    </svg>
                                    <span>Masuk Petugas</span>
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        @auth
            @if(Auth::user()->isAdmin())
                <nav aria-label="Navigasi admin" class="md:hidden bg-[#0F2F26] border-t border-white/15 px-3 py-2">
                    <div class="grid grid-cols-3 gap-1.5 bg-white/10 border border-white/20 p-1 rounded-xl">
                        <a href="{{ route('admin.dashboard') }}"
                           @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
                           class="min-h-[44px] px-2 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-xs sm:text-sm transition-all whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                            </svg>
                            <span>Operasional</span>
                        </a>
                        <a href="{{ route('admin.masjids.index') }}"
                           @if(request()->routeIs('admin.masjids.*')) aria-current="page" @endif
                           class="min-h-[44px] px-2 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-xs sm:text-sm transition-all whitespace-nowrap {{ request()->routeIs('admin.masjids.*') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                            <span>Masjid &amp; AC</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                           @if(request()->routeIs('admin.users.*')) aria-current="page" @endif
                           class="min-h-[44px] px-2 py-1.5 rounded-lg flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 text-xs sm:text-sm transition-all whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-white text-[#164236] font-bold shadow-xs ring-1 ring-[#F2C96B]/80' : 'text-white/85 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>Petugas</span>
                        </a>
                    </div>
                </nav>
            @endif
        @endauth
    </header>

    <!-- Notifikasi Flash Message -->
    <div class="max-w-5xl mx-auto px-4 w-full pt-4 print:hidden">
        @if (session('success'))
            <div class="mb-4 p-4 rounded-xl bg-[#DCFCE7] border-2 border-[#86EFAC] text-[#15803D] text-sm sm:text-base font-semibold leading-relaxed">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-4 rounded-xl bg-[#FEE2E2] border-2 border-[#FCA5A5] text-[#B91C1C] text-sm sm:text-base font-semibold leading-relaxed">
                {{ session('error') }}
            </div>
        @endif
    </div>

    <!-- Konten Halaman Utama -->
    <main class="flex-1 max-w-5xl mx-auto px-4 py-4 sm:py-6 w-full print:max-w-none print:p-0">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Kaki Halaman (Footer) -->
    <footer class="bg-white border-t border-[#D6D3C9] py-5 mt-10">
        <div class="max-w-5xl mx-auto px-4 text-center text-sm text-[#374151]">
            Herlink &bull; Servis AC Masjid &amp; Musholla &bull; Layanan Perawatan Mandiri &bull; Terhubung WhatsApp &amp; Google Maps
        </div>
    </footer>

    <script>
        function syncFontScaleButton() {
            const isLarge = document.documentElement.classList.contains('font-large');

            const btn = document.getElementById('fontScaleToggle');
            const badge = document.getElementById('fontScaleBadge');
            const label = document.getElementById('fontScaleLabel');
            if (btn && badge && label) {
                btn.setAttribute('aria-pressed', isLarge ? 'true' : 'false');
                badge.textContent = isLarge ? 'A' : 'A+';
                label.textContent = isLarge ? 'Huruf Normal' : 'Huruf Besar';

                const normalClasses = ['bg-white/10', 'hover:bg-white/20', 'text-white', 'border-white/30'];
                const activeClasses = ['bg-[#FEF7E6]', 'hover:bg-[#FDEBC2]', 'text-[#925E12]', 'border-[#C68B2C]'];
                normalClasses.forEach((cls) => btn.classList.toggle(cls, !isLarge));
                activeClasses.forEach((cls) => btn.classList.toggle(cls, isLarge));

                badge.classList.toggle('bg-[#C68B2C]', !isLarge);
                badge.classList.toggle('bg-[#164236]', isLarge);
            }

            const mBtn = document.getElementById('mobileFontScaleToggle');
            const mBadge = document.getElementById('mobileFontScaleBadge');
            const mLabel = document.getElementById('mobileFontScaleLabel');
            const mStatus = document.getElementById('mobileFontScaleStatus');
            if (mBtn && mBadge && mLabel && mStatus) {
                mBtn.setAttribute('aria-pressed', isLarge ? 'true' : 'false');
                mBadge.textContent = isLarge ? 'A' : 'A+';
                mLabel.textContent = isLarge ? 'Huruf Normal' : 'Huruf Besar';
                mStatus.textContent = isLarge ? 'Aktif' : 'Normal';

                mBtn.classList.toggle('bg-[#FEF7E6]', isLarge);
                mBtn.classList.toggle('border-[#C68B2C]', isLarge);
                mBtn.classList.toggle('bg-white', !isLarge);
                mBtn.classList.toggle('border-[#D6D3C9]', !isLarge);

                mBadge.classList.toggle('bg-[#164236]', isLarge);
                mBadge.classList.toggle('bg-[#C68B2C]', !isLarge);

                mStatus.classList.toggle('bg-[#164236]', isLarge);
                mStatus.classList.toggle('text-white', isLarge);
                mStatus.classList.toggle('bg-[#F6F5F0]', !isLarge);
                mStatus.classList.toggle('text-[#374151]', !isLarge);
            }
        }

        function toggleGlobalFontScale() {
            const root = document.documentElement;
            const willBeLarge = !root.classList.contains('font-large');
            root.classList.toggle('font-large', willBeLarge);
            localStorage.setItem('servisac_font_scale', willBeLarge ? 'large' : 'normal');
            syncFontScaleButton();
        }

        syncFontScaleButton();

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
            el.setCustomValidity('Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit), contoh: 081234567890.');
            syncPhoneAria(el);
        }, true);
    </script>

</body>
</html>
