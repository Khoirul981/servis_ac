@extends('layouts.app', ['title' => 'Meja Operasional Admin - Herlink'])

@section('content')
<div class="space-y-5" x-data="{
    showAssignModal: false,
    showPayModal: false,
    showPhotosModal: false,
    selectedOrder: null,
    activePhotos: [],
    activeOrderNumber: '',
    assignDate: '',
    assignTime: 'Pagi (08:30 - 11:30 WIB)',
    assignTechId: '',
    techSchedules: [],
    loadingSchedules: false,
    minutesPerUnit: 40,
    slotCatalog: {
        'Pagi (08:30 - 11:30 WIB)': { index: 0, duration: 180, label: 'Pagi' },
        'Siang Ba\u0027da Dzuhur (13:00 - 15:00 WIB)': { index: 1, duration: 120, label: 'Siang Ba\u0027da Dzuhur' },
        'Sore Ba\u0027da Ashar (16:00 - 17:30 WIB)': { index: 2, duration: 90, label: 'Sore Ba\u0027da Ashar' },
    },

    formatDuration(minutes) {
        const mins = Math.max(0, Number(minutes) || 0);
        const hours = Math.floor(mins / 60);
        const rem = mins % 60;
        if (hours === 0) return '\u00B1' + rem + ' menit';
        if (rem === 0) return '\u00B1' + hours + ' jam';
        return '\u00B1' + hours + ' jam ' + rem + ' menit';
    },

    getSlotMeta(slotName) {
        return this.slotCatalog[slotName] || null;
    },

    get selectedOrderMinutes() {
        return (Number(this.selectedOrder?.ac_count) || 0) * this.minutesPerUnit;
    },

    get selectedTechSchedule() {
        if (!this.assignTechId) return null;
        return this.techSchedules.find(t => t.id == this.assignTechId) || null;
    },

    async openAssign(order) {
        this.selectedOrder = order;
        this.assignDate = order.service_date ? order.service_date.split('T')[0] : '{{ now()->toDateString() }}';
        this.assignTime = order.service_time || 'Pagi (08:30 - 11:30 WIB)';
        this.assignTechId = order.technician_id || '';
        this.showAssignModal = true;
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
            }
        } catch (e) {
            console.error(e);
        } finally {
            this.loadingSchedules = false;
        }
    },

    get selectedTechConflict() {
        if (!this.assignTechId || !this.assignTime) return null;
        const tech = this.techSchedules.find(t => t.id == this.assignTechId);
        if (!tech || !tech.tasks) return null;
        return tech.tasks.find(task => task.service_time === this.assignTime);
    },

    get selectedTechOtherTasks() {
        if (!this.assignTechId || !this.assignTime) return [];
        const tech = this.techSchedules.find(t => t.id == this.assignTechId);
        if (!tech || !tech.tasks) return [];
        return tech.tasks.filter(task => task.service_time !== this.assignTime);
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
        const hasSlotConflict = schedule.tasks.some(task => task.service_time === this.assignTime);
        if (hasSlotConflict) {
            return tech.name + ' - [BENTROK di Sesi Ini] (' + schedule.task_count + ' tugas \u2022 ' + unitInfo + ')';
        }
        return tech.name + ' - ' + schedule.task_count + ' tugas \u2022 ' + unitInfo + ' (Sesi ini kosong)';
    },

    openPay(order) {
        if (!order.payment_method) {
            order.payment_method = 'transfer';
        }
        this.selectedOrder = order;
        this.showPayModal = true;
    },
    openPhotos(photos, orderNumber) {
        this.activePhotos = photos;
        this.activeOrderNumber = orderNumber;
        this.showPhotosModal = true;
    }
}">

    <!-- Header Meja Admin -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold uppercase tracking-wider">
                Meja Operasional
            </span>
            <h1 class="text-xl sm:text-2xl font-bold text-[#111827]">Meja Kerja Operasional Servis AC</h1>
            <p class="text-sm sm:text-base text-[#374151]">Penjadwalan teknisi, pemantauan pekerjaan di masjid, dan verifikasi pelunasan.</p>
        </div>
        <div class="w-full sm:w-auto shrink-0 flex flex-col items-start sm:items-end text-left sm:text-right gap-2 text-sm">
            <span class="px-3.5 py-2 bg-[#EBF2EE] text-[#164236] font-bold rounded-xl border border-[#164236]/20 whitespace-nowrap">
                {{ now()->locale('id')->translatedFormat('l, d F Y') }}
            </span>
            <span class="text-[#374151] font-medium whitespace-nowrap">Petugas: <strong class="text-[#111827]">{{ Auth::user()->name }}</strong></span>
        </div>
    </div>

    <!-- BILAH TAB STATUS: 1 BARIS HORIZONTAL DI MOBILE & 4 KOLOM RAPI DI DESKTOP -->
    <nav aria-label="Filter status pesanan"
         class="bg-white border-2 border-[#D6D3C9] rounded-2xl p-1.5 shadow-xs"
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
               class="shrink-0 whitespace-nowrap min-h-[44px] py-2 px-3.5 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'pesanan_baru' ? 'bg-[#164236] text-white font-bold' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Pesanan Baru</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'pesanan_baru' ? 'bg-white text-[#164236]' : 'bg-[#FEF3C7] text-[#92400E]' }}">
                    {{ $counts['pesanan_baru'] }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'berjalan']) }}"
               @if($activeTab === 'berjalan') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[44px] py-2 px-3.5 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'berjalan' ? 'bg-[#164236] text-white font-bold' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Sedang Berjalan</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'berjalan' ? 'bg-white text-[#164236]' : 'bg-[#E0F2FE] text-[#0369A1]' }}">
                    {{ $counts['berjalan'] }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'verifikasi_bukti']) }}"
               @if(in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar'])) aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[44px] py-2 px-3.5 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar']) ? 'bg-[#164236] text-white font-bold' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
                <span>Verifikasi Bukti Foto</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ in_array($activeTab, ['verifikasi_bukti', 'menunggu_bayar']) ? 'bg-white text-[#164236]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                    {{ $counts['verifikasi_bukti'] ?? ($counts['menunggu_bayar'] ?? 0) }}
                </span>
            </a>

            <a href="{{ route('admin.dashboard', ['tab' => 'selesai']) }}"
               @if($activeTab === 'selesai') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[44px] py-2 px-3.5 rounded-xl flex items-center justify-center gap-1.5 transition-all {{ $activeTab === 'selesai' ? 'bg-[#164236] text-white font-bold' : 'text-[#111827] hover:bg-[#F6F5F0]' }}">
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

    <!-- TAMPILAN MOBILE: KARTU PESANAN RAPI & MUDAH DIBACA (md:hidden) -->
    <div class="md:hidden space-y-3.5">
        @forelse($orders as $order)
            <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-4 shadow-sm space-y-3">
                <!-- Baris Atas: No. Order & Status -->
                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-[#D6D3C9]">
                    <div>
                        <span class="font-mono font-bold text-[#111827] block text-sm">{{ $order->order_number }}</span>
                        <span class="text-[#374151] text-xs">{{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold shrink-0
                        {{ $order->status === 'pesanan_baru' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : '' }}
                        {{ in_array($order->status, ['dijadwalkan', 'dikerjakan']) ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : '' }}
                        {{ $order->status === 'pekerjaan_selesai' ? 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]' : '' }}
                        {{ $order->status === 'menunggu_verifikasi' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : '' }}
                        {{ $order->status === 'menunggu_bayar' ? 'bg-[#FFEDD5] text-[#C2410C] border border-[#FDBA74]' : '' }}
                        {{ $order->status === 'selesai' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : '' }}
                        {{ $order->status === 'batal' ? 'bg-[#FEE2E2] text-[#B91C1C] border border-[#FCA5A5]' : '' }}">
                        @if($order->status === 'pekerjaan_selesai')
                            Nunggu Bukti Teknisi
                        @elseif($order->status === 'menunggu_verifikasi')
                            Bukti Siap Diverifikasi
                        @else
                            {{ $order->statusLabel() }}
                        @endif
                    </span>
                </div>

                <!-- Identitas Masjid & Pengurus -->
                <div class="space-y-0.5">
                    <strong class="text-base font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                    <p class="text-sm text-[#374151] leading-snug">{{ $order->masjid->address }}</p>
                    <p class="text-sm text-[#111827] font-medium pt-0.5">{{ $order->masjid->pic_name }} ({{ $order->masjid->pic_phone }})</p>
                </div>

                <!-- Kotak Layanan & Keluhan (Penuh Lebar, Tidak Menyempit) -->
                <div class="p-3.5 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] space-y-1.5 text-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#374151] block">Layanan &amp; Keluhan</span>
                    <strong class="text-[#111827] block leading-snug">{{ $order->dkm_complaint }}</strong>
                    <span class="text-[#374151] block">{{ $order->ac_count }} Unit AC &bull; Jadwal: {{ $order->service_time ?? '-' }}</span>
                    @if($order->additional_amount > 0)
                        <span class="block text-[#925E12] font-bold">+ Sparepart: {{ $order->additional_notes }}</span>
                    @endif
                    @if($order->photos->isNotEmpty() || $order->payment_proof)
                        <div class="flex flex-wrap items-center gap-2 pt-1.5">
                            @if($order->photos->isNotEmpty())
                                <button type="button"
                                        @click="openPhotos({{ Js::from($order->photos) }}, '{{ $order->order_number }}')"
                                        class="min-h-[36px] inline-flex items-center px-3 py-1 rounded-lg bg-white border border-[#A8A29E] hover:bg-[#EBF2EE] text-[#111827] font-bold text-xs cursor-pointer">
                                    {{ $order->photos->count() }} Foto Bukti
                                </button>
                            @endif
                            @if($order->payment_proof)
                                <button type="button"
                                        @click="openPay({{ Js::from($order) }})"
                                        class="min-h-[36px] inline-flex items-center px-3 py-1 rounded-lg bg-[#E0F2FE] border border-[#BAE6FD] text-[#0369A1] font-bold text-xs cursor-pointer">
                                    Bukti Transfer Tersedia
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Teknisi & Total Biaya -->
                <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#D6D3C9] text-sm">
                    <div>
                        <span class="block text-xs text-[#374151]">Teknisi:</span>
                        @if($order->technician)
                            <strong class="text-[#111827]">{{ $order->technician->name }}</strong>
                        @else
                            <strong class="text-[#925E12]">Belum ditugaskan</strong>
                        @endif
                    </div>
                    <div class="text-right">
                        <span class="block text-xs text-[#374151]">Total Biaya:</span>
                        <strong class="text-base text-[#164236]">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</strong>
                    </div>
                </div>

                <!-- Tombol Aksi Mobile -->
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#D6D3C9]">
                    @if($order->status === 'pesanan_baru')
                        <form method="POST" action="{{ route('admin.order.cancel', $order->id) }}" onsubmit="return confirm('Batalkan pesanan ini?');" class="inline">
                            @csrf
                            <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-red-200 text-red-700 hover:bg-red-50 text-sm font-bold cursor-pointer">
                                Batal
                            </button>
                        </form>
                        <button type="button"
                                @click="openAssign({{ Js::from($order) }})"
                                class="flex-1 min-h-[44px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm transition-colors cursor-pointer">
                            Tugaskan Teknisi
                        </button>
                    @elseif($order->status === 'dijadwalkan')
                        <button type="button"
                                @click="openAssign({{ Js::from($order) }})"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors cursor-pointer">
                            Ubah Jadwal
                        </button>
                    @elseif($order->status === 'dikerjakan')
                        <span class="w-full min-h-[44px] inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-bold text-xs sm:text-sm text-center">
                            Sedang Dikerjakan di Lokasi
                        </span>
                    @elseif(in_array($order->status, ['menunggu_verifikasi', 'menunggu_bayar']))
                        <button type="button"
                                @click="openPay({{ Js::from($order) }})"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm transition-colors cursor-pointer">
                            Verifikasi Bukti
                        </button>
                    @elseif($order->status === 'pekerjaan_selesai')
                        <span class="text-sm text-[#374151] font-semibold italic">Menunggu Teknisi</span>
                    @elseif($order->status === 'selesai')
                        <a href="{{ route('admin.order.receipt', $order->id) }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors text-decoration-none">
                            Lihat Kuitansi
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-10 text-center text-[#374151] text-base font-medium">
                Tidak ada data pesanan pada tab ini.
            </div>
        @endforelse
    </div>

    <!-- TAMPILAN DESKTOP / TABLET: TABEL DATA LEGA (hidden md:block) -->
    <div class="hidden md:block bg-white rounded-2xl border-2 border-[#D6D3C9] overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#F6F5F0] border-b-2 border-[#D6D3C9] text-[#111827] font-bold uppercase text-xs tracking-wider whitespace-nowrap">
                    <tr>
                        <th class="py-4 px-4">No. Order &amp; Waktu</th>
                        <th class="py-4 px-4">Masjid &amp; Pengurus</th>
                        <th class="py-4 px-4">Layanan &amp; Keluhan</th>
                        <th class="py-4 px-4">Teknisi Bertugas</th>
                        <th class="py-4 px-4 text-right">Total Biaya</th>
                        <th class="py-4 px-4 text-center">Status</th>
                        <th class="py-4 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#D6D3C9]">
                    @forelse($orders as $order)
                        <tr class="hover:bg-[#F6F5F0]/70 transition-colors">

                            <!-- No. Order -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-[#111827] block text-sm">{{ $order->order_number }}</span>
                                <span class="text-[#374151] text-xs">{{ $order->created_at->translatedFormat('d M, H:i') }}</span>
                            </td>

                            <!-- Masjid & Kontak -->
                            <td class="py-4 px-4 min-w-[200px] max-w-[250px]">
                                <strong class="text-base font-bold text-[#111827] block truncate">{{ $order->masjid->name }}</strong>
                                <span class="text-[#374151] text-xs sm:text-sm block truncate">{{ $order->masjid->address }}</span>
                                <span class="text-[#111827] text-xs sm:text-sm block mt-0.5 font-medium">{{ $order->masjid->pic_name }} ({{ $order->masjid->pic_phone }})</span>
                            </td>

                            <!-- Layanan & AC -->
                            <td class="py-4 px-4 min-w-[250px]">
                                <span class="font-bold text-[#111827] block">{{ $order->dkm_complaint }}</span>
                                <span class="text-[#374151] text-xs sm:text-sm block">{{ $order->ac_count }} Unit AC &bull; Jadwal: {{ $order->service_time ?? '-' }}</span>
                                @if($order->additional_amount > 0)
                                    <span class="block text-xs sm:text-sm text-[#925E12] font-bold mt-1">
                                        + Sparepart: {{ $order->additional_notes }}
                                    </span>
                                @endif
                                @if($order->photos->isNotEmpty())
                                    <div class="mt-1.5">
                                        <button type="button"
                                                @click="openPhotos({{ Js::from($order->photos) }}, '{{ $order->order_number }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] hover:bg-[#EBF2EE] text-[#111827] font-bold text-xs cursor-pointer">
                                            {{ $order->photos->count() }} Foto Bukti
                                        </button>
                                    </div>
                                @endif
                                @if($order->payment_proof)
                                    <div class="mt-1.5">
                                        <button type="button"
                                                @click="openPay({{ Js::from($order) }})"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#E0F2FE] border border-[#BAE6FD] text-[#0369A1] hover:opacity-90 font-bold text-xs cursor-pointer">
                                            Bukti Transfer Tersedia
                                        </button>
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
                                <span class="font-bold text-base text-[#111827] block">
                                    Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                                </span>
                                @if($order->additional_amount > 0)
                                    <span class="text-xs text-[#374151]">Dasar: {{ number_format($order->base_amount, 0, ',', '.') }}</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                <span class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold
                                    {{ $order->status === 'pesanan_baru' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : '' }}
                                    {{ in_array($order->status, ['dijadwalkan', 'dikerjakan']) ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : '' }}
                                    {{ $order->status === 'pekerjaan_selesai' ? 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]' : '' }}
                                    {{ $order->status === 'menunggu_verifikasi' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : '' }}
                                    {{ $order->status === 'menunggu_bayar' ? 'bg-[#FFEDD5] text-[#C2410C] border border-[#FDBA74]' : '' }}
                                    {{ $order->status === 'selesai' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : '' }}
                                    {{ $order->status === 'batal' ? 'bg-[#FEE2E2] text-[#B91C1C] border border-[#FCA5A5]' : '' }}">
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
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    @if($order->status === 'pesanan_baru')
                                        <button type="button"
                                                @click="openAssign({{ Js::from($order) }})"
                                                class="min-h-[40px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                            Tugaskan
                                        </button>
                                        <form method="POST" action="{{ route('admin.order.cancel', $order->id) }}" onsubmit="return confirm('Batalkan pesanan ini?');" class="inline">
                                            @csrf
                                            <button type="submit" class="min-h-[40px] px-3 py-2 rounded-xl border-2 border-red-200 text-red-700 hover:bg-red-50 text-xs sm:text-sm font-bold cursor-pointer">
                                                Batal
                                            </button>
                                        </form>
                                    @elseif($order->status === 'dijadwalkan')
                                        <button type="button"
                                                @click="openAssign({{ Js::from($order) }})"
                                                class="min-h-[40px] px-3.5 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                            Ubah Jadwal
                                        </button>
                                    @elseif($order->status === 'dikerjakan')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] font-bold text-xs sm:text-sm">
                                            Sedang Dikerjakan di Lokasi
                                        </span>
                                    @elseif(in_array($order->status, ['menunggu_verifikasi', 'menunggu_bayar']))
                                        <button type="button"
                                                @click="openPay({{ Js::from($order) }})"
                                                class="min-h-[40px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                            Verifikasi Bukti
                                        </button>
                                    @elseif($order->status === 'pekerjaan_selesai')
                                        <span class="text-xs sm:text-sm text-[#374151] font-semibold italic">
                                            Menunggu Teknisi
                                        </span>
                                    @elseif($order->status === 'selesai')
                                        <a href="{{ route('admin.order.receipt', $order->id) }}"
                                           class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm transition-colors text-decoration-none">
                                            Kuitansi
                                        </a>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[#374151] text-base font-medium">
                                Tidak ada data pesanan pada tab ini.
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
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
        <div @click.away="showAssignModal = false"
             class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">

            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">
                    Penugasan Teknisi &amp; Jadwal Servis
                </h3>
                <button type="button" @click="showAssignModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id + '/assign'" method="POST" class="space-y-4">
                    @csrf

                    <div class="p-3.5 bg-[#F6F5F0] rounded-xl border border-[#D6D3C9] text-sm space-y-1.5">
                        <span class="text-[#374151] block text-xs font-bold uppercase">Masjid:</span>
                        <strong class="text-[#111827] text-base block" x-text="selectedOrder.masjid.name"></strong>
                        <span class="text-[#374151] block" x-text="selectedOrder.ac_count + ' Unit AC • ' + selectedOrder.dkm_complaint"></span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold"
                              x-text="'Estimasi pengerjaan: ' + formatDuration(selectedOrderMinutes) + ' (\u00B140 menit/unit)'"></span>
                    </div>

                    <!-- Tanggal Servis -->
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Tanggal Kedatangan:</label>
                        <input type="date" name="service_date" required
                               x-model="assignDate"
                               @change="checkTechSchedules()"
                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                    </div>

                    <!-- Jam Servis -->
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Sesi Jam Kedatangan:</label>
                        <select name="service_time" required x-model="assignTime" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                            <option value="Pagi (08:30 - 11:30 WIB)">Pagi (08:30 - 11:30 WIB)</option>
                            <option value="Siang Ba'da Dzuhur (13:00 - 15:00 WIB)">Siang Ba'da Dzuhur (13:00 - 15:00 WIB)</option>
                            <option value="Sore Ba'da Ashar (16:00 - 17:30 WIB)">Sore Ba'da Ashar (16:00 - 17:30 WIB)</option>
                        </select>
                    </div>

                    <!-- Pilih Teknisi -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-sm sm:text-base font-bold text-[#111827]">Pilih Teknisi Lapangan:</label>
                            <span x-show="loadingSchedules" class="text-xs text-[#374151] italic">Memeriksa jadwal...</span>
                        </div>
                        <select name="technician_id" required x-model="assignTechId"
                                class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 text-sm sm:text-base text-[#111827] outline-none bg-white transition-colors"
                                :class="selectedTechConflict ? 'border-red-500 focus:border-red-600' : 'border-[#A8A29E] focus:border-[#164236]'">
                            <option value="">-- Pilih Teknisi --</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}" x-text="getTechOptionLabel({{ Js::from($tech) }})">
                                    {{ $tech->name }} ({{ $tech->phone }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- KOTAK STATUS JADWAL & INDIKATOR BENTROK -->
                    <div class="space-y-2 pt-1">
                        <!-- Peringatan Bentrok Jadwal -->
                        <div x-show="selectedTechConflict" x-cloak class="p-4 bg-[#FEE2E2] border-2 border-[#FCA5A5] rounded-xl text-sm text-[#B91C1C] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="font-bold block">Peringatan: Jadwal Bentrok!</strong>
                                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-red-700 text-white">BENTROK</span>
                            </div>
                            <p class="leading-relaxed">
                                Teknisi ini sudah memiliki jadwal servis di <strong x-text="selectedTechConflict ? selectedTechConflict.masjid_name : ''"></strong> pada sesi <strong x-text="assignTime"></strong>.
                            </p>
                            <span class="block text-xs font-semibold">
                                * Tombol simpan dinonaktifkan. Silakan pilih sesi jam lain atau teknisi yang tersedia.
                            </span>
                        </div>

                        <!-- Jadwal Lain di Hari Tersebut Tapi Beda Sesi (Aman) -->
                        <div x-show="!selectedTechConflict && selectedTechOtherTasks.length > 0" x-cloak class="p-3.5 bg-[#E0F2FE] border border-[#BAE6FD] rounded-xl text-sm text-[#0369A1] space-y-1.5">
                            <strong class="font-bold block">Info Jadwal Teknisi di Hari Ini:</strong>
                            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                                <template x-for="task in selectedTechOtherTasks" :key="task.order_id">
                                    <li>
                                        <span x-text="task.service_time + ' di ' + task.masjid_name + ' (' + task.ac_count + ' Unit AC, ' + formatDuration(task.estimated_minutes) + ')'"></span>
                                    </li>
                                </template>
                            </ul>
                            <p class="text-xs sm:text-sm font-medium">
                                Sesi <strong x-text="assignTime"></strong> masih aman dan tersedia untuk ditugaskan.
                            </p>
                        </div>

                        <!-- Peringatan Estimasi Durasi & Beban Unit AC (Soft Warning) -->
                        <div x-show="!selectedTechConflict && workloadWarnings.length > 0" x-cloak class="p-3.5 bg-[#FEF7E6] border-2 border-[#C68B2C] rounded-xl text-sm text-[#925E12] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="font-bold block">Perhatian Estimasi Durasi &amp; Beban Unit</strong>
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-[#C68B2C] text-white shrink-0">PERINGATAN</span>
                            </div>
                            <ul class="list-disc list-inside text-xs sm:text-sm space-y-1">
                                <template x-for="(warning, idx) in workloadWarnings" :key="idx">
                                    <li x-text="warning"></li>
                                </template>
                            </ul>
                            <span class="block text-xs font-semibold">
                                Catatan: Peringatan ini tidak mengunci penugasan. Admin tetap dapat menyimpan atau memilih teknisi/sesi lain yang lebih longgar.
                            </span>
                        </div>

                        <!-- Tersedia Penuh (0 Tugas) -->
                        <div x-show="assignTechId && !selectedTechConflict && selectedTechOtherTasks.length === 0" x-cloak class="p-3 bg-[#EBF2EE] border border-[#164236]/25 rounded-xl text-sm text-[#164236] flex items-center justify-between gap-2">
                            <span class="font-medium">Teknisi tersedia penuh pada tanggal ini (0 tugas).</span>
                            <span class="font-bold text-xs px-2.5 py-1 rounded bg-[#164236] text-white shrink-0">TERSEDIA</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                        <button type="button" @click="showAssignModal = false" class="min-h-[48px] px-4 py-2.5 text-sm sm:text-base font-bold text-[#111827] border-2 border-[#A8A29E] hover:bg-[#F6F5F0] rounded-xl cursor-pointer">Batal</button>
                        <button type="submit"
                                :disabled="selectedTechConflict"
                                class="min-h-[48px] px-5 py-2.5 text-sm sm:text-base font-bold text-white rounded-xl transition-colors"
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
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
        <div @click.away="showPayModal = false"
             class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">

            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">
                        Verifikasi Pelunasan Pembayaran
                    </h3>
                    <p class="text-sm text-[#374151]" x-text="'Nomor Pesanan: ' + (selectedOrder ? selectedOrder.order_number : '')"></p>
                </div>
                <button type="button" @click="showPayModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <template x-if="selectedOrder">
                <form :action="'/admin/order/' + selectedOrder.id + '/pay'" method="POST" class="space-y-4">
                    @csrf

                    <!-- Foto Bukti Pembayaran / Transfer dari Teknisi -->
                    <template x-if="selectedOrder.payment_proof">
                        <div class="p-4 bg-[#E0F2FE] rounded-xl border border-[#BAE6FD] space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs sm:text-sm font-bold text-[#0369A1] uppercase tracking-wider">
                                    Foto Bukti Pembayaran dari Teknisi
                                </span>
                                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-white text-[#0369A1] uppercase"
                                      x-text="'Metode: ' + (selectedOrder.payment_method || 'transfer')"></span>
                            </div>

                            <div class="rounded-xl overflow-hidden border border-[#BAE6FD] bg-gray-900 flex items-center justify-center max-h-64">
                                <img :src="'/storage/' + selectedOrder.payment_proof"
                                     alt="Bukti Pembayaran"
                                     class="max-h-64 w-auto object-contain cursor-pointer hover:opacity-95 transition-opacity"
                                     @click="window.open('/storage/' + selectedOrder.payment_proof, '_blank')">
                            </div>

                            <div class="flex items-center justify-between text-xs sm:text-sm text-[#0369A1] pt-0.5">
                                <span>Klik gambar untuk melihat penuh</span>
                                <a :href="'/storage/' + selectedOrder.payment_proof" target="_blank" class="font-bold underline">
                                    Buka Foto di Tab Baru &rarr;
                                </a>
                            </div>
                        </div>
                    </template>
                    <template x-if="!selectedOrder.payment_proof">
                        <div class="p-3.5 bg-[#F6F5F0] rounded-xl border border-[#D6D3C9] text-sm text-[#374151]">
                            <span>Teknisi tidak menyertakan foto bukti transfer (pembayaran tunai/manual).</span>
                        </div>
                    </template>

                    <!-- Rincian Biaya -->
                    <div class="p-4 bg-[#F6F5F0] rounded-xl border border-[#D6D3C9] text-sm sm:text-base space-y-1.5">
                        <span class="text-[#111827] font-bold block" x-text="selectedOrder.masjid.name"></span>
                        <div class="flex justify-between text-[#374151]">
                            <span>Biaya Servis Dasar:</span>
                            <strong class="text-[#111827]" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedOrder.base_amount)"></strong>
                        </div>
                        <template x-if="selectedOrder.additional_amount > 0">
                            <div class="flex justify-between text-[#374151]">
                                <span>Biaya Sparepart:</span>
                                <strong class="text-[#111827]" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedOrder.additional_amount)"></strong>
                            </div>
                        </template>
                        <div class="pt-2 border-t-2 border-[#D6D3C9] flex justify-between font-bold text-base text-[#111827]">
                            <span>Total Pembayaran:</span>
                            <span class="text-lg text-[#164236]" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(parseFloat(selectedOrder.base_amount) + parseFloat(selectedOrder.additional_amount))"></span>
                        </div>
                    </div>

                    <!-- Pilih Metode Bayar -->
                    <div class="space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Konfirmasi Metode Pembayaran:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="min-h-[52px] border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base font-semibold transition-colors"
                                   :class="selectedOrder.payment_method === 'transfer' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] hover:border-[#A8A29E]'">
                                <input type="radio" name="payment_method" value="transfer" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto accent-[#164236]">
                                <span>Transfer</span>
                            </label>
                            <label class="min-h-[52px] border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base font-semibold transition-colors"
                                   :class="selectedOrder.payment_method === 'qris' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] hover:border-[#A8A29E]'">
                                <input type="radio" name="payment_method" value="qris" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto accent-[#164236]">
                                <span>QRIS</span>
                            </label>
                            <label class="min-h-[52px] border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base font-semibold transition-colors"
                                   :class="selectedOrder.payment_method === 'cash' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] hover:border-[#A8A29E]'">
                                <input type="radio" name="payment_method" value="cash" x-model="selectedOrder.payment_method" class="mb-1 block mx-auto accent-[#164236]">
                                <span>Tunai</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                        <button type="button" @click="showPayModal = false" class="min-h-[48px] px-4 py-2.5 text-sm sm:text-base font-bold text-[#111827] border-2 border-[#A8A29E] hover:bg-[#F6F5F0] rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="min-h-[48px] px-5 py-2.5 text-sm sm:text-base font-bold text-white bg-[#164236] hover:bg-[#103128] rounded-xl cursor-pointer transition-colors">
                            Verifikasi Lunas &amp; Buat Kuitansi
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
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
        <div @click.away="showPhotosModal = false"
             class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-2xl w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">

            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">
                        Foto Bukti Servis Lapangan
                    </h3>
                    <p class="text-sm text-[#374151]" x-text="'Nomor Pesanan: ' + activeOrderNumber"></p>
                </div>
                <button type="button" @click="showPhotosModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <template x-for="photo in activePhotos" :key="photo.id">
                    <div class="rounded-xl border-2 border-[#D6D3C9] overflow-hidden bg-white shadow-xs flex flex-col justify-between">
                        <div class="relative bg-[#F6F5F0]">
                            <img :src="photo.url || ('/storage/' + photo.photo_url)" alt="Bukti Servis" class="w-full h-44 object-cover">
                            <span class="absolute top-2 left-2 px-2.5 py-0.5 rounded-md text-xs font-bold uppercase tracking-wider shadow-sm"
                                  :class="photo.photo_type === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : (photo.photo_type === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]')"
                                  x-text="photo.photo_type"></span>
                        </div>
                        <div class="p-3.5 text-sm space-y-2.5">
                            <p class="text-[#111827] font-semibold" x-text="photo.caption || 'Tanpa keterangan'"></p>
                            <div class="flex items-center justify-end pt-2 border-t border-[#D6D3C9]">
                                <form :action="'/admin/order/foto/' + photo.id" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus foto bukti servis ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[38px] px-3 py-1.5 rounded-lg border-2 border-red-300 text-red-700 hover:bg-red-50 font-bold text-xs cursor-pointer">
                                        Hapus Foto
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex justify-end pt-3 border-t border-[#D6D3C9]">
                <button type="button" @click="showPhotosModal = false" class="min-h-[46px] px-5 py-2.5 text-sm font-bold text-[#111827] border-2 border-[#A8A29E] bg-[#F6F5F0] hover:bg-[#D6D3C9]/40 rounded-xl cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
