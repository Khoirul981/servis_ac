@extends('layouts.app', ['title' => 'Meja Operasional Admin - Herlink'])

@section('content')
<div class="space-y-5" @keydown.escape.window="if (activeLightboxUrl) { closeLightbox(); } else { showAssignModal = false; showPayModal = false; showPhotosModal = false; showCancelModal = false; showDeleteCancelledModal = false; showHistoryModal = false; }" x-data="{
    showAssignModal: false,
    showPayModal: false,
    showPhotosModal: false,
    showCancelModal: false,
    showDeleteCancelledModal: false,
    showHistoryModal: false,
    editingPayMethod: false,
    cancelReason: 'Order fiktif / nomor tidak dapat dikonfirmasi',
    deleteFakeMasjid: false,
    selectedOrder: null,
    activePhotos: [],
    activeOrderNumber: '',
    activeHistoryLogs: [],
    activeHistoryOrderNumber: '',
    activeHistoryMasjidName: '',
    activeLightboxUrl: '',
    lightboxCaption: '',
    assignDate: '',
    assignTime: 'Pagi (08:30 - 11:30 WIB)',
    assignTechId: '',
    techSchedules: [],
    loadingSchedules: false,
    minutesPerUnit: 40,
    slotCatalog: {
        0: { index: 0, duration: 180, label: 'Pagi' },
        1: { index: 1, duration: 120, label: 'Siang Ba\u0027da Dzuhur' },
        2: { index: 2, duration: 90, label: 'Sore Ba\u0027da Ashar' },
    },
    serviceSlotWindows: [
        { start: 510, end: 690 },
        { start: 780, end: 900 },
        { start: 960, end: 1050 },
    ],
    serviceTimeOptions: [
        'Pagi (08:30 - 11:30 WIB)',
        'Siang Ba\u0027da Dzuhur (13:00 - 15:00 WIB)',
        'Sore Ba\u0027da Ashar (16:00 - 17:30 WIB)',
    ],

    get isFlexibleRequest() {
        return (this.selectedOrder?.service_time || '').toLowerCase().includes('fleksibel');
    },

    get isDifferentPayer() {
        const normalize = (str) => String(str || '').trim().toLowerCase().replace(/\s+/g, ' ');
        const payer = normalize(this.selectedOrder?.payer_name);
        if (!payer) return false;
        return payer !== normalize(this.selectedOrder?.masjid?.pic_name);
    },

    normalizeDateYmd(value) {
        if (!value) return '';
        const str = String(value).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
            return str;
        }
        const parsed = new Date(str);
        if (!Number.isNaN(parsed.getTime())) {
            const y = parsed.getFullYear();
            const m = String(parsed.getMonth() + 1).padStart(2, '0');
            const d = String(parsed.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        }
        return str.split('T')[0];
    },

    formatOrderDateIndo(dateStr) {
        const ymd = this.normalizeDateYmd(dateStr);
        if (!ymd) return 'Belum ditentukan DKM';
        const parts = ymd.split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) {
            return ymd;
        }
        const localDate = new Date(parts[0], parts[1] - 1, parts[2]);
        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(localDate);
    },

    formatDuration(minutes) {
        const mins = Math.max(0, Number(minutes) || 0);
        const hours = Math.floor(mins / 60);
        const rem = mins % 60;
        if (hours === 0) return '\u00B1' + rem + ' menit';
        if (rem === 0) return '\u00B1' + hours + ' jam';
        return '\u00B1' + hours + ' jam ' + rem + ' menit';
    },

    parseServiceWindow(timeStr) {
        const text = String(timeStr || '').trim();
        if (!text || text.toLowerCase().includes('fleksibel')) return null;
        const range = text.match(/(\d{1,2})[:.](\d{2})\s*[-–—]\s*(\d{1,2})[:.](\d{2})/);
        if (range) {
            const start = parseInt(range[1], 10) * 60 + parseInt(range[2], 10);
            const end = parseInt(range[3], 10) * 60 + parseInt(range[4], 10);
            return { start, end: Math.max(start, end) };
        }
        const single = text.match(/(\d{1,2})[:.](\d{2})/);
        if (single) {
            const point = parseInt(single[1], 10) * 60 + parseInt(single[2], 10);
            for (const slot of this.serviceSlotWindows) {
                if (point >= slot.start && point <= slot.end) return { start: slot.start, end: slot.end };
            }
            return { start: point, end: point };
        }
        return null;
    },

    resolveSlotIndex(timeStr) {
        const window = this.parseServiceWindow(timeStr);
        if (!window) return null;
        const idx = this.serviceSlotWindows.findIndex(slot => slot.start === window.start && slot.end === window.end);
        return idx >= 0 ? idx : null;
    },

    taskConflictsWithTime(task, timeStr) {
        const target = this.parseServiceWindow(timeStr);
        if (!target || !task) return false;
        const taskWindow = task.service_window || this.parseServiceWindow(task.service_time);
        if (!taskWindow) return false;
        return target.start <= taskWindow.end && taskWindow.start <= target.end;
    },

    getSlotMeta(slotName) {
        if (this.slotCatalog[slotName]) return this.slotCatalog[slotName];
        const idx = this.resolveSlotIndex(slotName);
        return idx === null ? null : (this.slotCatalog[idx] || null);
    },

    get selectedOrderMinutes() {
        return (Number(this.selectedOrder?.ac_count) || 0) * this.minutesPerUnit;
    },

    get selectedTechSchedule() {
        if (!this.assignTechId) return null;
        return this.techSchedules.find(t => t.id == this.assignTechId) || null;
    },

    async openAssign(order) {
        const targetDate = this.normalizeDateYmd(order.service_date) || '{{ now()->toDateString() }}';
        const isFlex = (order.service_time || '').toLowerCase().includes('fleksibel');
        const targetTime = isFlex ? '' : (order.service_time || 'Pagi (08:30 - 11:30 WIB)');
        this.selectedOrder = order;
        this.assignDate = targetDate;
        this.assignTime = targetTime;
        this.assignTechId = order.technician_id || '';
        this.showAssignModal = true;
        this.$nextTick(() => {
            this.assignDate = targetDate;
            this.assignTime = targetTime;
        });
        await this.checkTechSchedules();
    },

    async checkTechSchedules() {
        if (!this.assignDate) return;
        this.loadingSchedules = true;
        try {
            const excludeId = this.selectedOrder ? this.selectedOrder.id : 0;
            const res = await fetch(`/admin/api/technician-schedule?date=${this.assignDate}&exclude_order_id=${excludeId}`);
            if (res.ok) {
                const data = await res.json();
                this.techSchedules = data.technicians || [];
            } else {
                window.showFetchError(res, 'Gagal memuat jadwal teknisi. Silakan coba lagi.');
            }
        } catch (e) {
            console.error(e);
            window.showToast('Gagal terhubung ke server saat memuat jadwal teknisi.', 'error', 7000);
        } finally {
            this.loadingSchedules = false;
        }
    },

    get selectedTechConflict() {
        if (!this.assignTechId || !this.assignTime) return null;
        const tech = this.techSchedules.find(t => t.id == this.assignTechId);
        if (!tech || !tech.tasks) return null;
        return tech.tasks.find(task => this.taskConflictsWithTime(task, this.assignTime)) || null;
    },

    get selectedTechOtherTasks() {
        if (!this.assignTechId || !this.assignTime) return [];
        const tech = this.techSchedules.find(t => t.id == this.assignTechId);
        if (!tech || !tech.tasks) return [];
        return tech.tasks.filter(task => !this.taskConflictsWithTime(task, this.assignTime));
    },

    get workloadWarnings() {
        if (this.selectedTechConflict) return [];
        const warnings = [];
        const orderUnits = Number(this.selectedOrder?.ac_count) || 0;
        const orderMinutes = this.selectedOrderMinutes;
        const currentSlot = this.getSlotMeta(this.assignTime);
        const tech = this.selectedTechSchedule;

        if (currentSlot && orderMinutes > currentSlot.duration) {
            warnings.push(
                'Unit AC cukup banyak (' + orderUnits + ' unit, estimasi ' + this.formatDuration(orderMinutes) + ') sehingga berisiko melewati batas sesi ' + currentSlot.label + ' (' + this.formatDuration(currentSlot.duration) + '). Pertimbangkan jeda sesi atau teknisi lain.'
            );
        }

        if (tech && currentSlot && tech.tasks) {
            if (orderMinutes > currentSlot.duration) {
                const nextTask = tech.tasks.find(task => {
                    const meta = this.getSlotMeta(task.service_time);
                    return meta && meta.index === currentSlot.index + 1;
                });
                if (nextTask) {
                    const nextMeta = this.getSlotMeta(nextTask.service_time);
                    warnings.push(
                        'Risiko molor ke sesi berikutnya: teknisi ini juga dijadwalkan di ' + nextTask.masjid_name + ' pada sesi ' + nextMeta.label + '.'
                    );
                }
            }

            const heavyPrevTask = tech.tasks.find(task => {
                const meta = this.getSlotMeta(task.service_time);
                return meta && meta.index === currentSlot.index - 1 && (Number(task.estimated_minutes) || 0) > meta.duration;
            });
            if (heavyPrevTask) {
                const prevMeta = this.getSlotMeta(heavyPrevTask.service_time);
                warnings.push(
                    'Risiko datang terlambat: tugas sebelumnya di ' + heavyPrevTask.masjid_name + ' (' + heavyPrevTask.ac_count + ' Unit AC, ' + this.formatDuration(heavyPrevTask.estimated_minutes) + ') berisiko melewati batas sesi ' + prevMeta.label + '.'
                );
            }

            const totalDailyUnits = (Number(tech.total_ac_units) || 0) + orderUnits;
            if (totalDailyUnits >= 8) {
                warnings.push(
                    'Beban harian teknisi cukup berat: total ' + totalDailyUnits + ' Unit AC dalam 1 hari (' + this.formatDuration(totalDailyUnits * this.minutesPerUnit) + ').'
                );
            }
        }

        return warnings;
    },

    getTechOptionLabel(tech) {
        const schedule = this.techSchedules.find(t => t.id == tech.id);
        if (!schedule) return tech.name + ' (' + tech.phone + ')';
        if (schedule.task_count === 0) {
            return tech.name + ' - Tersedia (0 Tugas)';
        }
        const unitInfo = (schedule.total_ac_units || 0) + ' Unit AC';
        const hasSlotConflict = schedule.tasks.some(task => this.taskConflictsWithTime(task, this.assignTime));
        if (hasSlotConflict) {
            return tech.name + ' - [BENTROK di Sesi Ini] (' + schedule.task_count + ' tugas \u2022 ' + unitInfo + ')';
        }
        return tech.name + ' - ' + schedule.task_count + ' tugas \u2022 ' + unitInfo + ' (Sesi ini kosong)';
    },

    paymentMethodLabel(method) {
        if (method === 'qris') return 'QRIS';
        if (method === 'cash') return 'Tunai (Cash)';
        return 'Transfer Bank';
    },

    // Teknisi sedang bentrok bila sudah punya tugas aktif di tanggal & sesi yang dipilih.
    techHasConflict(tech) {
        const schedule = this.techSchedules.find(t => t.id == tech.id);
        return !!(schedule && schedule.tasks && schedule.tasks.some(task => this.taskConflictsWithTime(task, this.assignTime)));
    },

    openPay(order) {
        if (!order.payment_method) {
            order.payment_method = 'transfer';
        }
        this.editingPayMethod = false;
        this.selectedOrder = order;
        this.showPayModal = true;
    },
    openPhotos(photos, orderNumber) {
        this.activePhotos = photos;
        this.activeOrderNumber = orderNumber;
        this.showPhotosModal = true;
    },
    openHistory(logs, orderNumber, masjidName) {
        this.activeHistoryLogs = Array.isArray(logs) ? logs : [];
        this.activeHistoryOrderNumber = orderNumber || '';
        this.activeHistoryMasjidName = masjidName || '';
        this.showHistoryModal = true;
    },
    openCancel(order) {
        this.selectedOrder = order;
        this.cancelReason = 'Order fiktif / nomor tidak dapat dikonfirmasi';
        this.showCancelModal = true;
    },
    openDeleteCancelled(order) {
        this.selectedOrder = order;
        this.deleteFakeMasjid = false;
        this.showDeleteCancelledModal = true;
    },
    openLightbox(url, caption) {
        this.activeLightboxUrl = url;
        this.lightboxCaption = caption || 'Pratinjau Foto';
    },
    closeLightbox() {
        this.activeLightboxUrl = '';
        this.lightboxCaption = '';
    }
}">

    <!-- Header Meja Admin Bersih Sesuai Panduan Section 5.3 -->
    <div class="bg-white rounded-xl border border-gray-200 p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Meja Kerja Operasional Servis AC</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Penjadwalan teknisi, pemantauan pekerjaan di masjid, dan verifikasi pelunasan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="px-3 py-1.5 bg-[#EBF2EE] text-[#1E3E34] font-semibold rounded-md border border-[#1E3E34]/20">
                {{ now()->translatedFormat('l, d F Y') }}
            </span>
            <span class="text-gray-500 font-medium">Petugas: <strong>{{ Auth::user()->name }}</strong></span>
            <form method="POST" action="{{ route('admin.demo.toggle') }}" class="inline">
                @csrf
                <input type="hidden" name="enabled" value="{{ $demoMode ? '0' : '1' }}">
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold rounded-md border transition-colors cursor-pointer {{ $demoMode ? 'bg-green-50 text-green-700 border-green-300 hover:bg-green-100' : 'bg-gray-50 text-gray-600 border-gray-300 hover:bg-gray-100' }}">
                    <span class="w-2 h-2 rounded-full {{ $demoMode ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                    Mode Demo: {{ $demoMode ? 'ON' : 'OFF' }}
                </button>
            </form>
        </div>
    </div>

    <!-- BILAH TAB STATUS: 1 BARIS HORIZONTAL DI MOBILE & 4 KOLOM RAPI DI DESKTOP -->
    <nav aria-label="Filter status pesanan"
         class="bg-white border border-[#D6D3C9] rounded-2xl p-1.5 shadow-xs"
         x-data="{
            thumbWidth: 100,
            thumbLeft: 0,
            hasOverflow: false,
            updateScrollIndicator() {
                const el = this.$refs.tabScroller;
                if (!el) return;
                const maxScroll = el.scrollWidth - el.clientWidth;
                if (maxScroll <= 1) {
                    this.hasOverflow = false;
                    this.thumbWidth = 100;
                    this.thumbLeft = 0;
                    return;
                }
                this.hasOverflow = true;
                const widthPct = Math.max(20, Math.min(100, (el.clientWidth / el.scrollWidth) * 100));
                this.thumbWidth = Number(widthPct.toFixed(2));
                const progress = Math.max(0, Math.min(1, el.scrollLeft / maxScroll));
                this.thumbLeft = Number((progress * (100 - widthPct)).toFixed(2));
            }
         }"
         x-init="$nextTick(() => {
            const active = $refs.tabScroller?.querySelector('[aria-current=page]');
            if (active) {
                active.scrollIntoView({ block: 'nearest', inline: 'nearest', container: 'nearest' });
            }
            updateScrollIndicator();
         })"
         @resize.window="updateScrollIndicator()">
        <div x-ref="tabScroller"
             @scroll="updateScrollIndicator()"
             class="tab-scroller flex flex-nowrap overflow-x-auto pb-2 md:pb-0 md:grid md:grid-cols-4 gap-1.5 text-xs sm:text-sm font-semibold">
            <a href="{{ route('admin.dashboard', ['tab' => 'pesanan_baru']) }}"
               @if($activeTab === 'pesanan_baru') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[42px] py-2 px-3 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'pesanan_baru' ? 'bg-[#164236] text-white font-bold shadow-xs' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Pesanan Baru</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'pesanan_baru' ? 'bg-white text-[#164236]' : 'bg-[#FEF3C7] text-[#92400E]' }}">
                    {{ $counts['pesanan_baru'] }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'berjalan']) }}"
               @if($activeTab === 'berjalan') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[42px] py-2 px-3 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'berjalan' ? 'bg-[#164236] text-white font-bold shadow-xs' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Sedang Berjalan</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'berjalan' ? 'bg-white text-[#164236]' : 'bg-[#E0F2FE] text-[#0369A1]' }}">
                    {{ $counts['berjalan'] }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'verifikasi_bukti']) }}"
               @if(in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar'])) aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[42px] py-2 px-3 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar']) ? 'bg-[#164236] text-white font-bold shadow-xs' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Verifikasi Bukti Foto</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar']) ? 'bg-white text-[#164236]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                    {{ $counts['verifikasi_bukti'] ?? ($counts['menunggu_bayar'] ?? 0) }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'selesai']) }}"
               @if($activeTab === 'selesai') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[42px] py-2 px-3 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'selesai' ? 'bg-[#164236] text-white font-bold shadow-xs' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Selesai &amp; Lunas</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'selesai' ? 'bg-white text-[#164236]' : 'bg-[#DCFCE7] text-[#15803D]' }}">
                    {{ $counts['selesai'] }}
                </span>
            </a>
        </div>

        <div x-show="hasOverflow"
             x-cloak
             aria-hidden="true"
             class="touch-slide-indicator mt-1.5 mx-1 h-1.5 rounded-full bg-[#E7E5DF] overflow-hidden relative">
            <div class="absolute inset-y-0 rounded-full bg-[#164236]"
                 :style="'width: ' + thumbWidth + '%; left: ' + thumbLeft + '%;'"></div>
        </div>
    </nav>

    <!-- PENCARIAN PESANAN PER TAB -->
    <div class="mb-4 bg-white rounded-2xl border border-[#D6D3C9] p-3 sm:p-3.5 shadow-xs">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-[#6B7280] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="Cari no. order, nama masjid, pengurus, teknisi, atau layanan..."
                       aria-label="Cari pesanan pada tab aktif"
                       class="w-full min-h-[44px] pl-10 pr-3.5 py-2 text-sm rounded-xl border border-[#A8A29E] bg-white text-[#111827] placeholder-[#6B7280] focus:border-[#164236] focus:outline-none">
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="flex-1 sm:flex-none min-h-[44px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm transition-colors cursor-pointer">
                    Cari
                </button>
                @if(!empty($search))
                    <a href="{{ route('admin.dashboard', ['tab' => $activeTab]) }}"
                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-semibold text-sm transition-colors text-decoration-none">
                        Reset
                    </a>
                @endif
            </div>
        </form>
        @if(!empty($search))
            <p class="mt-2 text-xs text-[#374151]">
                Menampilkan <strong class="text-[#164236]">{{ $orders->total() }}</strong> pesanan untuk kata kunci <strong class="text-[#111827]">"{{ $search }}"</strong> pada tab ini.
            </p>
        @endif
    </div>

    <!-- TAMPILAN MOBILE: KARTU PESANAN CLEAN & TERSTRUKTUR (md:hidden) -->
    <div class="md:hidden space-y-3.5">
        @forelse($orders as $order)
            @php
                $totalUnits = $order->serviceItems->isNotEmpty() ? $order->serviceItems->sum('quantity') : $order->ac_count;
                $accentTop = match ($order->status) {
                    'selesai' => 'border-t-[#15803D]',
                    'dijadwalkan', 'dikerjakan', 'menunggu_verifikasi' => 'border-t-[#0369A1]',
                    'menunggu_bayar' => 'border-t-[#C2410C]',
                    'batal' => 'border-t-[#B91C1C]',
                    default => 'border-t-[#C68B2C]',
                };
                $statusBadgeClass = match ($order->status) {
                    'pesanan_baru' => 'bg-[#FEF3C7] text-[#92400E] border-[#FCD34D]',
                    'dijadwalkan', 'dikerjakan', 'menunggu_verifikasi' => 'bg-[#E0F2FE] text-[#0369A1] border-[#BAE6FD]',
                    'pekerjaan_selesai' => 'bg-[#FEF7E6] text-[#925E12] border-[#C68B2C]/60',
                    'menunggu_bayar' => 'bg-[#FFEDD5] text-[#C2410C] border-[#FDBA74]',
                    'selesai' => 'bg-[#DCFCE7] text-[#15803D] border-[#86EFAC]',
                    'batal' => 'bg-[#FEE2E2] text-[#B91C1C] border-[#FCA5A5]',
                    default => 'bg-[#F6F5F0] text-[#374151] border-[#D6D3C9]',
                };
                $statusText = match ($order->status) {
                    'pekerjaan_selesai' => 'Nunggu Bukti Teknisi',
                    'menunggu_verifikasi' => 'Bukti Siap Diverifikasi',
                    default => $order->statusLabel(),
                };
                $paymentProofLabel = match ($order->payment_method) {
                    'transfer' => 'Bukti Transfer Tersedia',
                    'qris' => 'Bukti QRIS Tersedia',
                    'cash' => 'Bukti Tunai Tersedia',
                    default => 'Bukti Pembayaran Tersedia',
                };
                $showTrustBadge = in_array($order->status, [
                    \App\Models\Order::STATUS_PESANAN_BARU,
                    \App\Models\Order::STATUS_DIJADWALKAN,
                ], true);
                $trustBadge = $showTrustBadge ? $order->trustBadge() : null;
            @endphp

            <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 {{ $accentTop }} p-4 shadow-sm space-y-3.5">
                <!-- Baris Atas: No. Order, Status & Waktu Masuk -->
                <div class="space-y-1 pb-2.5 border-b border-[#E7E5DC]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono font-bold text-[#111827] text-sm whitespace-nowrap">{{ $order->order_number }}</span>
                        <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold border shrink-0 whitespace-nowrap {{ $statusBadgeClass }}">
                            {{ $statusText }}
                        </span>
                    </div>
                    <span class="text-xs text-[#374151] block">
                        Masuk: {{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB
                    </span>
                </div>

                <!-- Kartu Info Masjid, Pengurus & Jadwal Kunjungan -->
                <div class="rounded-xl bg-[#FAF9F6] border border-[#D6D3C9] divide-y divide-[#E7E5DC]">
                    <div class="px-3.5 py-2.5">
                        <strong class="text-base font-bold text-[#111827] block leading-snug">{{ $order->masjid->name }}</strong>
                        @if($trustBadge)
                            <div class="mt-1.5 mb-2.5">
                                <span title="{{ $trustBadge['description'] }}"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border text-[11px] font-bold leading-tight {{ $trustBadge['classes'] }}">
                                    @if($trustBadge['level'] === 'trusted')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    @elseif(in_array($trustBadge['level'], ['mismatch', 'warning'], true))
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                        </svg>
                                    @else
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                                        </svg>
                                    @endif
                                    <span>{{ $trustBadge['label'] }}</span>
                                </span>
                            </div>
                        @endif
                        <p class="{{ $trustBadge ? '' : 'mt-1' }} text-xs sm:text-sm text-[#374151] leading-snug">{{ $order->masjid->address }}</p>
                    </div>

                    <div class="px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-[#374151]">Pengurus DKM</span>
                            <strong class="block text-sm font-bold text-[#111827]">{{ $order->masjid->pic_name }}</strong>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-[#D6D3C9] text-xs font-mono font-semibold text-[#111827] shrink-0">
                            {{ $order->masjid->pic_phone }}
                        </span>
                    </div>

                    <div class="px-3.5 py-2.5 space-y-0.5">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-[#374151]">Jadwal Kunjungan</span>
                        <strong class="block text-sm font-bold text-[#111827]">
                            {{ $order->service_date ? $order->service_date->locale('id')->translatedFormat('l, d F Y') : 'Belum dijadwalkan' }}
                        </strong>
                        <span class="block text-xs text-[#374151] font-medium">
                            {{ $order->service_time ?? 'Fleksibel' }}
                        </span>
                    </div>
                </div>

                <!-- Pekerjaan Servis Terstruktur -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#374151]">Pekerjaan Servis</span>
                        <span class="px-2 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold whitespace-nowrap">
                            {{ $totalUnits }} Unit AC
                        </span>
                    </div>

                    @if($order->serviceItems->isNotEmpty())
                        <div class="rounded-xl border border-[#E7E5DC] bg-white divide-y divide-[#E7E5DC] overflow-hidden">
                            @foreach($order->serviceItems as $sItem)
                                <div class="px-3 py-2 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/50 text-xs font-bold shrink-0">
                                                {{ $sItem->quantity }}x {{ $sItem->ac_type }}
                                            </span>
                                            <strong class="text-sm font-bold text-[#111827]">{{ $sItem->service_category }}</strong>
                                        </div>
                                        @if($sItem->room_name)
                                            <span class="block text-xs text-[#374151] mt-0.5">Ruang: {{ $sItem->room_name }}</span>
                                        @endif
                                    </div>
                                    <span class="text-xs sm:text-sm font-bold text-[#164236] shrink-0 whitespace-nowrap">
                                        Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-3 py-2.5 rounded-xl border border-[#E7E5DC] bg-white text-sm text-[#111827] font-medium">
                            {{ $order->dkm_complaint }}
                        </div>
                    @endif

                    @if($order->additional_amount > 0)
                        <div class="px-3 py-2.5 rounded-xl border border-[#C68B2C]/40 bg-[#FEF7E6]/55 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#925E12] uppercase tracking-wider">+ Tambahan Suku Cadang</span>
                                <strong class="text-[#925E12] whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                            </div>
                            @if($order->spareparts->isNotEmpty())
                                <ul class="text-[#374151] space-y-0.5">
                                    @foreach($order->spareparts as $part)
                                        <li>{{ $part->quantity }}x {{ $part->item_name }}</li>
                                    @endforeach
                                </ul>
                            @elseif($order->additional_notes)
                                <p class="text-[#374151]">{{ $order->additional_notes }}</p>
                            @endif
                        </div>
                    @endif

                    @if($order->additional_amount == 0 && !empty($order->additional_notes))
                        @php
                            $hasMismatchNote = str_contains($order->additional_notes, '[Catatan pemesan:');
                        @endphp
                        <div class="px-3 py-2 rounded-xl border text-xs leading-relaxed {{ $hasMismatchNote ? 'bg-[#FEF2F2] border-[#FCA5A5] text-[#991B1B]' : 'bg-[#FAF9F6] border-[#E7E5DC] text-[#374151]' }}">
                            <strong class="block text-[11px] uppercase tracking-wider mb-0.5">{{ $hasMismatchNote ? 'Perbedaan Data Pemesan' : 'Catatan Tambahan' }}</strong>
                            <span>{{ $order->additional_notes }}</span>
                        </div>
                    @endif

                    @if($order->photos->isNotEmpty() || $order->payment_proof)
                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            @if($order->photos->isNotEmpty())
                                <button type="button"
                                        @click="openPhotos({{ Js::from($order->photos) }}, '{{ $order->order_number }}')"
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-[#D6D3C9] hover:border-[#164236] hover:bg-[#EBF2EE] text-[#111827] font-bold text-xs cursor-pointer transition-colors">
                                    <svg class="w-3.5 h-3.5 text-[#164236] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                    </svg>
                                    <span>{{ $order->photos->count() }} Foto Bukti Pekerjaan</span>
                                </button>
                            @endif
                            @if($order->payment_proof)
                                <button type="button"
                                        @if($order->isPaid())
                                            @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', '{{ $paymentProofLabel }} - {{ $order->order_number }}')"
                                        @else
                                            @click="openPay({{ Js::from($order) }})"
                                        @endif
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#E0F2FE] border border-[#7DD3FC] hover:bg-[#BAE6FD] text-[#0369A1] font-bold text-xs cursor-pointer transition-colors">
                                    @if($order->payment_method === 'cash')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                                        </svg>
                                    @elseif($order->payment_method === 'qris')
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z" />
                                        </svg>
                                    @else
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                        </svg>
                                    @endif
                                    <span>{{ $paymentProofLabel }}</span>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Teknisi & Total Biaya -->
                <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-[#E7E5DC] text-sm">
                    <div class="min-w-0">
                        <span class="block text-xs text-[#374151]">Teknisi:</span>
                        @if($order->technician)
                            <strong class="text-[#111827] block truncate">{{ $order->technician->name }}</strong>
                        @else
                            <strong class="text-[#925E12]">Belum ditugaskan</strong>
                        @endif
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-xs text-[#374151]">Total Biaya:</span>
                        <strong class="text-base text-[#164236] whitespace-nowrap">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</strong>
                        @if($order->isPaid())
                            <span class="block text-[11px] font-bold text-[#15803D]">Lunas &bull; {{ $order->paymentMethodLabel() }}</span>
                        @endif
                    </div>
                </div>

                <!-- Tombol Aksi Mobile -->
                @php
                    $mobileHistoryPayload = $order->activityLogs->map(fn (\App\Models\ActivityLog $log): array => $log->toModalArray())->values();
                    $mobileHasServiceAdjustment = $order->activityLogs->contains('category', \App\Models\ActivityLog::CATEGORY_SERVICE);
                @endphp
                <div class="pt-2.5 border-t border-[#E7E5DC] space-y-2">
                    @if($order->status === 'pesanan_baru')
                        <div class="w-full space-y-2">
                            <button type="button"
                                    @click="openAssign({{ Js::from($order) }})"
                                    class="btn-cta-sheen w-full min-h-[46px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm transition-colors cursor-pointer whitespace-nowrap">
                                Tugaskan Teknisi
                            </button>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ $order->waVerificationUrl() }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#86EFAC] bg-[#DCFCE7]/75 hover:bg-[#DCFCE7] text-[#15803D] text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-1.5 text-decoration-none transition-colors whitespace-nowrap">
                                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                                    </svg>
                                    <span>Konfirmasi WA</span>
                                </a>
                                <button type="button"
                                        @click="openCancel({{ Js::from($order) }})"
                                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs sm:text-sm font-bold cursor-pointer transition-colors whitespace-nowrap">
                                    Batal
                                </button>
                            </div>
                        </div>
                    @elseif($order->status === 'dijadwalkan')
                        <div class="w-full space-y-2">
                            <button type="button"
                                    @click="openAssign({{ Js::from($order) }})"
                                    class="w-full min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors cursor-pointer whitespace-nowrap">
                                Ubah Jadwal
                            </button>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ $order->waVerificationUrl() }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#86EFAC] bg-[#DCFCE7]/75 hover:bg-[#DCFCE7] text-[#15803D] text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-1.5 text-decoration-none transition-colors whitespace-nowrap">
                                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                                    </svg>
                                    <span>Konfirmasi WA</span>
                                </a>
                                <button type="button"
                                        @click="openCancel({{ Js::from($order) }})"
                                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs sm:text-sm font-bold cursor-pointer transition-colors whitespace-nowrap">
                                    Batal
                                </button>
                            </div>
                        </div>
                    @elseif($order->status === 'dikerjakan')
                        <span class="w-full min-h-[42px] inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#E0F2FE]/70 text-[#0369A1] border border-[#BAE6FD] font-bold text-xs sm:text-sm text-center">
                            Sedang Dikerjakan di Lokasi
                        </span>
                    @elseif(in_array($order->status, ['menunggu_verifikasi', 'menunggu_bayar']))
                        <button type="button"
                                @click="openPay({{ Js::from($order) }})"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm transition-colors cursor-pointer">
                            Verifikasi Bukti
                        </button>
                    @elseif($order->status === 'pekerjaan_selesai')
                        <span class="w-full min-h-[40px] inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/50 text-xs sm:text-sm font-bold">
                            Menunggu Teknisi
                        </span>
                    @elseif($order->status === 'selesai')
                        <a href="{{ route('admin.order.receipt', $order->id) }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-[#164236]/40 bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] font-bold text-sm transition-colors text-decoration-none">
                            Lihat Kuitansi
                        </a>
                    @elseif($order->status === 'batal')
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[#B91C1C]">Pesanan Dibatalkan</span>
                            <button type="button"
                                    @click="openDeleteCancelled({{ Js::from($order) }})"
                                    class="min-h-[44px] px-3.5 py-1.5 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs font-bold cursor-pointer transition-colors whitespace-nowrap">
                                Hapus Fiktif
                            </button>
                        </div>
                    @endif

                    <button type="button"
                            @click="openHistory({{ Js::from($mobileHistoryPayload) }}, {{ Js::from($order->order_number) }}, {{ Js::from($order->masjid->name ?? '') }})"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-2 cursor-pointer transition-colors {{ $mobileHasServiceAdjustment ? 'border-[#C68B2C]/70 bg-[#FEF7E6] hover:bg-[#FDEBC2] text-[#925E12]' : 'border-[#D6D3C9] bg-[#FAF9F6] hover:bg-[#FEF7E6] text-[#374151] hover:text-[#925E12]' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>Riwayat Pesanan</span>
                        @if($mobileHistoryPayload->isNotEmpty())
                            <span class="px-1.5 py-0.5 rounded-md bg-white border border-current/25 text-xs font-extrabold leading-none">
                                {{ $mobileHistoryPayload->count() }}
                            </span>
                        @endif
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-[#D6D3C9] p-10 text-center text-[#374151] text-base font-medium space-y-3">
                @if(!empty($search))
                    <p>Tidak ditemukan pesanan untuk pencarian <strong class="text-[#111827]">"{{ $search }}"</strong> pada tab ini.</p>
                    <a href="{{ route('admin.dashboard', ['tab' => $activeTab]) }}"
                       class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-semibold text-sm text-decoration-none">
                        Reset Pencarian
                    </a>
                @else
                    <p>Tidak ada data pesanan pada tab ini.</p>
                @endif
            </div>
        @endforelse
    </div>

    <!-- TAMPILAN DESKTOP / TABLET: TABEL DATA LEGA & CLEAN (hidden md:block) -->
    <div class="hidden md:block bg-white rounded-2xl border border-[#D6D3C9] overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FAF9F6] border-b border-[#D6D3C9] text-[#374151] font-bold uppercase text-xs tracking-wider whitespace-nowrap">
                    <tr>
                        <th class="py-3.5 px-4">No. Order &amp; Masuk</th>
                        <th class="py-3.5 px-4">Masjid &amp; Pengurus</th>
                        <th class="py-3.5 px-4">Jadwal &amp; Layanan Servis</th>
                        <th class="py-3.5 px-4">Teknisi Bertugas</th>
                        <th class="py-3.5 px-4 text-right">Total Biaya</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E7E5DC]">
                    @forelse($orders as $order)
                        @php
                            $totalUnits = $order->serviceItems->isNotEmpty() ? $order->serviceItems->sum('quantity') : $order->ac_count;
                            $paymentProofLabel = match ($order->payment_method) {
                                'transfer' => 'Bukti Transfer Tersedia',
                                'qris' => 'Bukti QRIS Tersedia',
                                'cash' => 'Bukti Tunai Tersedia',
                                default => 'Bukti Pembayaran Tersedia',
                            };
                            $showTrustBadge = in_array($order->status, [
                                \App\Models\Order::STATUS_PESANAN_BARU,
                                \App\Models\Order::STATUS_DIJADWALKAN,
                            ], true);
                            $trustBadge = $showTrustBadge ? $order->trustBadge() : null;
                            $desktopHistoryPayload = $order->activityLogs->map(fn (\App\Models\ActivityLog $log): array => $log->toModalArray())->values();
                            $desktopHasServiceAdjustment = $order->activityLogs->contains('category', \App\Models\ActivityLog::CATEGORY_SERVICE);
                        @endphp
                        <tr class="hover:bg-[#FAF9F6] transition-colors align-top">

                            <!-- No. Order -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-[#111827] block text-sm">{{ $order->order_number }}</span>
                                <span class="text-[#374151] text-xs block mt-0.5">{{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                            </td>

                            <!-- Masjid & Kontak -->
                            <td class="py-4 px-4 min-w-[200px] max-w-[240px]">
                                <strong class="text-sm sm:text-base font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                                @if($trustBadge)
                                    <div class="mt-1.5 mb-2.5">
                                        <span title="{{ $trustBadge['description'] }}"
                                              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border text-[11px] font-bold leading-tight {{ $trustBadge['classes'] }}">
                                            @if($trustBadge['level'] === 'trusted')
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                            @elseif(in_array($trustBadge['level'], ['mismatch', 'warning'], true))
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                                </svg>
                                            @else
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                                                </svg>
                                            @endif
                                            <span>{{ $trustBadge['label'] }}</span>
                                        </span>
                                    </div>
                                @endif
                                <span class="text-[#374151] text-xs block {{ $trustBadge ? '' : 'mt-1' }} leading-snug">{{ $order->masjid->address }}</span>
                                <span class="text-[#111827] text-xs block mt-1.5 font-medium">{{ $order->masjid->pic_name }} &bull; <span class="font-mono">{{ $order->masjid->pic_phone }}</span></span>
                            </td>

                            <!-- Jadwal & Layanan -->
                            <td class="py-4 px-4 min-w-[260px] space-y-2">
                                <div class="text-xs leading-snug">
                                    <span class="font-bold text-[#164236] block">
                                        {{ $order->service_date ? $order->service_date->locale('id')->translatedFormat('l, d F Y') : 'Tanggal belum dijadwalkan' }}
                                    </span>
                                    <span class="text-[#374151]">
                                        {{ $order->service_time ?? 'Fleksibel' }} &bull; {{ $totalUnits }} Unit AC
                                    </span>
                                </div>

                                @if($order->serviceItems->isNotEmpty())
                                    <ul class="space-y-1 text-xs">
                                        @foreach($order->serviceItems as $sItem)
                                            <li class="flex flex-wrap items-center gap-1.5 text-[#111827]">
                                                <span class="px-1.5 py-0.5 rounded bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/40 font-bold">
                                                    {{ $sItem->quantity }}x {{ $sItem->ac_type }}
                                                </span>
                                                <span class="font-semibold">{{ $sItem->service_category }}</span>
                                                @if($sItem->room_name)
                                                    <span class="text-[#374151]">({{ $sItem->room_name }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="font-semibold text-[#111827] text-xs sm:text-sm block">{{ $order->dkm_complaint }}</span>
                                @endif

                                @if($order->additional_amount > 0)
                                    <span class="block text-xs text-[#925E12] font-bold">
                                        + Sparepart: {{ $order->spareparts->isNotEmpty() ? $order->spareparts->map(fn ($p) => $p->quantity . 'x ' . $p->item_name)->implode(', ') : $order->additional_notes }}
                                    </span>
                                @elseif(!empty($order->additional_notes))
                                    @php
                                        $hasMismatchNote = str_contains($order->additional_notes, '[Catatan pemesan:');
                                    @endphp
                                    <span class="block text-xs px-2.5 py-1.5 rounded-lg border leading-snug {{ $hasMismatchNote ? 'bg-[#FEF2F2] border-[#FCA5A5] text-[#991B1B]' : 'bg-[#FAF9F6] border-[#E7E5DC] text-[#374151]' }}">
                                        <strong>{{ $hasMismatchNote ? 'Perbedaan Data:' : 'Catatan:' }}</strong> {{ $order->additional_notes }}
                                    </span>
                                @endif

                                @if($order->photos->isNotEmpty() || $order->payment_proof)
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @if($order->photos->isNotEmpty())
                                            <button type="button"
                                                    @click="openPhotos({{ Js::from($order->photos) }}, '{{ $order->order_number }}')"
                                                    class="min-h-[44px] inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] hover:border-[#164236] hover:bg-[#EBF2EE] text-[#111827] font-bold text-xs cursor-pointer transition-colors">
                                                <svg class="w-3.5 h-3.5 text-[#164236] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                                </svg>
                                                <span>{{ $order->photos->count() }} Foto Bukti Pekerjaan</span>
                                            </button>
                                        @endif
                                        @if($order->payment_proof)
                                            <button type="button"
                                                    @if($order->isPaid())
                                                        @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', '{{ $paymentProofLabel }} - {{ $order->order_number }}')"
                                                    @else
                                                        @click="openPay({{ Js::from($order) }})"
                                                    @endif
                                                    class="min-h-[44px] inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#E0F2FE] border border-[#7DD3FC] text-[#0369A1] hover:bg-[#BAE6FD] font-bold text-xs cursor-pointer transition-colors">
                                                @if($order->payment_method === 'cash')
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                                                    </svg>
                                                @elseif($order->payment_method === 'qris')
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z" />
                                                    </svg>
                                                @else
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                                    </svg>
                                                @endif
                                                <span>{{ $paymentProofLabel }}</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <!-- Teknisi -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if($order->technician)
                                    <span class="font-bold text-[#111827] block">{{ $order->technician->name }}</span>
                                    <span class="text-[#374151] text-xs font-mono">{{ $order->technician->phone }}</span>
                                @else
                                    <span class="text-[#925E12] font-bold text-sm">Belum ditugaskan</span>
                                @endif
                            </td>

                            <!-- Total Biaya -->
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <span class="font-bold text-base text-[#164236] block">
                                    Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                                </span>
                                @if($order->additional_amount > 0)
                                    <span class="text-xs text-[#374151] block">Dasar: Rp {{ number_format($order->base_amount, 0, ',', '.') }}</span>
                                @endif
                                @if($order->isPaid())
                                    <span class="text-xs font-bold text-[#15803D] block">{{ $order->paymentMethodLabel() }}</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold border
                                    {{ $order->status === 'pesanan_baru' ? 'bg-[#FEF3C7] text-[#92400E] border-[#FCD34D]' : '' }}
                                    {{ in_array($order->status, ['dijadwalkan', 'dikerjakan']) ? 'bg-[#E0F2FE] text-[#0369A1] border-[#BAE6FD]' : '' }}
                                    {{ $order->status === 'pekerjaan_selesai' ? 'bg-[#FEF7E6] text-[#925E12] border-[#C68B2C]/60' : '' }}
                                    {{ $order->status === 'menunggu_verifikasi' ? 'bg-[#E0F2FE] text-[#0369A1] border-[#BAE6FD]' : '' }}
                                    {{ $order->status === 'menunggu_bayar' ? 'bg-[#FFEDD5] text-[#C2410C] border-[#FDBA74]' : '' }}
                                    {{ $order->status === 'selesai' ? 'bg-[#DCFCE7] text-[#15803D] border-[#86EFAC]' : '' }}
                                    {{ $order->status === 'batal' ? 'bg-[#FEE2E2] text-[#B91C1C] border-[#FCA5A5]' : '' }}">
                                    @if($order->status === 'pekerjaan_selesai')
                                        Nunggu Bukti Teknisi
                                    @elseif($order->status === 'menunggu_verifikasi')
                                        Bukti Siap Diverifikasi
                                    @else
                                        {{ $order->statusLabel() }}
                                    @endif
                                </span>
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="py-4 px-4 text-right">
                                <div class="w-[198px] ml-auto flex flex-col items-stretch gap-1.5">
                                    @if($order->status === 'pesanan_baru')
                                        <button type="button" 
                                                @click="openAssign({{ Js::from($order) }})"
                                                class="px-3 py-1.5 rounded-md bg-[#1E3E34] hover:bg-[#142B24] text-white font-medium text-xs transition-colors cursor-pointer">
                                            Tugaskan
                                        </button>
                                        <form method="POST" action="{{ route('admin.order.cancel', $order->id) }}" data-confirm='{ "title": "Batalkan Pesanan", "message": "Batalkan pesanan ini?", "confirmLabel": "Ya, batalkan", "cancelLabel": "Batal" }' class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-1.5 text-gray-500 hover:text-red-700 text-xs font-medium cursor-pointer">
                                                Batal
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <a href="{{ $order->waVerificationUrl() }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="flex-1 min-h-[36px] px-2.5 py-1 rounded-xl border border-[#86EFAC] bg-[#DCFCE7]/75 hover:bg-[#DCFCE7] text-[#15803D] font-bold text-xs inline-flex items-center justify-center gap-1 text-decoration-none transition-colors whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                                                    </svg>
                                                    <span>Konfirmasi WA</span>
                                                </a>
                                                <button type="button"
                                                        @click="openCancel({{ Js::from($order) }})"
                                                        class="shrink-0 min-h-[36px] px-3 py-1 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs font-bold cursor-pointer transition-colors whitespace-nowrap">
                                                    Batal
                                                </button>
                                            </div>
                                        </div>
                                    @elseif($order->status === 'dijadwalkan')
                                        <div class="w-full space-y-1.5">
                                            <button type="button"
                                                    @click="openAssign({{ Js::from($order) }})"
                                                    class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm inline-flex items-center justify-center transition-colors cursor-pointer whitespace-nowrap">
                                                Ubah Jadwal
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <a href="{{ $order->waVerificationUrl() }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="flex-1 min-h-[36px] px-2.5 py-1 rounded-xl border border-[#86EFAC] bg-[#DCFCE7]/75 hover:bg-[#DCFCE7] text-[#15803D] font-bold text-xs inline-flex items-center justify-center gap-1 text-decoration-none transition-colors whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                                                    </svg>
                                                    <span>Konfirmasi WA</span>
                                                </a>
                                                <button type="button"
                                                        @click="openCancel({{ Js::from($order) }})"
                                                        class="shrink-0 min-h-[36px] px-3 py-1 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs font-bold cursor-pointer transition-colors whitespace-nowrap">
                                                    Batal
                                                </button>
                                            </div>
                                        </div>
                                    @elseif($order->status === 'dikerjakan')
                                        <span class="w-full inline-flex items-center justify-center px-3 py-1.5 rounded-xl bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-bold text-xs whitespace-nowrap text-center">
                                            Sedang Dikerjakan di Lokasi
                                        </span>
                                    @elseif(in_array($order->status, ['menunggu_verifikasi', 'menunggu_bayar']))
                                        <button type="button"
                                                @click="openPay({{ Js::from($order) }})"
                                                class="w-full min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-xs sm:text-sm inline-flex items-center justify-center transition-colors cursor-pointer whitespace-nowrap">
                                            Verifikasi Bukti
                                        </button>
                                    @elseif($order->status === 'pekerjaan_selesai')
                                        <span class="w-full min-h-[38px] inline-flex items-center justify-center px-3 py-1.5 rounded-xl bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/50 text-xs font-bold whitespace-nowrap text-center">
                                            Menunggu Teknisi
                                        </span>
                                    @elseif($order->status === 'selesai')
                                        <a href="{{ route('admin.order.receipt', $order->id) }}"
                                           class="w-full min-h-[38px] inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl border border-[#164236]/40 bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] font-bold text-xs sm:text-sm transition-colors text-decoration-none whitespace-nowrap">
                                            Kuitansi
                                        </a>
                                    @elseif($order->status === 'batal')
                                        <button type="button"
                                                @click="openDeleteCancelled({{ Js::from($order) }})"
                                                class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-xs inline-flex items-center justify-center transition-colors cursor-pointer whitespace-nowrap">
                                            Hapus Fiktif
                                        </button>
                                    @endif

                                    <button type="button"
                                            @click="openHistory({{ Js::from($desktopHistoryPayload) }}, {{ Js::from($order->order_number) }}, {{ Js::from($order->masjid->name ?? '') }})"
                                            class="w-full min-h-[36px] px-3 py-1.5 rounded-xl border text-xs font-bold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap {{ $desktopHasServiceAdjustment ? 'border-[#C68B2C]/70 bg-[#FEF7E6] hover:bg-[#FDEBC2] text-[#925E12]' : 'border-[#D6D3C9] bg-[#FAF9F6] hover:bg-[#FEF7E6] text-[#374151] hover:text-[#925E12]' }}">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        <span>Riwayat</span>
                                        @if($desktopHistoryPayload->isNotEmpty())
                                            <span class="px-1.5 py-0.5 rounded bg-white border border-current/25 text-[11px] font-extrabold leading-none">
                                                {{ $desktopHistoryPayload->count() }}
                                            </span>
                                        @endif
                                    </button>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[#374151] text-base font-medium">
                                @if(!empty($search))
                                    <div class="space-y-3">
                                        <p>Tidak ditemukan pesanan untuk pencarian <strong class="text-[#111827]">"{{ $search }}"</strong> pada tab ini.</p>
                                        <a href="{{ route('admin.dashboard', ['tab' => $activeTab]) }}"
                                           class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-semibold text-sm text-decoration-none">
                                            Reset Pencarian
                                        </a>
                                    </div>
                                @else
                                    Tidak ada data pesanan pada tab ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginasi -->
    <div>
        {{ $orders->links() }}
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL PENUGASAN TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showAssignModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50">
        <div @click.away="showAssignModal = false"
             class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">

            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E7E5DC]">
                <h3 class="text-base sm:text-lg font-bold text-[#111827]">
                    Penugasan Teknisi &amp; Jadwal Servis
                </h3>
                <button type="button"
                        @click="showAssignModal = false"
                        aria-label="Tutup modal penugasan"
                        class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id + '/assign'" method="POST" class="space-y-4">
                    @csrf

                    <div class="p-3.5 bg-[#FAF9F6] rounded-xl border border-[#D6D3C9] text-sm space-y-2">
                        <div>
                            <span class="text-[#374151] block text-[11px] font-bold uppercase tracking-wider">Masjid</span>
                            <strong class="text-[#111827] text-base block" x-text="selectedOrder.masjid.name"></strong>
                        </div>

                        <template x-if="selectedOrder.service_items && selectedOrder.service_items.length > 0">
                            <ul class="space-y-1 text-xs border-t border-[#E7E5DC] pt-2">
                                <template x-for="item in selectedOrder.service_items" :key="item.id">
                                    <li class="flex flex-wrap items-center gap-1.5 text-[#111827]">
                                        <span class="px-1.5 py-0.5 rounded bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/40 font-bold" x-text="item.quantity + 'x ' + item.ac_type"></span>
                                        <span class="font-semibold" x-text="item.service_category"></span>
                                        <span class="text-[#374151]" x-show="item.room_name" x-text="'(' + item.room_name + ')'"></span>
                                    </li>
                                </template>
                            </ul>
                        </template>
                        <template x-if="!selectedOrder.service_items || selectedOrder.service_items.length === 0">
                            <span class="text-[#374151] block text-xs" x-text="selectedOrder.ac_count + ' Unit AC • ' + selectedOrder.dkm_complaint"></span>
                        </template>

                        <div class="pt-2 border-t border-[#E7E5DC] flex flex-col gap-0.5 text-xs">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#374151]">Jadwal Kunjungan Pilihan DKM</span>
                            <span class="font-bold text-[#111827]" x-text="formatOrderDateIndo(selectedOrder.service_date) + ' • ' + (selectedOrder.service_time || 'Fleksibel')"></span>
                        </div>

                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold"
                              x-text="'Estimasi pengerjaan: ' + formatDuration(selectedOrderMinutes) + ' (\u00B140 menit/unit)'"></span>
                    </div>

                    <!-- Tanggal Servis -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Tanggal Kedatangan:</label>
                        <input type="date" name="service_date" required
                               x-model="assignDate"
                               @change="checkTechSchedules()"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                    </div>

                    <!-- Jam Servis -->
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Sesi Jam Kedatangan:</label>
                        <select name="service_time" required x-model="assignTime" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                            <option value="" disabled x-show="isFlexibleRequest || !assignTime">-- Pilih Sesi Jam Pasti --</option>
                            <option value="Pagi (08:30 - 11:30 WIB)">Pagi (08:30 - 11:30 WIB)</option>
                            <option value="Siang Ba'da Dzuhur (13:00 - 15:00 WIB)">Siang Ba'da Dzuhur (13:00 - 15:00 WIB)</option>
                            <option value="Sore Ba'da Ashar (16:00 - 17:30 WIB)">Sore Ba'da Ashar (16:00 - 17:30 WIB)</option>
                            <template x-if="selectedOrder?.service_time && !isFlexibleRequest && !serviceTimeOptions.includes(selectedOrder.service_time)">
                                <option :value="selectedOrder.service_time" x-text="selectedOrder.service_time"></option>
                            </template>
                        </select>
                        <p x-show="isFlexibleRequest" x-cloak class="px-3 py-2 rounded-xl bg-[#FEF7E6] border border-[#C68B2C]/55 text-xs font-semibold text-[#925E12] leading-relaxed">
                            DKM memilih waktu fleksibel. Silakan tentukan sesi jam kedatangan pasti (Pagi, Siang, atau Sore) sesuai ketersediaan teknisi.
                        </p>
                    </div>

                    <!-- Pilih Teknisi -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-bold text-[#111827]">Pilih Teknisi Lapangan:</label>
                            <span x-show="loadingSchedules" class="text-xs text-[#374151] italic">Memeriksa jadwal...</span>
                        </div>
                        <select name="technician_id" required x-model="assignTechId"
                                class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border text-sm sm:text-base text-[#111827] outline-none bg-white transition-colors"
                                :class="selectedTechConflict ? 'border-red-500 focus:border-red-600' : 'border-[#A8A29E] focus:border-[#164236]'">
                            <option value="">-- Pilih Teknisi --</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}" 
                                        :disabled="techHasConflict({{ Js::from($tech) }})"
                                        x-text="getTechOptionLabel({{ Js::from($tech) }})">
                                    {{ $tech->name }} ({{ $tech->phone }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- KOTAK STATUS JADWAL & INDIKATOR BENTROK -->
                    <div class="space-y-2 pt-1">
                        <!-- Peringatan Bentrok Jadwal -->
                        <div x-show="selectedTechConflict" x-cloak class="p-3.5 bg-[#FEE2E2] border border-[#FCA5A5] rounded-xl text-xs sm:text-sm text-[#B91C1C] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="font-bold block">Peringatan: Jadwal Bentrok!</strong>
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-red-700 text-white">BENTROK</span>
                            </div>
                            <p class="leading-relaxed">
                                Teknisi ini sudah memiliki jadwal servis di <strong x-text="selectedTechConflict ? selectedTechConflict.masjid_name : ''"></strong> pada sesi <strong x-text="assignTime"></strong>.
                            </p>
                            <span class="block text-xs font-semibold">
                                * Tombol simpan dinonaktifkan. Silakan pilih sesi jam lain atau teknisi yang tersedia.
                            </span>
                        </div>

                        <!-- Jadwal Lain di Hari Tersebut Tapi Beda Sesi (Aman) -->
                        <div x-show="!selectedTechConflict && selectedTechOtherTasks.length > 0" x-cloak class="p-3.5 bg-[#E0F2FE] border border-[#BAE6FD] rounded-xl text-xs sm:text-sm text-[#0369A1] space-y-1.5">
                            <strong class="font-bold block">Info Jadwal Teknisi di Hari Ini:</strong>
                            <ul class="list-disc list-inside text-xs space-y-0.5">
                                <template x-for="task in selectedTechOtherTasks" :key="task.order_id">
                                    <li>
                                        <span x-text="task.service_time + ' di ' + task.masjid_name + ' (' + task.ac_count + ' Unit AC, ' + formatDuration(task.estimated_minutes) + ')'"></span>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="assignTime" class="text-xs font-medium">
                                Sesi <strong x-text="assignTime"></strong> masih aman dan tersedia untuk ditugaskan.
                            </p>
                        </div>

                        <!-- Peringatan Estimasi Durasi & Beban Unit AC (Soft Warning) -->
                        <div x-show="!selectedTechConflict && workloadWarnings.length > 0" x-cloak class="p-3.5 bg-[#FEF7E6] border border-[#C68B2C]/60 rounded-xl text-xs sm:text-sm text-[#925E12] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="font-bold block">Perhatian Estimasi Durasi &amp; Beban Unit</strong>
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-[#925E12] text-white shrink-0">PERINGATAN</span>
                            </div>
                            <ul class="list-disc list-inside text-xs space-y-1">
                                <template x-for="(warning, idx) in workloadWarnings" :key="idx">
                                    <li x-text="warning"></li>
                                </template>
                            </ul>
                            <span class="block text-xs font-semibold">
                                Catatan: Peringatan ini tidak mengunci penugasan. Admin tetap dapat menyimpan atau memilih teknisi/sesi lain yang lebih longgar.
                            </span>
                        </div>

                        <!-- Tersedia Penuh (0 Tugas) -->
                        <div x-show="assignTechId && !selectedTechConflict && selectedTechOtherTasks.length === 0" x-cloak class="p-3 bg-[#EBF2EE] border border-[#164236]/25 rounded-xl text-xs sm:text-sm text-[#164236] flex items-center justify-between gap-2">
                            <span class="font-medium">Teknisi tersedia penuh pada tanggal ini (0 tugas).</span>
                            <span class="font-bold text-[11px] px-2 py-0.5 rounded bg-[#164236] text-white shrink-0">TERSEDIA</span>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                        <button type="button" @click="showAssignModal = false" class="w-full sm:w-auto min-h-[46px] px-4 py-2 text-sm font-bold text-[#111827] border border-[#A8A29E] hover:bg-[#F6F5F0] rounded-xl cursor-pointer">Batal</button>
                        <button type="submit"
                                :disabled="selectedTechConflict"
                                class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 text-sm font-bold text-white rounded-xl transition-colors"
                                :class="selectedTechConflict ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-[#164236] hover:bg-[#103128] cursor-pointer'">
                            Simpan Penugasan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL VERIFIKASI PEMBAYARAN -->
    <!-- ========================================================================= -->
    <div x-show="showPayModal"
         x-cloak
         @click.self="showPayModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/55">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">

            <div class="sticky top-0 z-10 bg-[#FAF9F6] px-4 sm:px-5 py-3.5 border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">
                        Verifikasi Pelunasan Pembayaran
                    </h3>
                    <p class="text-xs font-mono text-[#374151] truncate" x-text="selectedOrder ? selectedOrder.order_number : ''"></p>
                </div>
                <button type="button"
                        @click="showPayModal = false"
                        aria-label="Tutup modal pembayaran"
                        class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id + '/pay'" method="POST" class="p-4 sm:p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="payment_method" :value="selectedOrder.payment_method">

                    <!-- Foto Bukti Pembayaran / Transfer dari Teknisi -->
                    <template x-if="selectedOrder.payment_proof">
                        <div class="p-3 bg-[#E0F2FE]/55 rounded-xl border border-[#BAE6FD] space-y-2.5">
                            <span class="block text-[11px] font-bold text-[#0369A1] uppercase tracking-wider">
                                Foto Bukti Pembayaran dari Teknisi
                            </span>

                            <div class="relative rounded-xl overflow-hidden border border-[#BAE6FD] bg-gray-900 flex items-center justify-center max-h-60 cursor-pointer group"
                                 @click="openLightbox('/storage/' + selectedOrder.payment_proof, 'Bukti Pembayaran - ' + selectedOrder.order_number)">
                                <img :src="'/storage/' + selectedOrder.payment_proof"
                                     alt="Bukti Pembayaran"
                                     class="max-h-60 w-auto object-contain group-hover:opacity-90 transition-opacity">
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/65 text-white text-[11px] font-semibold">
                                    Ketuk Perbesar
                                </span>
                            </div>

                            <button type="button"
                                    @click="openLightbox('/storage/' + selectedOrder.payment_proof, 'Bukti Pembayaran - ' + selectedOrder.order_number)"
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl bg-white hover:bg-[#EBF2EE] border border-[#164236]/40 text-[#164236] font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                                </svg>
                                <span>Perbesar Foto Penuh</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="!selectedOrder.payment_proof">
                        <div class="p-3 bg-[#FAF9F6] rounded-xl border border-[#D6D3C9] text-xs sm:text-sm text-[#374151]">
                            <span>Teknisi tidak menyertakan foto bukti transfer (pembayaran tunai/manual).</span>
                        </div>
                    </template>

                    <!-- Rincian Biaya & Metode Pembayaran -->
                    <div class="p-3.5 bg-[#FAF9F6] rounded-xl border border-[#D6D3C9] text-sm space-y-2">
                        <span class="text-[#111827] font-bold block" x-text="selectedOrder.masjid.name"></span>

                        <div class="space-y-1 text-xs sm:text-sm">
                            <div class="flex justify-between gap-2 text-[#374151]">
                                <span>Biaya Servis Dasar:</span>
                                <strong class="text-[#111827] whitespace-nowrap" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedOrder.base_amount)"></strong>
                            </div>
                            <template x-if="selectedOrder.additional_amount > 0">
                                <div class="flex justify-between gap-2 text-[#374151]">
                                    <span>Biaya Sparepart:</span>
                                    <strong class="text-[#111827] whitespace-nowrap" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedOrder.additional_amount)"></strong>
                                </div>
                            </template>
                        </div>

                        <div class="pt-2 border-t border-[#D6D3C9] flex justify-between items-center gap-2 font-bold text-sm sm:text-base text-[#111827]">
                            <span>Total Pembayaran:</span>
                            <span class="text-lg text-[#164236] whitespace-nowrap" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(parseFloat(selectedOrder.base_amount) + parseFloat(selectedOrder.additional_amount))"></span>
                        </div>

                        <!-- Metode Pembayaran Ringkas + Tombol Koreksi Opsional (Opsi 1) -->
                        <div class="pt-2 border-t border-[#E7E5DC] space-y-2">
                            <div class="flex items-center justify-between gap-2 text-xs sm:text-sm">
                                <span class="text-[#374151]">
                                    Metode: <strong class="text-[#111827]" x-text="paymentMethodLabel(selectedOrder.payment_method)"></strong>
                                </span>
                                <button type="button"
                                        @click="editingPayMethod = !editingPayMethod"
                                        class="px-2.5 py-1 rounded-lg border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] hover:border-[#164236]/40 text-xs font-bold text-[#164236] cursor-pointer transition-colors">
                                    <span x-text="editingPayMethod ? 'Tutup' : 'Ubah'"></span>
                                </button>
                            </div>

                            <div x-show="editingPayMethod" x-cloak class="grid grid-cols-3 gap-1.5 pt-0.5">
                                <button type="button"
                                        @click="selectedOrder.payment_method = 'transfer'"
                                        :class="selectedOrder.payment_method === 'transfer' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0] font-semibold'"
                                        class="min-h-[44px] px-2 py-1.5 rounded-lg border text-xs transition-colors cursor-pointer">
                                    Transfer Bank
                                </button>
                                <button type="button"
                                        @click="selectedOrder.payment_method = 'qris'"
                                        :class="selectedOrder.payment_method === 'qris' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0] font-semibold'"
                                        class="min-h-[44px] px-2 py-1.5 rounded-lg border text-xs transition-colors cursor-pointer">
                                    QRIS
                                </button>
                                <button type="button"
                                        @click="selectedOrder.payment_method = 'cash'"
                                        :class="selectedOrder.payment_method === 'cash' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0] font-semibold'"
                                        class="min-h-[44px] px-2 py-1.5 rounded-lg border text-xs transition-colors cursor-pointer">
                                    Tunai
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Identitas Pembayar & Validasi Jika Berbeda dari Contact Person -->
                    <div class="p-3.5 rounded-xl border space-y-2.5"
                         :class="isDifferentPayer ? 'bg-[#FEF7E6] border-[#C68B2C]/70' : 'bg-[#FAF9F6] border-[#D6D3C9]'">
                        <div class="flex items-start justify-between gap-2">
                            <span class="block text-xs font-bold text-[#111827] uppercase tracking-wider">Identitas Pembayar</span>
                            <span x-show="isDifferentPayer" x-cloak class="px-2 py-0.5 rounded text-[11px] font-bold bg-[#925E12] text-white shrink-0">BERBEDA DARI PIC</span>
                        </div>
                        <p class="text-xs text-[#374151]">
                            Contact Person (PIC) DKM: <strong class="text-[#111827]" x-text="selectedOrder.masjid?.pic_name || '-'"></strong>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div class="space-y-1">
                                <label for="admin_payer_name" class="block text-xs font-semibold text-[#111827]">Nama Pembayar</label>
                                <input type="text" id="admin_payer_name" name="payer_name" maxlength="100"
                                       x-model="selectedOrder.payer_name"
                                       placeholder="Nama yang menyerahkan/mentransfer"
                                       class="w-full min-h-[42px] px-3 py-2 rounded-lg border border-[#78716C] text-xs sm:text-sm text-[#111827] placeholder-[#374151] outline-none focus:border-[#164236] bg-white">
                            </div>
                            <div class="space-y-1">
                                <label for="admin_payer_relation" class="block text-xs font-semibold text-[#111827]">Hubungan dengan DKM</label>
                                <select id="admin_payer_relation" name="payer_relation" x-model="selectedOrder.payer_relation"
                                        class="w-full min-h-[42px] px-3 py-2 rounded-lg border border-[#78716C] text-xs sm:text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                                    <option value="">-- Pilih --</option>
                                    @foreach(['Contact Person (PIC)', 'Bendahara DKM', 'Ketua DKM', 'Sekretaris DKM', 'Marbot / Jamaah', 'Lainnya'] as $relationOption)
                                        <option value="{{ $relationOption }}">{{ $relationOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div x-show="isDifferentPayer" x-cloak class="p-3 rounded-lg bg-white border border-[#C68B2C]/60 space-y-2">
                            <p class="text-xs text-[#925E12] leading-relaxed">
                                Pembayaran dilakukan/dilaporkan oleh orang yang berbeda dari contact person DKM. Pastikan dana sudah diterima dan valid sebelum menandai lunas.
                            </p>
                            <label class="flex items-start gap-2 text-xs font-bold text-[#111827] cursor-pointer">
                                <input type="checkbox" name="payer_verified" value="1" class="mt-0.5 w-4 h-4 accent-[#164236]">
                                <span>Saya sudah memvalidasi pembayaran dari pembayar ini dan menyatakan dana diterima dengan benar.</span>
                            </label>
                        </div>
                        @error('payer_verified')
                            <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Pilih Metode Bayar -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-gray-800">Konfirmasi Metode Pembayaran:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="border border-gray-300 rounded-lg p-2.5 text-center cursor-pointer text-xs font-medium hover:border-[#1E3E34]"
                                   :class="selectedOrder.payment_method === 'transfer' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold' : ''">
                                <input type="radio" name="payment_method" value="transfer" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto">
                                <span>Transfer</span>
                            </label>
                            <label class="border border-gray-300 rounded-lg p-2.5 text-center cursor-pointer text-xs font-medium hover:border-[#1E3E34]"
                                   :class="selectedOrder.payment_method === 'qris' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold' : ''">
                                <input type="radio" name="payment_method" value="qris" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto">
                                <span>QRIS</span>
                            </label>
                            <label class="border border-gray-300 rounded-lg p-2.5 text-center cursor-pointer text-xs font-medium hover:border-[#1E3E34]"
                                   :class="selectedOrder.payment_method === 'cash' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold' : ''">
                                <input type="radio" name="payment_method" value="cash" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto">
                                <span>Tunai</span>
                            </label>
                        </div>
                    </div>

                    <!-- H2: Password confirmation for payment verification -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-gray-800">Konfirmasi Kata Sandi Admin:</label>
                        <input type="password" name="password" required
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-gray-300 text-xs text-gray-900 outline-none focus:border-[#1E3E34] bg-white"
                               placeholder="Masukkan kata sandi Anda untuk verifikasi">
                        <p class="text-[11px] text-gray-500">Wajib diisi untuk memverifikasi pembayaran dan menerbitkan kuitansi.</p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
                        <button type="button" @click="showPayModal = false" class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg cursor-pointer">Batal</button>
                        <button type="submit" class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 text-xs font-semibold text-white bg-[#1E3E34] hover:bg-[#142B24] rounded-lg cursor-pointer transition-colors">
                            Verifikasi Lunas & Buat Kuitansi
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL LIHAT FOTO BUKTI SERVIS OLEH ADMIN -->
    <!-- ========================================================================= -->
    <div x-show="showPhotosModal"
         x-cloak
         @click.self="showPhotosModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-2xl w-full p-4 sm:p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">

            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E7E5DC]">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-[#111827]">
                        Foto Bukti Servis Lapangan
                    </h3>
                    <p class="text-xs sm:text-sm text-[#374151]" x-text="'Nomor Pesanan: ' + activeOrderNumber"></p>
                </div>
                <button type="button"
                        @click="showPhotosModal = false"
                        aria-label="Tutup modal foto"
                        class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <template x-for="photo in activePhotos" :key="photo.id">
                    <div class="rounded-xl border border-[#D6D3C9] overflow-hidden bg-white flex flex-col justify-between">
                        <div class="relative bg-[#F6F5F0] cursor-pointer group"
                             @click="openLightbox(photo.url || ('/storage/' + photo.photo_url), (photo.photo_type ? photo.photo_type.toUpperCase() + ' - ' : '') + (photo.caption || activeOrderNumber))">
                            <img :src="photo.url || ('/storage/' + photo.photo_url)" alt="Bukti Servis" class="w-full h-44 object-cover group-hover:opacity-90 transition-opacity">
                            <span class="absolute top-2 left-2 px-2.5 py-0.5 rounded-md text-xs font-bold uppercase tracking-wider shadow-xs"
                                  :class="photo.photo_type === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : (photo.photo_type === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]')"
                                  x-text="photo.photo_type"></span>
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/65 text-white text-[11px] font-semibold">
                                Ketuk Perbesar
                            </span>
                        </div>
                        <div class="p-3 text-xs space-y-2">
                            <p class="text-gray-800 font-medium" x-text="photo.caption || 'Tanpa keterangan'"></p>
                            <div class="flex items-center justify-end pt-1.5 border-t border-gray-100">
                                <form :action="'/admin/order/foto/' + photo.id" method="POST" data-confirm='{ "title": "Hapus Foto Bukti", "message": "Apakah Anda yakin ingin menghapus foto bukti servis ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }'>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[44px] px-3 py-1 rounded-lg border border-red-300 text-red-700 hover:bg-red-50 font-bold text-xs cursor-pointer">
                                        Hapus Foto
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex justify-end pt-3 border-t border-[#E7E5DC]">
                <button type="button" @click="showPhotosModal = false" class="min-h-[44px] px-5 py-2 text-sm font-bold text-[#111827] border border-[#A8A29E] bg-[#F6F5F0] hover:bg-[#E7E5DC] rounded-xl cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL BATALKAN PESANAN (ORDER FIKTIF / PERMINTAAN PEMESAN) -->
    <!-- ========================================================================= -->
    <div x-show="showCancelModal"
         x-cloak
         @click.self="showCancelModal = false"
         class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E7E5DC]">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#B91C1C]">Penanganan Pesanan</span>
                    <h3 class="text-lg font-bold text-[#111827]">Batalkan Pesanan</h3>
                </div>
                <button type="button"
                        @click="showCancelModal = false"
                        aria-label="Tutup modal batal"
                        class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id + '/cancel'" method="POST" class="space-y-4">
                    @csrf

                    <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] text-sm space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-[#111827]" x-text="selectedOrder.order_number"></span>
                            <span class="font-mono text-xs text-[#374151]" x-text="selectedOrder.masjid?.pic_phone || '-'"></span>
                        </div>
                        <strong class="block text-[#111827]" x-text="selectedOrder.masjid?.name"></strong>
                        <span x-show="selectedOrder.technician_id" class="block text-xs text-[#925E12] font-semibold">
                            Jadwal teknisi pada pesanan ini akan otomatis dilepas.
                        </span>
                    </div>

                    <div class="space-y-2">
                        <label for="cancel-reason-input" class="block text-sm font-bold text-[#111827]">
                            Alasan Pembatalan:
                        </label>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['Order fiktif / nomor tidak dapat dikonfirmasi', 'Permintaan pengurus DKM', 'Jadwal tidak sesuai'] as $presetReason)
                                <button type="button"
                                        @click="cancelReason = '{{ $presetReason }}'"
                                        :class="cancelReason === '{{ $presetReason }}' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236]' : 'border-[#D6D3C9] bg-[#FAF9F6] text-[#374151] hover:bg-[#F6F5F0]'"
                                        class="min-h-[44px] px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors">
                                    {{ $presetReason }}
                                </button>
                            @endforeach
                        </div>
                        <input id="cancel-reason-input"
                               type="text"
                               name="reason"
                               x-model="cancelReason"
                               maxlength="255"
                               placeholder="Tuliskan alasan pembatalan..."
                               class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                        <button type="button"
                                @click="showCancelModal = false"
                                class="w-full sm:w-auto min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm font-bold cursor-pointer transition-colors">
                            Kembali
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto min-h-[44px] px-5 py-2 rounded-xl bg-[#B91C1C] hover:bg-[#991B1B] text-white text-sm font-bold cursor-pointer transition-colors">
                            Konfirmasi Batalkan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL HAPUS PERMANEN ORDER DIBATALKAN / FIKTIF -->
    <!-- ========================================================================= -->
    <div x-show="showDeleteCancelledModal"
         x-cloak
         @click.self="showDeleteCancelledModal = false"
         class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E7E5DC]">
                <div>
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#B91C1C]">Bersihkan Arsip</span>
                    <h3 class="text-lg font-bold text-[#111827]">Hapus Permanen Pesanan?</h3>
                </div>
                <button type="button"
                        @click="showDeleteCancelledModal = false"
                        aria-label="Tutup modal hapus"
                        class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] text-sm space-y-1">
                        <span class="font-mono font-bold text-[#111827] block" x-text="selectedOrder.order_number"></span>
                        <strong class="block text-[#111827]" x-text="selectedOrder.masjid?.name"></strong>
                        <p class="text-xs text-[#374151] pt-1">
                            Pesanan yang sudah dibatalkan ini akan dihapus permanen agar tidak mengotori arsip Selesai &amp; Lunas.
                        </p>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-[#FEF7E6] border border-[#C68B2C]/50 cursor-pointer select-none">
                        <input type="checkbox"
                               name="delete_masjid"
                               value="1"
                               x-model="deleteFakeMasjid"
                               class="mt-0.5 w-4 h-4 rounded accent-[#B91C1C] border-[#C68B2C]">
                        <span class="text-xs sm:text-sm text-[#925E12] font-semibold leading-snug">
                            Hapus juga data masjid ini (<span x-text="selectedOrder.masjid?.name"></span>) jika belum memiliki riwayat pesanan lain
                        </span>
                    </label>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                        <button type="button"
                                @click="showDeleteCancelledModal = false"
                                class="w-full sm:w-auto min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm font-bold cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto min-h-[44px] px-5 py-2 rounded-xl bg-[#B91C1C] hover:bg-[#991B1B] text-white text-sm font-bold cursor-pointer transition-colors">
                            Ya, Hapus Permanen
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL LIGHTBOX / PRATINJAU PENUH FOTO -->
    <!-- ========================================================================= -->
    <div x-show="activeLightboxUrl"
         x-cloak
         @click.self="closeLightbox()"
         class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-2xl w-full overflow-hidden shadow-2xl">
            <div class="p-3.5 bg-[#FAF9F6] border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Pratinjau Foto'"></span>
                <button type="button"
                        @click="closeLightbox()"
                        aria-label="Tutup pratinjau foto"
                        class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-2 bg-black flex items-center justify-center">
                <img :src="activeLightboxUrl" alt="Foto Penuh" class="max-h-[78vh] object-contain w-auto rounded">
            </div>
            <div class="px-3.5 py-2.5 bg-[#FAF9F6] border-t border-[#E7E5DC] flex justify-end">
                <a :href="activeLightboxUrl"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="text-xs sm:text-sm font-bold text-[#164236] hover:underline inline-flex items-center gap-1">
                    <span>Buka di Tab Baru</span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL RIWAYAT PERUBAHAN PESANAN                                           -->
    <!-- ========================================================================= -->
    <div x-show="showHistoryModal"
         x-cloak
         @click.self="showHistoryModal = false"
         class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-xl w-full max-h-[88vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-5 py-4 bg-[#164236] text-white border-b-2 border-[#C68B2C] flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <span class="block text-xs font-bold uppercase tracking-wider text-[#F2C96B]">Riwayat Perubahan Pesanan</span>
                    <h3 class="text-base sm:text-lg font-bold truncate" x-text="activeHistoryOrderNumber + (activeHistoryMasjidName ? ' • ' + activeHistoryMasjidName : '')"></h3>
                </div>
                <button type="button"
                        @click="showHistoryModal = false"
                        aria-label="Tutup modal riwayat"
                        class="w-9 h-9 rounded-xl border border-white/25 bg-white/10 hover:bg-white/20 text-white inline-flex items-center justify-center cursor-pointer shrink-0 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto space-y-3 bg-[#FAF9F6]">
                <template x-if="activeHistoryLogs.length === 0">
                    <div class="bg-white rounded-xl border border-[#D6D3C9] p-6 text-center text-sm text-[#374151]">
                        Belum ada catatan perubahan aktivitas oleh petugas untuk pesanan ini.
                    </div>
                </template>

                <template x-for="log in activeHistoryLogs" :key="log.id">
                    <div class="bg-white rounded-xl border border-[#D6D3C9] p-3.5 sm:p-4 space-y-1.5 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md border" :class="log.badge_class" x-text="log.category_label"></span>
                            <span class="text-xs text-[#6B7280] font-medium" x-text="log.time_label"></span>
                        </div>
                        <p class="text-sm font-bold text-[#111827]" x-text="log.title"></p>
                        <p class="text-xs sm:text-sm text-[#374151] leading-relaxed" x-show="log.description" x-text="log.description"></p>

                        <template x-if="log.meta && (log.meta.before || log.meta.after || log.meta.impact)">
                            <div class="mt-2 p-2.5 rounded-xl bg-[#FEF7E6]/80 border border-[#C68B2C]/45 space-y-1 text-xs">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2" x-show="log.meta.before || log.meta.after">
                                    <span class="line-through text-[#991B1B] font-semibold" x-show="log.meta.before" x-text="log.meta.before"></span>
                                    <span class="hidden sm:inline text-[#925E12] font-bold" x-show="log.meta.before && log.meta.after">&rarr;</span>
                                    <span class="text-[#164236] font-bold" x-show="log.meta.after" x-text="log.meta.after"></span>
                                </div>
                                <div class="text-[#925E12] font-semibold" x-show="log.meta.impact" x-text="log.meta.impact"></div>
                            </div>
                        </template>

                        <div class="pt-1 flex items-center gap-1.5 text-xs text-[#6B7280]">
                            <span>Oleh:</span>
                            <strong class="text-[#111827]" x-text="log.actor_name"></strong>
                            <span class="px-1.5 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] text-[#374151] font-semibold" x-text="log.role_label"></span>
                        </div>
                    </div>
                </template>
            </div>

            <div class="px-5 py-3 bg-white border-t border-[#E7E5DC] flex items-center justify-between gap-3 shrink-0">
                <span class="text-xs text-[#6B7280]">Hanya menampilkan jejak aktivitas untuk pesanan ini</span>
                <button type="button"
                        @click="showHistoryModal = false"
                        class="min-h-[40px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-xs sm:text-sm font-bold cursor-pointer transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
