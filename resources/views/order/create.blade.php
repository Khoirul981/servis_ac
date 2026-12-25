@extends('layouts.app', ['title' => 'Herlink - Pemesanan Servis AC Masjid & Musholla'])

@section('content')
@php
    $orderPkRangeOptions = array_values(\App\Services\AcPricingService::getPkRangeOptions());
    $orderRatesMatrix = [];
    foreach (array_keys(\App\Services\AcPricingService::getCategories()) as $categoryKey) {
        foreach ($orderPkRangeOptions as $pkRange) {
            $orderRatesMatrix[$categoryKey][$pkRange] = (int) \App\Services\AcPricingService::getRate($categoryKey, $pkRange);
        }
    }

    $oldServiceItems = old('service_items');
    $initialServiceRows = (is_array($oldServiceItems) && count($oldServiceItems) > 0)
        ? array_values(array_map(fn ($item) => [
            'room_name' => (string) ($item['room_name'] ?? ''),
            'ac_type' => \App\Services\AcPricingService::pkRangeFor((string) ($item['ac_type'] ?? '1 - 5 PK')),
            'service_category' => (string) ($item['service_category'] ?? 'Cuci Rutin'),
            'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
            'ac_unit_id' => ! empty($item['ac_unit_id']) ? (int) $item['ac_unit_id'] : null,
        ], $oldServiceItems))
        : [[
            'room_name' => '',
            'ac_type' => '1 - 5 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 1,
            'ac_unit_id' => null,
        ]];

    $orderStepLabels = [
        1 => 'Lokasi Masjid',
        2 => 'Kontak Pemesan',
        3 => 'Rincian AC & Layanan',
        4 => 'Jadwal Kedatangan',
        5 => 'Ringkasan & Kirim',
    ];
    $orderFieldMeta = [
        'is_new_masjid' => [1, 'Pilihan lokasi masjid'],
        'masjid_id' => [1, 'Masjid/Musholla Terdaftar'],
        'new_masjid_name' => [1, 'Nama Masjid/Musholla Baru'],
        'address' => [1, 'Alamat Lengkap Masjid'],
        'pic_name' => [2, 'Nama Lengkap Pemesan'],
        'pic_phone' => [2, 'Nomor WhatsApp Aktif'],
        'contact_role' => [2, 'Peran Kontak'],
        'dkm_complaint' => [3, 'Keluhan / Rincian Layanan'],
        'ac_count' => [3, 'Jumlah Unit AC'],
        'service_items' => [3, 'Rincian AC & Layanan'],
        'service_date' => [4, 'Rencana Hari Servis'],
        'service_time' => [4, 'Waktu Kedatangan'],
        'notes' => [4, 'Catatan Tambahan'],
        'cf-turnstile-response' => [5, 'Verifikasi Keamanan'],
    ];
    $orderErrorTargets = [
        'masjid_id' => 'masjid_search_input',
        'new_masjid_name' => 'new_masjid_name',
        'address' => 'address',
        'pic_name' => 'pic_name',
        'pic_phone' => 'pic_phone',
        'service_items' => 'order-step-3',
        'service_date' => 'service_date',
        'service_time' => 'service_time',
        'notes' => 'notes',
        'cf-turnstile-response' => 'order-turnstile',
    ];
    $orderFormErrors = [];
    $firstOrderErrorStep = null;
    $firstOrderErrorTarget = null;
    foreach ($errors->getBag('default')->getMessages() as $field => $messages) {
        if ($field === 'track_order_number') {
            continue;
        }

        $baseField = $field;
        $label = null;
        if (preg_match('/^service_items\.(\d+)\.(.+)$/', $field, $matches)) {
            $baseField = 'service_items';
            $itemNumber = (int) $matches[1] + 1;
            $subLabels = [
                'ac_type' => 'Ukuran/Kapasitas PK',
                'service_category' => 'Keluhan / Jenis Layanan',
                'room_name' => 'Nama Ruang',
                'quantity' => 'Jumlah Unit',
                'ac_unit_id' => 'Unit AC Terdaftar',
            ];
            $label = 'Daftar AC #'.$itemNumber.' — '.($subLabels[$matches[2]] ?? ucfirst(str_replace('_', ' ', $matches[2])));
        }

        $meta = $orderFieldMeta[$baseField] ?? [1, ucfirst(str_replace('_', ' ', $baseField))];
        $step = $meta[0];
        $label ??= $meta[1];

        if ($firstOrderErrorStep === null || $step < $firstOrderErrorStep) {
            $firstOrderErrorStep = $step;
            $firstOrderErrorTarget = $orderErrorTargets[$baseField] ?? null;
        }

        foreach ($messages as $message) {
            $orderFormErrors[] = [
                'field' => $field,
                'step' => $step,
                'step_label' => $orderStepLabels[$step],
                'label' => $label,
                'message' => $message,
            ];
        }
    }
    $hasOrderFormErrors = count($orderFormErrors) > 0;
    $initialOrderStep = $firstOrderErrorStep ?? 1;
@endphp
<div class="max-w-[560px] mx-auto py-2 sm:py-4 space-y-4"
     @order-sticky-cta.window="handleStickyCta()"
     @order-nav-pesan.window="handleStickyNav()"
     x-data="{
        activeMode: '{{ ($errors->has('track_order_number') || request('order_number')) ? 'lacak' : 'pesan' }}',
        stepError: '',
        isSubmitting: false,
        turnstileEnabled: {{ !empty($turnstileSiteKey) ? 'true' : 'false' }},

        isNewMasjid: '{{ old('is_new_masjid', '0') }}',
        selectedMasjidId: '{{ old('masjid_id', '') }}',
        newMasjidName: '{{ old('new_masjid_name', '') }}',
        masjids: {{ Js::from($masjids) }},
        selectedMasjidUnits: [],
        importedUnitsNotice: false,
        masjidQuery: '',
        filteredMasjids: [],
        showDropdown: false,
        address: '{{ old('address', '') }}',
        picName: '{{ old('pic_name', '') }}',
        picPhone: '{{ old('pic_phone', '') }}',
        serviceDate: @js(old('service_date', now()->addDay()->toDateString())),
        serviceTime: @js(old('service_time', 'Pagi (08:30 - 11:30 WIB)')),
        notes: @js(old('notes', '')),
        contactRole: @js(old('contact_role', 'dkm')),
        contactRoles: [
            { value: 'dkm', label: 'Pengurus DKM' },
            { value: 'marbot', label: 'Marbot / Penjaga Masjid' },
            { value: 'warga', label: 'Warga di Masjid / Musholla' },
        ],

        get contactRoleLabel() {
            const found = this.contactRoles.find(r => r.value === this.contactRole);
            return found ? found.label : 'Pengurus DKM';
        },

        pkOptions: @js($orderPkRangeOptions),

        categoriesMeta: [
            {
                key: 'Cuci Rutin',
                title: 'Cuci Rutin / Pembersihan',
                desc: 'Cuci evaporator, filter indoor, dan kondensor outdoor'
            },
            {
                key: 'Kurang Dingin / Bocor Air',
                title: 'Kurang Dingin / Bocor Air',
                desc: 'Pembersihan mendalam, atasi air menetes, cek freon'
            },
            {
                key: 'Mati Total / Rusak',
                title: 'Mati Total / Rusak Berat',
                desc: 'Pengecekan kelistrikan, modul PCB, kapasitor, kompresor'
            }
        ],

        serviceTimeOptions: [
            { value: 'Pagi (08:30 - 11:30 WIB)', label: 'Pagi (08:30 - 11:30 WIB)', hint: 'Pagi sebelum Dzuhur' },
            { value: 'Siang Ba\'da Dzuhur (13:00 - 15:00 WIB)', label: 'Siang Ba\'da Dzuhur (13:00 - 15:00 WIB)', hint: 'Setelah sholat Dzuhur' },
            { value: 'Sore Ba\'da Ashar (16:00 - 17:30 WIB)', label: 'Sore Ba\'da Ashar (16:00 - 17:30 WIB)', hint: 'Setelah sholat Ashar' }
        ],

        serviceRows: @js($initialServiceRows),

        ratesMatrix: @js($orderRatesMatrix),

        getCategoryRate(catKey, pk) {
            let catRates = this.ratesMatrix[catKey] || this.ratesMatrix['Cuci Rutin'];
            return catRates[pk || '1 - 5 PK'] || 75000;
        },

        getRowRate(row) {
            let cat = row.service_category || 'Cuci Rutin';
            let catRates = this.ratesMatrix[cat] || this.ratesMatrix['Cuci Rutin'];
            let pk = row.ac_type || '1 - 5 PK';
            return catRates[pk] || 75000;
        },

        getRowSubtotal(row) {
            return (parseInt(row.quantity) || 1) * this.getRowRate(row);
        },

        get totalUnits() {
            return this.serviceRows.reduce((sum, r) => sum + (parseInt(r.quantity) || 1), 0);
        },

        get totalEstimatedAmount() {
            return this.serviceRows.reduce((sum, r) => sum + this.getRowSubtotal(r), 0);
        },

        get complaintSummary() {
            return this.serviceRows.map(r => {
                let room = r.room_name ? ` [${r.room_name}]` : '';
                return `${r.quantity}x ${r.ac_type} (${r.service_category}${room})`;
            }).join(', ');
        },

        get selectedMasjidDisplay() {
            if (this.isNewMasjid === '1') {
                return this.newMasjidName || 'Masjid Baru';
            }
            return this.masjidQuery || 'Masjid Terpilih';
        },

        get formattedServiceDate() {
            if (!this.serviceDate) {
                return 'Menunggu Konfirmasi Admin';
            }
            const parts = this.serviceDate.split('-').map(Number);
            if (parts.length !== 3 || parts.some(Number.isNaN)) {
                return this.serviceDate;
            }
            const date = new Date(parts[0], parts[1] - 1, parts[2]);
            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(date);
        },

        addRow() {
            if (this.serviceRows.length >= 20) return;
            this.serviceRows.push({
                room_name: '',
                ac_type: '1 - 5 PK',
                service_category: 'Cuci Rutin',
                quantity: 1,
                ac_unit_id: null,
            });
        },

        resetRows() {
            this.serviceRows = [
                {
                    room_name: '',
                    ac_type: '1 - 5 PK',
                    service_category: 'Cuci Rutin',
                    quantity: 1,
                    ac_unit_id: null,
                }
            ];
        },

        pkBandFor(pk) {
            const raw = String(pk || '').toUpperCase().replace(/[–—]/g, '-');
            if (raw.includes('<')) return '< 1 PK';
            if (raw.includes('>')) return '> 5 PK';
            if (/^\s*1\s*-\s*5\s*PK\s*$/.test(raw)) return '1 - 5 PK';

            const fraction = raw.match(/(\d+)\s*\/\s*(\d+)/);
            let value = null;
            if (fraction && Number(fraction[2]) > 0) {
                value = Number(fraction[1]) / Number(fraction[2]);
            } else {
                const decimal = raw.replace(',', '.').match(/(\d+(?:\.\d+)?)/);
                if (decimal) value = parseFloat(decimal[1]);
            }

            if (value === null) return '1 - 5 PK';
            if (value < 1) return '< 1 PK';
            if (value <= 5) return '1 - 5 PK';
            return '> 5 PK';
        },

        // Jumlah unit terdaftar yang masuk ke range PK tertentu (0 bila belum ada data).
        registeredQtyForPk(pk) {
            return this.selectedMasjidUnits
                .filter(u => this.pkBandFor(u.ac_type) === pk)
                .reduce((acc, u) => acc + (parseInt(u.quantity) || 1), 0);
        },

        // Batas jumlah per baris mengikuti jumlah terdaftar untuk range PK baris tersebut.
        // Bila belum ada data untuk range itu, bebas (maks 100). Boleh mengisi lebih sedikit.
        rowMaxQty(row) {
            const reg = this.registeredQtyForPk(row.ac_type);
            return reg > 0 ? reg : 100;
        },

        removeRow(index) {
            if (this.serviceRows.length > 1) {
                this.serviceRows.splice(index, 1);
            }
        },

        importRegisteredUnits() {
            if (!this.selectedMasjidUnits || this.selectedMasjidUnits.length === 0) return;
            this.serviceRows = this.selectedMasjidUnits.map(unit => ({
                room_name: unit.room_name || '',
                ac_type: this.pkBandFor(unit.ac_type),
                service_category: 'Cuci Rutin',
                quantity: parseInt(unit.quantity) || 1,
                ac_unit_id: unit.id,
            }));
            this.importedUnitsNotice = true;
            setTimeout(() => { this.importedUnitsNotice = false; }, 3000);
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        },

        selectMasjid(item) {
            this.selectedMasjidId = item.id;
            this.masjidQuery = item.name;
            this.address = item.address;
            this.picName = item.pic_name;
            this.picPhone = item.pic_phone;
            this.selectedMasjidUnits = item.ac_units || [];
            this.showDropdown = false;
            this.stepError = '';
        },

        switchMasjidMode(mode) {
            if (this.isNewMasjid === mode) {
                return;
            }
            this.isNewMasjid = mode;
            this.selectedMasjidId = '';
            this.masjidQuery = '';
            this.newMasjidName = '';
            this.address = '';
            this.picName = '';
            this.picPhone = '';
            this.selectedMasjidUnits = [];
            this.showDropdown = false;
            this.stepError = '';
            this.serviceRows = this.serviceRows.map(row => ({
                ...row,
                ac_unit_id: null,
            }));
        },

        searchMasjid() {
            if (!this.masjidQuery) {
                this.filteredMasjids = this.masjids;
            } else {
                let q = this.masjidQuery.toLowerCase();
                this.filteredMasjids = this.masjids.filter(m =>
                    m.name.toLowerCase().includes(q) || m.address.toLowerCase().includes(q)
                );
            }
        },

        isSuspiciousFakePhone(phone) {
            let normalized = String(phone || '').replace(/\D/g, '');
            if (normalized.startsWith('628')) {
                normalized = '08' + normalized.slice(3);
            }
            if (normalized.startsWith('080')) {
                return true;
            }
            const subscriber = normalized.slice(2);
            if (subscriber.length < 8) {
                return true;
            }
            if (/^(\d)\1+$/.test(subscriber)) {
                return true;
            }
            if (/(\d)\1{6,}/.test(subscriber)) {
                return true;
            }
            if (/^(\d{2})\1{3,}\d?$/.test(subscriber)) {
                return true;
            }
            const ascending = '01234567890123456789';
            const descending = '98765432109876543210';
            for (let i = 0; i <= subscriber.length - 7; i++) {
                const win = subscriber.slice(i, i + 7);
                if (ascending.includes(win) || descending.includes(win)) {
                    return true;
                }
            }
            return false;
        },
        // Langkah-langkah Formulir Bertahap (mulai dari langkah error pertama bila ada)
        step: {{ $initialOrderStep }},
        maxStep: 5,
        steps: [
            { n: 1, label: 'Lokasi' },
            { n: 2, label: 'Kontak' },
            { n: 3, label: 'Rincian AC' },
            { n: 4, label: 'Jadwal' },
            { n: 5, label: 'Ringkasan' },
        ],
        validateStep(n) {
            if (n === 1 && this.isNewMasjid === '0' && !this.selectedMasjidId) {
                this.showDropdown = true;
                return false;
            }
            const panel = document.getElementById('order-step-' + n);
            if (panel) {
                const fields = panel.querySelectorAll('input[required], select[required], textarea[required]');
                for (const f of fields) {
                    if (f.offsetParent === null) continue;
                    if (!f.checkValidity()) {
                        f.reportValidity();
                        f.focus();
                        return false;
                    }
                }
            }
            return true;
        },
        nextStep() {
            if (!this.validateStep(this.step)) return;
            if (this.step < this.steps.length) {
                this.step++;
                this.scrollToTop();
            }
        },
        prevStep() {
            if (this.step > 1) {
                this.step--;
                this.scrollToTop();
            }
        },
        goToStep(n) {
            if (n < 1 || n > this.steps.length || n === this.step || n > this.maxStep) return;
            if (n < this.step || this.validateStep(this.step)) {
                this.step = n;
                this.scrollToTop();
            }
        },
        openConfirmModal() {
            if (!this.validateStep(this.step)) return;
            this.$refs.confirmDialog.showModal();
        },
        closeConfirmModal() {
            this.$refs.confirmDialog.close();
        },
        confirmAndSubmit() {
            this.isSubmitting = true;
            this.$refs.confirmDialog.close();
            this.$refs.orderForm.submit();
        },
        scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        init() {
            this.$watch('step', () => this.syncStickyCta());
            this.$watch('activeMode', () => this.syncStickyCta());
            this.syncStickyCta();
        },
        syncStickyCta() {
            const label = document.querySelector('[data-order-sticky-cta-label]');
            if (!label) return;
            if (this.activeMode === 'lacak') {
                label.textContent = 'Isi Form Pesanan';
            } else if (this.step >= this.steps.length) {
                label.textContent = 'Kirim Pesanan';
            } else {
                label.textContent = 'Lanjutkan';
            }
        },
        handleStickyCta() {
            if (this.activeMode === 'lacak') {
                this.activeMode = 'pesan';
                this.scrollToTop();
                return;
            }
            if (this.step < this.steps.length) {
                this.nextStep();
            } else {
                this.openConfirmModal();
            }
        },
        handleStickyNav() {
            this.activeMode = 'pesan';
            this.scrollToTop();
        }
     }"
     x-init="
        filteredMasjids = masjids;
        @if(old('masjid_id'))
            let found = masjids.find(m => m.id == {{ old('masjid_id') }});
            if (found) { selectMasjid(found); }
        @endif

        {{-- Langkah awal sudah diatur dari $initialOrderStep, jadi form langsung terbuka di langkah error pertama. --}}
        {{-- PENTING: gunakan @js (bukan @json/json_encode) di dalam atribut x-init="..." agar kutip ganda JSON tidak memotong atribut HTML. --}}
        @if($hasOrderFormErrors)
            const targetEl = document.getElementById(@js($firstOrderErrorTarget));
            const formErrors = @js($orderFormErrors);
            const stepLabels = @js($orderStepLabels);
            this.$nextTick(() => {
                if (targetEl) {
                    const focusEl = targetEl.matches('input, select, textarea')
                        ? targetEl
                        : (targetEl.querySelector('input, select, textarea, button, [tabindex]') || targetEl);
                    if (typeof focusEl.focus === 'function') {
                        focusEl.focus({ preventScroll: true });
                    }
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (formErrors.length > 0) {
                    const messages = formErrors.map(e =>
                        '[' + (stepLabels[e.step] || ('Langkah ' + e.step)) + '] ' + e.label + ': ' + e.message
                    ).join('\n');
                    window.showToast?.(messages, 'error', 10000);
                }
            });
        @endif
     ">

    <!-- Judul Halaman -->
    <div class="text-center space-y-1.5 pt-1">
        <span class="inline-block bg-[#FEF7E6] text-[#925E12] border border-[#925E12] text-xs font-bold px-3 py-1 rounded-full">
            Layanan Resmi Perawatan AC Masjid
        </span>
        <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
            Pemesanan Servis AC Masjid
        </h1>
        <p class="text-sm sm:text-base text-[#374151] leading-relaxed">
            Formulir mudah untuk Pengurus DKM dan Marbot masjid.
        </p>
    </div>

    <!-- 2 Tab Besar: Pesan Servis Baru vs Cek Status Pesanan -->
    <div class="grid grid-cols-2 gap-1.5 sm:gap-2 bg-white p-1 sm:p-1.5 rounded-2xl border-2 border-[#78716C] shadow-xs">
        <button type="button"
                @click="activeMode = 'pesan'"
                :class="activeMode === 'pesan' ? 'bg-[#164236] text-white font-bold shadow-xs border-b-[3px] border-[#C68B2C]' : 'bg-transparent text-[#111827] hover:bg-[#FEF7E6] font-semibold'"
                class="min-h-[44px] sm:min-h-[50px] px-2.5 sm:px-3 py-2 sm:py-2.5 rounded-xl text-sm sm:text-base transition-colors cursor-pointer text-center">
            Pesan Servis Baru
        </button>
        <button type="button"
                @click="activeMode = 'lacak'"
                :class="activeMode === 'lacak' ? 'bg-[#164236] text-white font-bold shadow-xs border-b-[3px] border-[#C68B2C]' : 'bg-transparent text-[#111827] hover:bg-[#FEF7E6] font-semibold'"
                class="min-h-[44px] sm:min-h-[50px] px-2.5 sm:px-3 py-2 sm:py-2.5 rounded-xl text-sm sm:text-base transition-colors cursor-pointer text-center">
            Cek Status Pesanan
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 2: CEK STATUS PESANAN (FOKUS & LEGA) -->
    <!-- ========================================================================= -->
    <div x-show="activeMode === 'lacak'" x-cloak class="bg-white rounded-2xl border-2 border-[#78716C] border-t-4 border-t-[#C68B2C] p-4 sm:p-6 shadow-sm space-y-4">
        <div class="space-y-1">
            <h2 class="text-xl font-bold text-[#111827]">Cek Status Pesanan Anda</h2>
            <p class="text-sm sm:text-base text-[#374151] leading-relaxed">
                Masukkan nomor pesanan yang tertera di pesan WhatsApp atau bukti pengiriman Anda.
            </p>
        </div>

        <form method="GET" action="{{ route('order.track') }}" class="space-y-4">
            <div class="space-y-1.5">
                <label for="track_order_number" class="block text-base font-bold text-[#111827]">
                    Nomor Pesanan
                </label>
                <input type="text"
                       id="track_order_number"
                       name="order_number"
                       value="{{ old('track_order_number', request('order_number')) }}"
                       required
                       placeholder="Contoh: SO-{{ now()->format('Ymd') }}-A1B2C3"
                       class="w-full min-h-[52px] px-4 py-3 bg-white border-2 {{ $errors->has('track_order_number') ? 'border-red-500 bg-red-50' : 'border-[#78716C]' }} rounded-xl text-[#111827] text-base sm:text-lg font-mono font-bold placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                @error('track_order_number')
                    <p class="text-sm text-red-700 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="btn-cta-sheen w-full min-h-[54px] px-5 py-3 bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base rounded-xl border-b-[3px] border-[#C68B2C] transition-colors cursor-pointer flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="M21 21l-4.35-4.35"></path>
                </svg>
                <span>Cari Pesanan Saya</span>
            </button>
        </form>
    </div>

    <!-- Kartu Formulir Solid (Tanpa Glassmorphism) -->
    <div x-show="activeMode === 'pesan'" x-cloak class="bg-white rounded-xl border border-gray-200 p-5 sm:p-7 shadow-sm">
        <form method="POST" action="{{ route('order.store') }}" class="space-y-6" novalidate x-ref="orderForm" @submit.prevent="step < steps.length ? nextStep() : openConfirmModal()">
            @csrf

            <!-- Kolom Jebakan Honeypot untuk Bot Spam -->
            <div style="display:none;" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>

            <input type="hidden" name="is_new_masjid" :value="isNewMasjid">
            <input type="hidden" name="masjid_id" :value="isNewMasjid === '0' ? selectedMasjidId : ''">
            <input type="hidden" name="dkm_complaint" :value="complaintSummary">
            <input type="hidden" name="ac_count" :value="totalUnits">
            <input type="hidden" name="service_time" :value="serviceTime">
            <input type="hidden" name="contact_role" :value="contactRole">

            @if($hasOrderFormErrors)
            <!-- Ringkasan error server-side: selalu terlihat, klik untuk lompat ke langkah yang salah -->
            <div role="alert" class="rounded-xl border-2 border-red-400 bg-red-50 p-4 space-y-2">
                <p class="text-sm sm:text-base font-bold text-red-800">
                    Pesanan belum terkirim — mohon perbaiki {{ count($orderFormErrors) }} kesalahan berikut:
                </p>
                <ul class="space-y-1.5 list-none">
                    @foreach($orderFormErrors as $orderError)
                    <li>
                        <button type="button" @click="step = {{ (int) $orderError['step'] }}"
                                class="text-left text-sm font-semibold text-red-800 underline decoration-red-400 underline-offset-2 hover:text-red-900 cursor-pointer">
                            {{ $orderError['step_label'] }} — {{ $orderError['label'] }}:
                            <span class="font-normal">{{ $orderError['message'] }}</span>
                        </button>
                    </li>
                    @endforeach
                </ul>
                <p class="text-xs sm:text-sm text-red-700">
                    Isian Anda tetap tersimpan. Perbaiki bagian yang ditandai merah, lalu kirim ulang.
                </p>
            </div>
            @endif

            <!-- Indikator Langkah Formulir -->
            <div class="flex items-center justify-between gap-1" x-data="{
                    errorSteps: @js(array_values(array_unique(array_column($orderFormErrors ?? [], 'step')))),
                    hasErrors: @js((bool) $hasOrderFormErrors),
                }">
                <template x-for="s in steps" :key="s.n">
                    <button type="button" @click="goToStep(s.n)"
                            :class="[
                                step === s.n ? 'bg-[#1E3E34] text-white shadow-sm' :
                                (hasErrors && errorSteps.includes(s.n) ? 'bg-red-100 text-red-700 ring-2 ring-red-300' :
                                    (s.n <= maxStep ? 'bg-[#EBF2EE] text-[#1E3E34]' : 'bg-gray-100 text-[#111827]'))
                            ]"
                            class="flex-1 min-h-[42px] px-1 rounded-lg text-[11px] sm:text-xs font-bold transition-colors cursor-pointer flex items-center justify-center gap-1.5 relative">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] shrink-0"
                              :class="step === s.n ? 'bg-white text-[#1E3E34]' : (s.n < step ? 'bg-[#1E3E34] text-white' : (hasErrors && errorSteps.includes(s.n) ? 'bg-red-300 text-red-800' : 'bg-gray-200 text-[#111827]'))"
                              x-text="s.n < step ? '✓' : s.n"></span>
                        <span class="hidden sm:inline" x-text="s.label"></span>
                        <span x-show="hasErrors && errorSteps.includes(s.n) && step !== s.n"
                              class="absolute top-1 right-1 w-4 h-4 rounded-full bg-red-500 text-white text-[9px] flex items-center justify-center"
                              aria-label="Ada kesalahan pada langkah ini">!</span>
                    </button>
                </template>
            </div>

            <!-- BAGIAN 1: LOKASI MASJID -->
            <div id="order-step-1" x-show="step === 1" x-cloak class="space-y-4">
                <div class="pb-2 border-b border-[#78716C]">
                    <h2 class="text-base font-semibold text-gray-900">
                        1. Lokasi Masjid atau Musholla
                    </h2>
                </div>

                <!-- 2 Kartu Pilihan Besar: Sudah Pernah Servis vs Masjid Baru -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <button type="button"
                            @click="switchMasjidMode('0')"
                            :aria-pressed="isNewMasjid === '0'"
                            :class="isNewMasjid === '0' ? 'border-[#164236] bg-[#EBF2EE] ring-2 ring-[#164236]/15 shadow-xs' : 'border-[#78716C] bg-[#FAF9F6] hover:border-[#164236]/55 hover:bg-[#EBF2EE]/45'"
                            class="min-h-[86px] sm:min-h-[96px] p-3 sm:p-3.5 rounded-xl border-2 text-left cursor-pointer transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <span :class="isNewMasjid === '0' ? 'bg-[#164236] text-white' : 'bg-[#EBF2EE] text-[#164236] border border-[#164236]/20'"
                                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg class="w-4 h-4 sm:w-[18px] sm:h-[18px]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                            </span>
                            <span :class="isNewMasjid === '0' ? 'bg-[#164236] text-white' : 'bg-white border-2 border-[#78716C]'"
                                  class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg x-show="isNewMasjid === '0'" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5">
                            <span :class="isNewMasjid === '0' ? 'text-[#164236]' : 'text-[#111827]'"
                                  class="block font-bold text-sm sm:text-base leading-snug">Sudah Pernah Servis</span>
                            <span class="block text-xs sm:text-sm mt-0.5 leading-snug text-[#374151]">Cari masjid terdaftar</span>
                        </div>
                    </button>

                    <button type="button"
                            @click="switchMasjidMode('1')"
                            :aria-pressed="isNewMasjid === '1'"
                            :class="isNewMasjid === '1' ? 'border-solid border-[#925E12] bg-[#FEF7E6] ring-2 ring-[#C68B2C]/20 shadow-xs' : 'border-dashed border-[#78716C] bg-white hover:border-[#78716C] hover:bg-[#FEF7E6]/50'"
                            class="min-h-[86px] sm:min-h-[96px] p-3 sm:p-3.5 rounded-xl border-2 text-left cursor-pointer transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <span :class="isNewMasjid === '1' ? 'bg-[#925E12] text-white' : 'bg-[#FEF7E6] text-[#925E12] border border-[#925E12]/35'"
                                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg class="w-4 h-4 sm:w-[18px] sm:h-[18px]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                            </span>
                            <span :class="isNewMasjid === '1' ? 'bg-[#925E12] text-white' : 'bg-white border-2 border-[#C68B2C]/55'"
                                  class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg x-show="isNewMasjid === '1'" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5">
                            <span :class="isNewMasjid === '1' ? 'text-[#925E12]' : 'text-[#111827]'"
                                  class="block font-bold text-sm sm:text-base leading-snug">Daftarkan Baru</span>
                            <span class="block text-xs sm:text-sm mt-0.5 leading-snug text-[#374151]">Masjid belum terdaftar</span>
                        </div>
                    </button>
                </div>

                <!-- Input Pencarian Masjid Terdaftar -->
                <div x-show="isNewMasjid === '0'" class="relative space-y-1.5" @click.away="showDropdown = false">
                    <label for="masjid_search_input" class="block text-base font-bold text-[#111827]">
                        Cari Nama Masjid / Musholla
                    </label>
                    <div class="flex items-stretch">
                        <input type="text"
                               id="masjid_search_input"
                               x-model="masjidQuery"
                               @focus="showDropdown = true; searchMasjid()"
                               @input="searchMasjid(); showDropdown = true"
                               placeholder="Ketik nama masjid (contoh: Al-Muhajirin)"
                               class="flex-1 min-w-0 min-h-[50px] px-4 py-3 bg-white border-2 border-r-0 border-[#78716C] rounded-l-xl text-[#111827] text-base font-medium placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                        <button type="button"
                                @click="showDropdown = !showDropdown; if (showDropdown) searchMasjid()"
                                aria-label="Tampilkan daftar masjid"
                                :aria-expanded="showDropdown.toString()"
                                aria-controls="masjid_dropdown_list"
                                class="min-h-[50px] w-12 sm:w-14 shrink-0 bg-[#F6F5F0] hover:bg-[#EBF2EE] border-2 border-[#78716C] rounded-r-xl text-[#111827] flex items-center justify-center transition-colors cursor-pointer">
                            <svg class="w-5 h-5 transition-transform duration-150" :class="showDropdown ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                    </div>

                    <!-- Kotak Rekomendasi Autocomplete Lega -->
                    <div id="masjid_dropdown_list"
                         x-show="showDropdown && filteredMasjids.length > 0"
                         class="absolute z-30 left-0 right-0 mt-1 bg-white border-2 border-[#78716C] rounded-xl shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="item in filteredMasjids" :key="item.id">
                            <button type="button"
                                    @click="selectMasjid(item)"
                                    class="w-full text-left px-4 py-3.5 hover:bg-[#FEF7E6] border-b border-[#78716C] last:border-0 transition-colors cursor-pointer">
                                <span class="block text-base font-bold text-[#111827]" x-text="item.name"></span>
                                <span class="block text-sm text-[#374151] mt-0.5" x-text="item.address"></span>
                            </button>
                        </template>
                    </div>

                    @error('masjid_id')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Input Nama & Alamat Masjid Baru -->
                <div x-show="isNewMasjid === '1'" x-cloak class="space-y-4">
                    <div class="space-y-1.5">
                        <label for="new_masjid_name" class="block text-base font-bold text-[#111827]">
                            Nama Masjid atau Musholla Baru
                        </label>
                        <input type="text"
                               name="new_masjid_name"
                               id="new_masjid_name"
                               x-model="newMasjidName"
                               placeholder="Contoh: Masjid Jamie Al-Barkah"
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#78716C] rounded-xl text-[#111827] text-base placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                        @error('new_masjid_name')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="address" class="block text-base font-bold text-[#111827]">
                            Alamat Lengkap Masjid <span class="text-red-600" aria-hidden="true">*</span>
                        </label>
                        <textarea name="address"
                                  id="address"
                                  rows="2"
                                  x-model="address"
                                  required
                                  placeholder="Contoh: Jl. Melati No. 12, RT 03/RW 05, Kel. Sukamaju, Kec. Cilodong, Depok"
                                  class="w-full px-4 py-3 bg-white border-2 border-[#78716C] rounded-xl text-[#111827] text-base placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30"></textarea>
                        @error('address')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Kotak Daftar AC Terdaftar di Masjid Ini -->
                <div x-show="isNewMasjid === '0' && selectedMasjidId" x-cloak class="space-y-2">
                    <template x-if="selectedMasjidUnits.length > 0">
                        <div class="p-3 sm:p-4 rounded-xl bg-[#EBF2EE] border-2 border-[#164236]/30 space-y-2.5 sm:space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm sm:text-base font-bold text-[#164236]">
                                    Daftar AC di Masjid Ini:
                                </span>
                                <span class="px-2.5 sm:px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-[#925E12] text-white whitespace-nowrap shrink-0"
                                      x-text="'Total ' + selectedMasjidUnits.reduce((acc, u) => acc + (parseInt(u.quantity) || 1), 0) + ' Unit'"></span>
                            </div>

                            <div class="divide-y divide-[#78716C] bg-white rounded-xl border border-[#78716C] overflow-hidden text-sm sm:text-base">
                                <template x-for="unit in selectedMasjidUnits" :key="unit.id">
                                    <div class="p-2.5 sm:p-3 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <strong class="text-[#111827] block" x-text="unit.room_name"></strong>
                                            <span class="text-[#374151] text-sm" x-text="(unit.brand ? unit.brand + ' • ' : '') + unit.ac_type"></span>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#78716C] text-[#111827] font-bold text-xs sm:text-sm whitespace-nowrap shrink-0"
                                              x-text="(unit.quantity || 1) + ' Unit'"></span>
                                    </div>
                                </template>
                            </div>

                            <button type="button"
                                    @click="importRegisteredUnits()"
                                    class="w-full min-h-[46px] px-4 py-2.5 rounded-lg bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-sm cursor-pointer transition-colors">
                                Isi Rincian AC dari Daftar Ini
                            </button>
                            <p x-show="importedUnitsNotice" x-cloak class="text-xs font-semibold text-[#164236]">
                                Daftar AC berhasil dimasukkan ke rincian. Silakan sesuaikan jenis layanannya.
                            </p>
                        </div>
                    </template>

                    <template x-if="selectedMasjidUnits.length === 0">
                        <div class="p-4 rounded-xl bg-[#F6F5F0] border border-[#78716C] text-sm text-[#111827]">
                            <strong class="text-[#111827] block">Belum ada daftar unit AC tersimpan untuk masjid ini.</strong>
                            <span>Teknisi kami akan mencatat kapasitas PK unit AC saat datang ke lokasi.</span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- BAGIAN 2: KONTAK -->
            <div id="order-step-2" x-show="step === 2" x-cloak class="space-y-4 pt-2">
                <h2 class="text-base font-semibold text-gray-900 pb-2 border-b border-[#78716C]">
                    2. Siapa yang Memesan?
                </h2>

                <!-- Pilihan Peran Kontak -->
                <div class="space-y-2">
                    <span class="block text-base font-bold text-[#111827]">Pilih peran Anda:</span>
                    <div class="grid grid-cols-1 gap-2">
                        <template x-for="role in contactRoles" :key="role.value">
                            <button type="button"
                                    @click="contactRole = role.value"
                                    :aria-pressed="contactRole === role.value"
                                    :class="contactRole === role.value ? 'border-[#164236] bg-[#EBF2EE] ring-2 ring-[#164236]/15' : 'border-[#78716C] bg-[#FAF9F6] hover:border-[#164236]/55'"
                                    class="min-h-[52px] px-4 py-3 rounded-xl border-2 text-left font-bold text-sm sm:text-base text-[#111827] flex items-center justify-between gap-3 cursor-pointer transition-all">
                                <span x-text="role.label"></span>
                                <span :class="contactRole === role.value ? 'bg-[#164236] text-white' : 'bg-white border-2 border-[#78716C]'"
                                      class="w-5 h-5 rounded-full flex items-center justify-center shrink-0" aria-hidden="true">
                                    <svg x-show="contactRole === role.value" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#78716C] space-y-4">
                    <div class="space-y-1.5">
                        <label for="pic_name" class="block text-base font-bold text-[#111827]">
                            Nama Lengkap <span class="text-red-600" aria-hidden="true">*</span>
                        </label>
                        <input type="text"
                               name="pic_name"
                               id="pic_name"
                               x-model="picName"
                               required
                               placeholder="Contoh: Bapak H. Bambang"
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#78716C] rounded-xl text-[#111827] text-base placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                        @error('pic_name')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="pic_phone" class="block text-base font-bold text-[#111827]">
                                Nomor WhatsApp Aktif <span class="text-red-600" aria-hidden="true">*</span>
                            </label>
                            <span x-show="picPhone.length > 0"
                                  x-cloak
                                  class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#925E12]"
                                  x-text="picPhone.length + ' digit'"></span>
                        </div>
                        <span id="pic_phone-hint" class="block text-xs sm:text-sm text-[#374151]">
                            Format: Hanya angka, diawali <strong>08</strong> (10–14 digit) atau <strong>628</strong> (maks. 15 digit). Contoh: <code class="font-mono">081284561920</code>
                        </span>
                        <input type="tel"
                               inputmode="numeric"
                               autocomplete="tel"
                               autocorrect="off"
                               autocapitalize="none"
                               spellcheck="false"
                               minlength="10"
                               maxlength="15"
                               pattern="(08[0-9]{8,12}|628[0-9]{8,12})"
                               required
                               name="pic_phone"
                               id="pic_phone"
                               x-model="picPhone"
                               aria-describedby="pic_phone-hint"
                               data-error="pic_phone-error"
                               @error('pic_phone') aria-invalid="true" @enderror
                               placeholder="081284561920"
                               class="wa-phone-input w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#78716C] rounded-xl text-[#111827] text-base font-mono font-bold placeholder-[#1F2937] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                        <p id="pic_phone-error" class="wa-phone-error text-xs sm:text-sm font-semibold text-red-700 mt-1">
                            Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                        </p>
                        @error('pic_phone')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- BAGIAN 3: RINCIAN AC & KATEGORI LAYANAN SERVIS -->
            <div id="order-step-3" x-show="step === 3" x-cloak class="space-y-4 pt-2">
                <div class="pb-2 border-b border-[#78716C]">
                    <h2 class="text-base font-semibold text-gray-900">
                        3. Rincian AC & Kategori Layanan Servis
                    </h2>
                    <p class="text-xs text-[#374151]">
                        Bisa memilih lebih dari 1 jenis AC dan kategori servis dalam satu pesanan.
                    </p>
                </div>

                @error('service_items')
                    <div role="alert" class="rounded-xl border-2 border-red-400 bg-red-50 p-4 space-y-1">
                        <p class="text-sm sm:text-base font-bold text-red-800">Rincian AC belum sesuai:</p>
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        <p class="text-xs sm:text-sm text-red-700">Kurangi jumlah unit pada baris yang ditandai, atau sesuaikan dengan unit terdaftar masjid.</p>
                    </div>
                @enderror
                @if($errors->has('service_items.*'))
                    <div role="alert" class="rounded-xl border-2 border-red-400 bg-red-50 p-4 space-y-1.5">
                        <p class="text-sm sm:text-base font-bold text-red-800">Rincian AC belum sesuai:</p>
                        <ul class="list-disc ps-5 space-y-1">
                            @foreach($errors->get('service_items.*') as $serviceItemError)
                            <li class="text-sm font-semibold text-red-700">{{ $serviceItemError }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Daftar Baris Item AC -->
                <div class="space-y-5">
                        <template x-for="(row, index) in serviceRows" :key="index">
                            <div :class="index % 2 === 0 ? 'border-[#78716C] bg-white' : 'border-[#78716C] bg-[#FFFDF7]'"
                                 class="rounded-2xl border-2 overflow-hidden shadow-sm">
                                <input type="hidden" :name="'service_items[' + index + '][ac_type]'" :value="row.ac_type">
                                <input type="hidden" :name="'service_items[' + index + '][service_category]'" :value="row.service_category">
                                <input type="hidden" :name="'service_items[' + index + '][room_name]'" :value="row.room_name">
                                <input type="hidden" :name="'service_items[' + index + '][quantity]'" :value="row.quantity">
                                <input type="hidden" :name="'service_items[' + index + '][ac_unit_id]'" :value="row.ac_unit_id || ''">

                                <!-- Header Strip Penuh Per Kartu -->
                                <div :class="index % 2 === 0 ? 'bg-[#164236] text-white' : 'bg-[#925E12] text-white'"
                                     class="px-3 sm:px-4 py-2.5 sm:py-3 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span :class="index % 2 === 0 ? 'bg-[#F2C96B] text-[#111827]' : 'bg-[#FEF7E6] text-[#925E12]'"
                                              class="w-7 h-7 rounded-full font-extrabold text-xs inline-flex items-center justify-center shrink-0"
                                              x-text="'#' + (index + 1)"></span>
                                        <div class="min-w-0">
                                            <span class="block font-bold text-white text-sm sm:text-base leading-tight"
                                                  x-text="'Daftar AC #' + (index + 1)"></span>
                                            <span :class="index % 2 === 0 ? 'text-[#D8E7DF]' : 'text-[#FEF7E6]/90'"
                                                  class="block text-xs truncate"
                                                  x-text="row.ac_type + ' • ' + (row.quantity || 1) + ' Unit' + (row.room_name ? ' • ' + row.room_name : '')"></span>
                                        </div>
                                    </div>
                                    <button type="button"
                                            x-show="serviceRows.length > 1"
                                            @click="removeRow(index)"
                                            class="min-h-[44px] px-3 py-1 rounded-lg bg-white/95 hover:bg-red-50 text-red-700 border border-red-500 font-bold text-xs sm:text-sm shrink-0 cursor-pointer">
                                        Hapus
                                    </button>
                                </div>

                                <!-- Body Kartu -->
                                <div class="p-3 sm:p-4 space-y-3.5 sm:space-y-4">
                                    <!-- Pilihan Kapasitas PK (Tombol Grid Lega) -->
                                    <div class="space-y-2">
                                        <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                            A. Ukuran / Kapasitas PK AC:
                                        </label>
                                        <div class="grid grid-cols-3 gap-1.5 sm:gap-2">
                                            <template x-for="pk in pkOptions" :key="pk">
                                                <button type="button"
                                                        @click="row.ac_type = pk"
                                                        :class="row.ac_type === pk ? 'bg-[#164236] text-[#FEF7E6] border-[#C68B2C] font-bold shadow-xs' : 'bg-white text-[#111827] border-[#78716C] hover:bg-[#FEF7E6] hover:border-[#78716C] font-semibold'"
                                                        class="min-h-[44px] px-1 sm:px-1.5 py-2 rounded-xl border-2 text-xs sm:text-sm transition-colors cursor-pointer text-center"
                                                        x-text="pk">
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Pilihan 3 Kategori Servis Berbentuk Kartu Besar dengan Harga Live -->
                                    <div class="space-y-2">
                                        <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                            B. Keluhan / Jenis Layanan:
                                        </label>
                                        <div class="space-y-2">
                                            <template x-for="cat in categoriesMeta" :key="cat.key">
                                                <button type="button"
                                                        @click="row.service_category = cat.key"
                                                        :class="row.service_category === cat.key ? 'border-[#925E12] bg-[#FEF7E6]' : 'border-[#78716C] bg-white hover:border-[#78716C]'"
                                                        class="w-full p-3 sm:p-3.5 rounded-xl border-2 text-left cursor-pointer transition-colors flex items-center justify-between gap-2.5 sm:gap-3">
                                                    <div>
                                                        <span class="block font-bold text-sm sm:text-base text-[#111827]" x-text="cat.title"></span>
                                                        <span class="block text-xs sm:text-sm text-[#374151] mt-0.5" x-text="cat.desc"></span>
                                                    </div>
                                                    <div class="text-right shrink-0">
                                                        <span class="block font-bold text-sm sm:text-base text-[#164236] whitespace-nowrap" x-text="'Rp ' + formatRupiah(getCategoryRate(cat.key, row.ac_type))"></span>
                                                        <span class="block text-xs font-bold"
                                                              :class="row.service_category === cat.key ? 'text-[#925E12]' : 'text-[#374151]'"
                                                              x-text="row.service_category === cat.key ? 'DIPILIH' : 'per unit'"></span>
                                                    </div>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                <!-- Jumlah Unit (Quantity) Counter -->
                                <div class="space-y-1.5">
                                    <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                        Jumlah Unit: <span class="text-red-600" aria-hidden="true">*</span>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                @click="if (row.quantity > 1) row.quantity--"
                                                :class="row.quantity <= 1 ? 'bg-gray-100 text-[#4B5563] border-[#78716C] cursor-not-allowed' : 'bg-white text-[#111827] border-[#78716C] hover:bg-[#EBF2EE]'"
                                                class="w-12 h-12 rounded-xl border-2 font-bold text-xl flex items-center justify-center cursor-pointer">
                                            &minus;
                                        </button>
                                        <input type="number"
                                               x-model.number="row.quantity"
                                               min="1"
                                               :max="rowMaxQty(row)"
                                               @change="if (!row.quantity || row.quantity < 1) row.quantity = 1; if (row.quantity > rowMaxQty(row)) row.quantity = rowMaxQty(row);"
                                               class="w-20 h-12 text-center rounded-xl border-2 border-[#78716C] bg-white font-bold text-base text-[#111827] outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                                        <button type="button"
                                                @click="if (row.quantity < rowMaxQty(row)) row.quantity++"
                                                :class="row.quantity >= rowMaxQty(row) ? 'bg-gray-200 text-[#4B5563] cursor-not-allowed' : 'bg-[#1E3E34] hover:bg-[#142B24] text-white'"
                                                class="w-12 h-12 rounded-xl font-bold text-xl flex items-center justify-center cursor-pointer">
                                            +
                                        </button>
                                    </div>
                                    <p x-show="rowMaxQty(row) < 100" x-cloak class="text-xs text-[#1E3E34] mt-1">
                                        Maks. <span x-text="rowMaxQty(row)"></span> unit.
                                    </p>
                                </div>
                            </div>

                                <!-- Footer Subtotal Baris -->
                                <div :class="index % 2 === 0 ? 'bg-[#F6F5F0] border-t border-[#78716C]' : 'bg-[#FEF7E6]/70 border-t border-[#C68B2C]/35'"
                                     class="px-3 sm:px-4 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-1 text-sm sm:text-base">
                                    <span class="text-[#111827]">
                                        Tarif: <strong class="text-[#111827]" x-text="'Rp ' + formatRupiah(getRowRate(row)) + ' / unit'"></strong>
                                    </span>
                                    <span class="font-bold text-[#164236]" x-text="'Subtotal: Rp ' + formatRupiah(getRowSubtotal(row))"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                <!-- Tombol Tambah Jenis AC Lain -->
                <button type="button"
                        @click="addRow()"
                        class="w-full min-h-[52px] py-3 px-4 rounded-xl border-2 border-dashed border-[#925E12] bg-[#FEF7E6] hover:bg-[#925E12] hover:text-white text-[#925E12] font-bold text-base flex items-center justify-center gap-2 cursor-pointer transition-colors">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Jenis AC / Keluhan Lain</span>
                </button>
            </div>

            <!-- BAGIAN 4: JADWAL -->
            <div id="order-step-4" x-show="step === 4" x-cloak class="space-y-4 pt-2">
                <h2 class="text-base font-semibold text-gray-900 pb-2 border-b border-[#78716C]">
                    4. Jadwal Kedatangan
                </h2>

                <div class="space-y-1.5">
                    <label for="service_date" class="block text-base font-bold text-[#111827]">
                        Rencana Hari Servis (Opsional)
                    </label>
                    <input type="date"
                           name="service_date"
                           id="service_date"
                           x-model="serviceDate"
                           value="{{ old('service_date', now()->addDay()->toDateString()) }}"
                           min="{{ now()->toDateString() }}"
                           @error('service_date') aria-invalid="true" aria-describedby="service_date-error" @enderror
                           class="w-full min-h-[50px] px-4 py-2.5 bg-white border-2 {{ $errors->has('service_date') ? 'border-red-500 bg-red-50' : 'border-[#78716C]' }} rounded-xl text-[#111827] text-base font-semibold focus:outline-none focus:border-[#164236]">
                    @error('service_date')
                        <p id="service_date-error" role="alert" class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="service_time" class="block text-base font-bold text-[#111827]">
                        Pilihan Waktu Kedatangan:
                    </label>
                    <select name="service_time"
                            id="service_time"
                            x-model="serviceTime"
                            class="w-full min-h-[46px] px-4 py-2.5 bg-white border border-[#78716C] rounded-lg text-gray-900 text-sm focus:outline-none focus:border-[#1E3E34]">
                        <template x-for="opt in serviceTimeOptions" :key="opt.value">
                            <option :value="opt.value" x-text="opt.label + ' — ' + opt.hint"></option>
                        </template>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="notes" class="block text-base font-bold text-[#111827]">
                        Catatan Tambahan <span class="font-normal text-[#374151]">(opsional)</span>
                    </label>
                    <input type="text"
                           name="notes"
                           id="notes"
                           x-model="notes"
                           placeholder="Contoh: Butuh tangga tinggi untuk ruang sholat utama"
                           maxlength="1000"
                           @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                           class="w-full min-h-[50px] px-4 py-3 bg-white border-2 {{ $errors->has('notes') ? 'border-red-500 bg-red-50' : 'border-[#78716C]' }} rounded-xl text-[#111827] text-base placeholder-[#1F2937] focus:outline-none focus:border-[#164236]">
                    @error('notes')
                        <p id="notes-error" role="alert" class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- BAGIAN 5: RINGKASAN (READ-ONLY) & KIRIM -->
            <div id="order-step-5" x-show="step === 5" x-cloak class="space-y-4 pt-2">
                <h2 class="text-base font-semibold text-gray-900 pb-2 border-b border-[#78716C]">
                    5. Periksa Ringkasan Pesanan
                </h2>

                <div class="bg-white border-2 border-[#164236] border-t-4 border-t-[#C68B2C] rounded-2xl p-4 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#78716C]">
                        <h3 class="text-lg sm:text-xl font-bold text-[#111827]">Ringkasan Pesanan Anda</h3>
                        <span class="px-2.5 py-1 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#925E12] text-xs font-bold whitespace-nowrap shrink-0">
                            Siap Ditinjau
                        </span>
                    </div>

                    <div class="space-y-1.5 text-sm sm:text-base text-[#374151] pb-3 border-b border-[#78716C]">
                        <div>Masjid: <strong class="text-[#111827]" x-text="selectedMasjidDisplay"></strong></div>
                        <div x-show="isNewMasjid === '1'">Alamat: <strong class="text-[#111827]" x-text="address || 'Belum diisi'"></strong></div>
                        <div>Pemesan: <strong class="text-[#111827]" x-text="contactRoleLabel + ' — ' + (picName || 'Belum diisi')"></strong></div>
                        <div>WhatsApp: <strong class="text-[#111827]" x-text="picPhone || 'Belum diisi'"></strong></div>
                        <div>Hari &amp; Tanggal: <strong class="text-[#111827]" x-text="formattedServiceDate"></strong></div>
                        <div>Waktu: <strong class="text-[#111827]" x-text="serviceTime"></strong></div>
                        <div x-show="notes.trim() !== ''">Catatan: <strong class="text-[#111827]" x-text="notes"></strong></div>
                    </div>

                    <div class="space-y-2 text-sm sm:text-base">
                        <template x-for="(row, idx) in serviceRows" :key="'summary-' + idx">
                            <div class="flex justify-between gap-3">
                                <span class="text-[#374151]">
                                    <strong class="text-[#111827]" x-text="row.quantity + 'x ' + row.ac_type"></strong>
                                    <span x-text="' (' + row.service_category + (row.room_name ? ' - ' + row.room_name : '') + ')'"></span>
                                </span>
                                <strong class="text-[#111827] shrink-0" x-text="'Rp ' + formatRupiah(getRowSubtotal(row))"></strong>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t-2 border-[#78716C] flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-base font-bold text-[#111827]">Perkiraan Biaya Awal</span>
                            <span class="block text-xs sm:text-sm text-[#374151]">*Belum pasti, menyesuaikan kondisi di lokasi</span>
                        </div>
                        <span class="text-xl sm:text-2xl font-bold text-[#164236] shrink-0">
                            Rp <span x-text="formatRupiah(totalEstimatedAmount)"></span>
                        </span>
                    </div>
                </div>

                <p class="text-sm text-[#374151] text-center">
                    Ingin mengubah data? Tekan <strong>Kembali</strong> pada langkah yang ingin diperbaiki.
                </p>

                @if(!empty($turnstileSiteKey))
                    <!-- Verifikasi Keamanan Otomatis (Cloudflare Turnstile) -->
                    <div class="bg-white rounded-2xl border border-[#78716C] p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#111827]">Verifikasi Keamanan Otomatis</span>
                            <span class="text-[11px] font-semibold text-[#164236] bg-[#EBF2EE] border border-[#164236]/20 px-2 py-0.5 rounded-md">Anti-Bot</span>
                        </div>
                        <div class="cf-turnstile" id="order-turnstile" tabindex="-1"
                             data-sitekey="{{ $turnstileSiteKey }}"
                             data-theme="light"
                             data-language="id"></div>
                        @error('cf-turnstile-response')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <!-- Navigasi Langkah -->
            <div class="flex items-center justify-between gap-3 pt-2">
                <button type="button" x-show="step > 1" x-cloak @click="prevStep()"
                        class="min-h-[48px] px-5 py-3 rounded-lg border border-[#78716C] bg-white text-gray-700 font-semibold text-sm hover:bg-gray-50 transition-colors cursor-pointer">
                    &larr; Kembali
                </button>
                <button type="button" x-show="step < steps.length" x-cloak @click="nextStep()"
                        class="flex-1 sm:flex-none sm:ml-auto min-h-[48px] px-6 py-3 bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-base rounded-lg transition-colors cursor-pointer">
                    Lanjut &rarr;
                </button>
                <button type="submit" x-show="step === steps.length" x-cloak
                        class="flex-1 min-h-[48px] py-3.5 px-6 bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-base rounded-lg transition-colors focus:ring-2 focus:ring-[#1E3E34] focus:ring-offset-2 flex items-center justify-center cursor-pointer">
                    Kirim Pesanan Servis
                </button>
            </div>
        </form>
    </div>

    <!-- MODAL KONFIRMASI PENGIRIMAN PESANAN -->
    <dialog id="order-confirm-dialog"
            x-ref="confirmDialog"
            closedby="any"
            aria-labelledby="order-confirm-title"
            class="m-auto w-[min(94vw,30rem)] rounded-2xl border border-[#78716C] bg-white p-0 text-[#111827] shadow-2xl overflow-hidden">
        <!-- Header Zamrud Motif Kisi Halus + Aksen Emas -->
        <div class="emerald-lattice-bg bg-[#164236] border-b-[3px] border-[#C68B2C] px-5 py-4 text-white flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-[#F2C96B] text-[#164236] flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-white">Ringkasan &amp; Konfirmasi</span>
                    <h1 id="order-confirm-title" class="text-base sm:text-lg font-bold text-white leading-snug">
                        Kirim Pesanan Servis Sekarang?
                    </h1>
                </div>
            </div>
            <button type="button"
                    @click="closeConfirmModal()"
                    aria-label="Tutup dialog"
                    class="w-9 h-9 rounded-xl border border-white/25 bg-white/10 hover:bg-white/20 text-white inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Isi Slip Ringkasan Pesanan -->
        <div class="p-4 sm:p-5 space-y-3.5 max-h-[65dvh] overflow-y-auto">
            <!-- Kartu Masjid & Pengurus -->
            <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#78716C] flex items-start justify-between gap-3">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-lg bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </span>
                    <div class="min-w-0 text-sm">
                        <strong class="block text-[#111827] leading-snug" x-text="selectedMasjidDisplay"></strong>
                        <span class="block text-xs text-[#374151] mt-0.5">
                            Pengurus: <strong class="text-[#111827]" x-text="picName"></strong>
                        </span>
                        <span class="block text-xs font-mono text-[#164236] font-semibold mt-0.5" x-text="picPhone"></span>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#925E12]/60 text-[11px] font-bold whitespace-nowrap shrink-0">
                    Siap Dikirim
                </span>
            </div>

            <!-- 2 Tile Jadwal Kunjungan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="p-3 rounded-xl bg-[#FAF9F6] border border-[#78716C] flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-white border border-[#78716C] text-[#164236] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block text-[11px] font-semibold text-[#1F2937]">Hari &amp; Tanggal</span>
                        <strong class="block text-xs sm:text-sm text-[#111827] leading-snug" x-text="formattedServiceDate"></strong>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF9F6] border border-[#78716C] flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-white border border-[#78716C] text-[#925E12] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block text-[11px] font-semibold text-[#1F2937]">Waktu Kunjungan</span>
                        <strong class="block text-xs sm:text-sm text-[#111827] leading-snug" x-text="serviceTime"></strong>
                    </div>
                </div>
            </div>

            <!-- Rincian Item Layanan AC (Sama Lengkapnya dengan Ringkasan) -->
            <div class="rounded-xl border border-[#78716C] bg-white overflow-hidden">
                <div class="px-3.5 py-2 bg-[#FAF9F6] border-b border-[#78716C] flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#1F2937]">Rincian Layanan AC</span>
                    <span class="px-2 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold" x-text="totalUnits + ' Unit AC'"></span>
                </div>
                <div class="divide-y divide-[#78716C] text-xs sm:text-sm">
                    <template x-for="(row, idx) in serviceRows" :key="'confirm-' + idx">
                        <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-[#FEF7E6] text-[#925E12] border border-[#925E12]/45 font-bold text-[11px]"
                                          x-text="row.quantity + 'x ' + row.ac_type"></span>
                                    <strong class="text-[#111827]" x-text="row.service_category"></strong>
                                </div>
                                <span x-show="row.room_name" class="block text-xs text-[#374151]" x-text="'Ruang: ' + row.room_name"></span>
                            </div>
                            <strong class="text-[#111827] whitespace-nowrap shrink-0" x-text="'Rp ' + formatRupiah(getRowSubtotal(row))"></strong>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Catatan Tambahan (Jika Diisi) -->
            <div x-show="notes.trim() !== ''" x-cloak class="px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#78716C] text-xs sm:text-sm">
                <span class="text-[#1F2937] font-semibold">Catatan Tambahan:</span>
                <p class="text-[#111827] font-medium mt-0.5" x-text="notes"></p>
            </div>

            <!-- Perkiraan Biaya Awal -->
            <div class="p-3.5 rounded-xl bg-[#EBF2EE] border border-[#164236]/25 flex items-center justify-between gap-3">
                <div>
                    <span class="block text-sm font-bold text-[#111827]">Perkiraan Biaya Awal</span>
                    <span class="block text-[11px] sm:text-xs text-[#374151]">*Belum pasti, menyesuaikan kondisi di lokasi</span>
                </div>
                <strong class="text-lg sm:text-xl font-bold text-[#164236] whitespace-nowrap shrink-0"
                        x-text="'Rp ' + formatRupiah(totalEstimatedAmount)"></strong>
            </div>

            <!-- Pengingat WhatsApp -->
            <div class="px-3.5 py-2.5 rounded-xl bg-[#FEF7E6] border border-[#925E12]/45 text-xs text-[#925E12] leading-relaxed">
                Pastikan nomor WhatsApp aktif agar Admin dapat segera mengonfirmasi jadwal kedatangan teknisi.
            </div>
        </div>

        <!-- Bar Aksi Modal -->
        <div class="px-4 sm:px-5 py-3.5 bg-[#FAF9F6] border-t border-[#78716C] grid grid-cols-1 min-[420px]:grid-cols-2 gap-2.5">
            <button type="button"
                    autofocus
                    @click="closeConfirmModal()"
                    class="w-full min-h-[46px] px-4 py-2 rounded-xl border border-[#78716C] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer transition-colors">
                Periksa Lagi
            </button>
            <button type="button"
                    @click="confirmAndSubmit()"
                    :disabled="isSubmitting"
                    class="btn-cta-sheen w-full min-h-[46px] px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#0F2F26] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-sm border-b-[3px] border-[#C68B2C] cursor-pointer transition-colors">
                <span x-text="isSubmitting ? 'Mengirim...' : 'Ya, Kirim Pesanan'"></span>
            </button>
        </div>
    </dialog>

    <!-- Informasi Bantuan -->
    <div class="pt-2 pb-4 text-center text-sm text-[#374151]">
        Butuh bantuan? Anda bisa menghubungi Admin melalui WhatsApp setelah pesanan terkirim.
    </div>

</div>
@endsection

@if(!empty($turnstileSiteKey))
@push('scripts')
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endpush
@endif
