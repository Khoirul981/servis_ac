@extends('layouts.app', ['title' => 'Herlink - Pemesanan Servis AC Masjid & Musholla'])

@section('content')
@php
    $oldServiceItems = old('service_items');
    $initialServiceRows = (is_array($oldServiceItems) && count($oldServiceItems) > 0)
        ? array_values(array_map(fn ($item) => [
            'room_name' => (string) ($item['room_name'] ?? ''),
            'ac_type' => (string) ($item['ac_type'] ?? '1 PK'),
            'service_category' => (string) ($item['service_category'] ?? 'Cuci Rutin'),
            'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
            'ac_unit_id' => ! empty($item['ac_unit_id']) ? (int) $item['ac_unit_id'] : null,
        ], $oldServiceItems))
        : [[
            'room_name' => '',
            'ac_type' => '1 PK',
            'service_category' => 'Cuci Rutin',
            'quantity' => 1,
            'ac_unit_id' => null,
        ]];
@endphp
<div class="max-w-[560px] mx-auto py-2 sm:py-4 space-y-4"
     x-data="{
        activeMode: '{{ ($errors->has('track_order_number') || request('order_number')) ? 'lacak' : 'pesan' }}',
        wizardStep: {{ ($errors->hasAny(['service_date', 'cf-turnstile-response']) && !$errors->hasAny(['masjid_id', 'new_masjid_name', 'address', 'pic_name', 'pic_phone'])) ? 3 : 1 }},
        stepError: '',
        confirmedSubmit: false,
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

        pkOptions: ['0.5 PK', '0.75 PK', '1 PK', '1.5 PK', '2 PK', '2.5 PK', '3 PK', '5 PK'],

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

        ratesMatrix: {
            'Cuci Rutin': {
                '0.5 PK': 65000,
                '0.75 PK': 65000,
                '1 PK': 65000,
                '1.5 PK': 75000,
                '2 PK': 75000,
                '2.5 PK': 90000,
                '3 PK': 90000,
                '5 PK': 130000,
            },
            'Kurang Dingin / Bocor Air': {
                '0.5 PK': 80000,
                '0.75 PK': 80000,
                '1 PK': 80000,
                '1.5 PK': 90000,
                '2 PK': 90000,
                '2.5 PK': 110000,
                '3 PK': 110000,
                '5 PK': 160000,
            },
            'Mati Total / Rusak': {
                '0.5 PK': 100000,
                '0.75 PK': 100000,
                '1 PK': 100000,
                '1.5 PK': 120000,
                '2 PK': 120000,
                '2.5 PK': 140000,
                '3 PK': 140000,
                '5 PK': 200000,
            }
        },

        getCategoryRate(catKey, pk) {
            let catRates = this.ratesMatrix[catKey] || this.ratesMatrix['Cuci Rutin'];
            return catRates[pk || '1 PK'] || 75000;
        },

        getRowRate(row) {
            let cat = row.service_category || 'Cuci Rutin';
            let catRates = this.ratesMatrix[cat] || this.ratesMatrix['Cuci Rutin'];
            let pk = row.ac_type || '1 PK';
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
            this.serviceRows.push({
                room_name: '',
                ac_type: '1 PK',
                service_category: 'Cuci Rutin',
                quantity: 1,
                ac_unit_id: null,
            });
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
                ac_type: unit.ac_type || '1 PK',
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

        validateStep1() {
            this.stepError = '';
            if (this.isNewMasjid === '0' && !this.selectedMasjidId) {
                this.stepError = 'Silakan pilih masjid dari daftar pencarian, atau klik tombol Daftarkan Masjid Baru.';
                return false;
            }
            if (this.isNewMasjid === '1' && !this.newMasjidName.trim()) {
                this.stepError = 'Silakan ketik nama masjid atau musholla baru.';
                return false;
            }
            if (!this.address.trim()) {
                this.stepError = 'Silakan isi alamat lengkap masjid.';
                return false;
            }
            if (!this.picName.trim()) {
                this.stepError = 'Silakan isi nama pengurus atau marbot.';
                return false;
            }
            const cleanPhone = this.picPhone.replace(/\D/g, '').slice(0, 15);
            this.picPhone = cleanPhone;
            if (!cleanPhone) {
                this.stepError = 'Silakan isi nomor WhatsApp yang aktif.';
                document.getElementById('pic_phone')?.focus();
                return false;
            }
            if (!/^(08|628)[0-9]{8,12}$/.test(cleanPhone)) {
                this.stepError = 'Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit). Contoh: 081284561920.';
                document.getElementById('pic_phone')?.focus();
                return false;
            }
            if (this.isSuspiciousFakePhone(cleanPhone)) {
                this.stepError = 'Nomor WhatsApp tampak tidak valid (pola angka berulang/berurutan). Mohon masukkan nomor WhatsApp aktif Anda yang sebenarnya.';
                document.getElementById('pic_phone')?.focus();
                return false;
            }
            return true;
        },

        goToStep(target) {
            if (target > 1 && !this.validateStep1()) {
                this.wizardStep = 1;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            this.stepError = '';
            this.wizardStep = target;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        nextStep() {
            if (this.wizardStep === 1) {
                this.goToStep(2);
            } else if (this.wizardStep === 2) {
                this.goToStep(3);
            }
        },

        prevStep() {
            this.stepError = '';
            if (this.wizardStep > 1) {
                this.wizardStep--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        openConfirmModal() {
            if (!this.validateStep1()) {
                this.wizardStep = 1;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            if (this.turnstileEnabled) {
                const token = this.$refs.orderForm?.elements?.namedItem('cf-turnstile-response')?.value?.trim();
                if (!token) {
                    this.stepError = 'Mohon tunggu hingga verifikasi keamanan otomatis selesai sebelum mengirim pesanan.';
                    return;
                }
            }
            this.stepError = '';
            this.$refs.confirmDialog?.showModal();
        },

        closeConfirmModal() {
            this.$refs.confirmDialog?.close();
        },

        confirmAndSubmit() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;
            this.confirmedSubmit = true;
            this.closeConfirmModal();
            this.$refs.orderForm.submit();
        },

        handleSubmit(e) {
            if (!this.validateStep1()) {
                e.preventDefault();
                this.wizardStep = 1;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            if (!this.confirmedSubmit) {
                e.preventDefault();
                this.openConfirmModal();
            }
        }
     }"
     x-init="
        filteredMasjids = masjids;
        @if(old('masjid_id'))
            let found = masjids.find(m => m.id == {{ old('masjid_id') }});
            if (found) { selectMasjid(found); }
        @endif
        const confirmDialog = $refs.confirmDialog;
        if (confirmDialog) {
            confirmDialog.addEventListener('close', () => {
                confirmDialog.returnValue = '';
            });
            if (!('closedBy' in HTMLDialogElement.prototype)) {
                const isOutside = (e) => {
                    const r = confirmDialog.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                let pressedOutside = false;
                confirmDialog.addEventListener('pointerdown', (e) => {
                    pressedOutside = isOutside(e);
                });
                confirmDialog.addEventListener('pointerup', (e) => {
                    if (pressedOutside && isOutside(e)) {
                        confirmDialog.close();
                    }
                });
            }
        }
     ">

    <!-- Judul Halaman -->
    <div class="text-center space-y-1.5 pt-1">
        <span class="inline-block bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold px-3 py-1 rounded-full">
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
    <div class="grid grid-cols-2 gap-1.5 sm:gap-2 bg-white p-1 sm:p-1.5 rounded-2xl border-2 border-[#D6D3C9] shadow-xs">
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
    <div x-show="activeMode === 'lacak'" x-cloak class="bg-white rounded-2xl border-2 border-[#D6D3C9] border-t-4 border-t-[#C68B2C] p-4 sm:p-6 shadow-sm space-y-4">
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
                       placeholder="Contoh: SO-{{ now()->format('Ymd') }}-001"
                       class="w-full min-h-[52px] px-4 py-3 bg-white border-2 {{ $errors->has('track_order_number') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-base sm:text-lg font-mono font-bold placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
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

    <!-- ========================================================================= -->
    <!-- TAB 1: FORM PESAN SERVIS BARU (WIZARD 3 LANGKAH) -->
    <!-- ========================================================================= -->
    <div x-show="activeMode === 'pesan'" class="space-y-4">

        <!-- Indikator 3 Langkah Jelas (Stepper Bulatan Angka) -->
        <nav aria-label="Tahapan pemesanan" class="bg-white border-2 border-[#D6D3C9] rounded-2xl px-3 py-3 sm:px-5 sm:py-3.5 shadow-xs">
            <div class="flex items-start justify-between gap-1">
                <button type="button"
                        @click="goToStep(1)"
                        :aria-current="wizardStep === 1 ? 'step' : false"
                        class="group min-w-[68px] sm:min-w-[84px] flex flex-col items-center text-center cursor-pointer focus:outline-none">
                    <span :class="wizardStep === 1 ? 'bg-[#164236] text-[#FEF7E6] border-2 border-[#C68B2C] ring-4 ring-[#FEF7E6] shadow-xs' : (wizardStep > 1 ? 'bg-[#DCFCE7] text-[#15803D] border-2 border-[#15803D]' : 'bg-[#F6F5F0] text-[#6B7280] border-2 border-[#D6D3C9] group-hover:border-[#A8A29E] group-hover:text-[#111827]')"
                          class="w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center text-sm sm:text-base font-extrabold transition-all group-focus-visible:ring-2 group-focus-visible:ring-[#C68B2C]">
                        <span x-show="wizardStep <= 1">1</span>
                        <svg x-show="wizardStep > 1" x-cloak class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <span :class="wizardStep === 1 ? 'text-[#164236] font-bold' : (wizardStep > 1 ? 'text-[#15803D] font-bold' : 'text-[#6B7280] font-semibold group-hover:text-[#111827]')"
                          class="mt-1.5 text-xs sm:text-sm leading-tight transition-colors">Masjid</span>
                </button>

                <div aria-hidden="true"
                     :class="wizardStep > 1 ? 'bg-[#15803D]' : 'bg-[#E7E5DC]'"
                     class="flex-1 h-[3px] rounded-full mt-[17px] sm:mt-[19px] transition-colors"></div>

                <button type="button"
                        @click="goToStep(2)"
                        :aria-current="wizardStep === 2 ? 'step' : false"
                        class="group min-w-[68px] sm:min-w-[84px] flex flex-col items-center text-center cursor-pointer focus:outline-none">
                    <span :class="wizardStep === 2 ? 'bg-[#164236] text-[#FEF7E6] border-2 border-[#C68B2C] ring-4 ring-[#FEF7E6] shadow-xs' : (wizardStep > 2 ? 'bg-[#DCFCE7] text-[#15803D] border-2 border-[#15803D]' : 'bg-[#F6F5F0] text-[#6B7280] border-2 border-[#D6D3C9] group-hover:border-[#A8A29E] group-hover:text-[#111827]')"
                          class="w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center text-sm sm:text-base font-extrabold transition-all group-focus-visible:ring-2 group-focus-visible:ring-[#C68B2C]">
                        <span x-show="wizardStep <= 2">2</span>
                        <svg x-show="wizardStep > 2" x-cloak class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <span :class="wizardStep === 2 ? 'text-[#164236] font-bold' : (wizardStep > 2 ? 'text-[#15803D] font-bold' : 'text-[#6B7280] font-semibold group-hover:text-[#111827]')"
                          class="mt-1.5 text-xs sm:text-sm leading-tight transition-colors">Pilih AC</span>
                </button>

                <div aria-hidden="true"
                     :class="wizardStep > 2 ? 'bg-[#15803D]' : 'bg-[#E7E5DC]'"
                     class="flex-1 h-[3px] rounded-full mt-[17px] sm:mt-[19px] transition-colors"></div>

                <button type="button"
                        @click="goToStep(3)"
                        :aria-current="wizardStep === 3 ? 'step' : false"
                        class="group min-w-[68px] sm:min-w-[84px] flex flex-col items-center text-center cursor-pointer focus:outline-none">
                    <span :class="wizardStep === 3 ? 'bg-[#164236] text-[#FEF7E6] border-2 border-[#C68B2C] ring-4 ring-[#FEF7E6] shadow-xs' : 'bg-[#F6F5F0] text-[#6B7280] border-2 border-[#D6D3C9] group-hover:border-[#A8A29E] group-hover:text-[#111827]'"
                          class="w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center text-sm sm:text-base font-extrabold transition-all group-focus-visible:ring-2 group-focus-visible:ring-[#C68B2C]">
                        3
                    </span>
                    <span :class="wizardStep === 3 ? 'text-[#164236] font-bold' : 'text-[#6B7280] font-semibold group-hover:text-[#111827]'"
                          class="mt-1.5 text-xs sm:text-sm leading-tight transition-colors">Jadwal</span>
                </button>
            </div>
        </nav>

        <!-- Ringkasan Error Validasi Server (Jika Ada) -->
        @if ($errors->any() && !$errors->has('track_order_number'))
            <div class="p-4 rounded-xl bg-[#FEE2E2] border-2 border-[#FCA5A5] text-[#B91C1C] text-sm sm:text-base font-semibold space-y-1">
                <p>Mohon periksa kembali isian formulir berikut:</p>
                <ul class="list-disc list-inside text-sm font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Error Validasi Langkah di Sisi Browser -->
        <div x-show="stepError" x-cloak class="p-4 rounded-xl bg-[#FEE2E2] border-2 border-[#FCA5A5] text-[#B91C1C] text-sm sm:text-base font-semibold">
            <span x-text="stepError"></span>
        </div>

        <form method="POST" action="{{ route('order.store') }}" x-ref="orderForm" @submit="handleSubmit($event)" class="space-y-4">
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

            <!-- ================================================================= -->
            <!-- LANGKAH 1: DATA MASJID & PENGURUS -->
            <!-- ================================================================= -->
            <div x-show="wizardStep === 1" class="bg-white rounded-2xl border-2 border-[#D6D3C9] border-t-4 border-t-[#C68B2C] p-4 sm:p-6 shadow-sm space-y-4 sm:space-y-5">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                    <h2 class="text-lg sm:text-xl font-bold text-[#111827]">1. Lokasi Masjid &amp; Pengurus</h2>
                    <span class="hidden sm:inline-flex px-2.5 py-1 rounded-md text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] whitespace-nowrap shrink-0">
                        Langkah 1 dari 3
                    </span>
                </div>

                <!-- 2 Kartu Pilihan Besar: Sudah Pernah Servis vs Masjid Baru -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <button type="button"
                            @click="switchMasjidMode('0')"
                            :aria-pressed="isNewMasjid === '0'"
                            :class="isNewMasjid === '0' ? 'border-[#164236] bg-[#EBF2EE] ring-2 ring-[#164236]/15 shadow-xs' : 'border-[#D6D3C9] bg-[#FAF9F6] hover:border-[#164236]/55 hover:bg-[#EBF2EE]/45'"
                            class="min-h-[86px] sm:min-h-[96px] p-3 sm:p-3.5 rounded-xl border-2 text-left cursor-pointer transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <span :class="isNewMasjid === '0' ? 'bg-[#164236] text-white' : 'bg-[#EBF2EE] text-[#164236] border border-[#164236]/20'"
                                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg class="w-4 h-4 sm:w-[18px] sm:h-[18px]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                            </span>
                            <span :class="isNewMasjid === '0' ? 'bg-[#164236] text-white' : 'bg-white border-2 border-[#A8A29E]'"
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
                            :class="isNewMasjid === '1' ? 'border-solid border-[#C68B2C] bg-[#FEF7E6] ring-2 ring-[#C68B2C]/20 shadow-xs' : 'border-dashed border-[#C68B2C]/65 bg-white hover:border-[#C68B2C] hover:bg-[#FEF7E6]/50'"
                            class="min-h-[86px] sm:min-h-[96px] p-3 sm:p-3.5 rounded-xl border-2 text-left cursor-pointer transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <span :class="isNewMasjid === '1' ? 'bg-[#C68B2C] text-white' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/35'"
                                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                  aria-hidden="true">
                                <svg class="w-4 h-4 sm:w-[18px] sm:h-[18px]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                            </span>
                            <span :class="isNewMasjid === '1' ? 'bg-[#C68B2C] text-white' : 'bg-white border-2 border-[#C68B2C]/55'"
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
                <div x-show="isNewMasjid === '0'" class="relative space-y-1.5">
                    <label for="masjid_search_input" class="block text-base font-bold text-[#111827]">
                        Cari Nama Masjid / Musholla
                    </label>
                    <input type="text"
                           id="masjid_search_input"
                           x-model="masjidQuery"
                           @focus="showDropdown = true; searchMasjid()"
                           @input="searchMasjid(); showDropdown = true"
                           placeholder="Ketik nama masjid (contoh: Al-Muhajirin)"
                           class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base font-medium placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">

                    <!-- Kotak Rekomendasi Autocomplete Lega -->
                    <div x-show="showDropdown && filteredMasjids.length > 0"
                         @click.away="showDropdown = false"
                         class="absolute z-30 left-0 right-0 mt-1 bg-white border-2 border-[#C68B2C] rounded-xl shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="item in filteredMasjids" :key="item.id">
                            <button type="button"
                                    @click="selectMasjid(item)"
                                    class="w-full text-left px-4 py-3.5 hover:bg-[#FEF7E6] border-b border-[#D6D3C9] last:border-0 transition-colors cursor-pointer">
                                <span class="block text-base font-bold text-[#111827]" x-text="item.name"></span>
                                <span class="block text-sm text-[#374151] mt-0.5" x-text="item.address"></span>
                            </button>
                        </template>
                    </div>

                    @error('masjid_id')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Input Nama Masjid Baru -->
                <div x-show="isNewMasjid === '1'" x-cloak class="space-y-1.5">
                    <label for="new_masjid_name" class="block text-base font-bold text-[#111827]">
                        Nama Masjid atau Musholla Baru
                    </label>
                    <input type="text"
                           name="new_masjid_name"
                           id="new_masjid_name"
                           x-model="newMasjidName"
                           placeholder="Contoh: Masjid Jamie Al-Barkah"
                           class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                    @error('new_masjid_name')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Kotak Daftar AC Terdaftar di Masjid Ini -->
                <div x-show="isNewMasjid === '0' && selectedMasjidId" x-cloak class="space-y-2">
                    <template x-if="selectedMasjidUnits.length > 0">
                        <div class="p-3 sm:p-4 rounded-xl bg-[#EBF2EE] border-2 border-[#164236]/30 space-y-2.5 sm:space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm sm:text-base font-bold text-[#164236]">
                                    Daftar AC di Masjid Ini:
                                </span>
                                <span class="px-2.5 sm:px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-[#C68B2C] text-white whitespace-nowrap shrink-0"
                                      x-text="'Total ' + selectedMasjidUnits.reduce((acc, u) => acc + (parseInt(u.quantity) || 1), 0) + ' Unit'"></span>
                            </div>

                            <div class="divide-y divide-[#D6D3C9] bg-white rounded-xl border border-[#D6D3C9] overflow-hidden text-sm sm:text-base">
                                <template x-for="unit in selectedMasjidUnits" :key="unit.id">
                                    <div class="p-2.5 sm:p-3 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <strong class="text-[#111827] block" x-text="unit.room_name"></strong>
                                            <span class="text-[#374151] text-sm" x-text="(unit.brand ? unit.brand + ' • ' : '') + unit.ac_type"></span>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-[#111827] font-bold text-xs sm:text-sm whitespace-nowrap shrink-0"
                                              x-text="(unit.quantity || 1) + ' Unit'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="selectedMasjidUnits.length === 0">
                        <div class="p-4 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] text-sm text-[#374151]">
                            <strong class="text-[#111827] block">Belum ada daftar unit AC tersimpan untuk masjid ini.</strong>
                            <span>Teknisi kami akan mencatat kapasitas PK unit AC saat datang ke lokasi.</span>
                        </div>
                    </template>
                </div>

                <!-- Alamat Lengkap -->
                <div class="space-y-1.5">
                    <label for="address" class="block text-base font-bold text-[#111827]">
                        Alamat Lengkap Masjid
                    </label>
                    <textarea name="address"
                              id="address"
                              rows="2"
                              x-model="address"
                              placeholder="Nama jalan, nomor, kelurahan, kecamatan, dan patokan"
                              class="w-full px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30"></textarea>
                    @error('address')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Data Pengurus / Marbot -->
                <div class="pt-3 border-t border-[#D6D3C9] space-y-4">
                    <div class="space-y-1.5">
                        <label for="pic_name" class="block text-base font-bold text-[#111827]">
                            Nama Pengurus / Marbot
                        </label>
                        <input type="text"
                               name="pic_name"
                               id="pic_name"
                               x-model="picName"
                               placeholder="Contoh: Bapak H. Bambang"
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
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
                                  class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]"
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
                               class="wa-phone-input w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base font-mono font-bold placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#C68B2C]/30">
                        <p id="pic_phone-error" class="wa-phone-error text-xs sm:text-sm font-semibold text-red-700 mt-1">
                            Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                        </p>
                        @error('pic_phone')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- LANGKAH 2: PILIH AC & KATEGORI KELUHAN (KARTU BESAR + HARGA JELAS) -->
            <!-- ================================================================= -->
            <div x-show="wizardStep === 2" x-cloak class="space-y-4">
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] border-t-4 border-t-[#C68B2C] p-4 sm:p-6 shadow-sm space-y-4">
                    <div class="space-y-3 pb-3 border-b border-[#D6D3C9]">
                        <div>
                            <h2 class="text-lg sm:text-xl font-bold text-[#111827]">2. Pilih AC &amp; Keluhan</h2>
                            <p class="text-sm text-[#374151] mt-0.5">
                                Pilih ukuran PK dan keluhannya. Bisa tambah lebih dari 1 jenis AC.
                            </p>
                        </div>

                        <template x-if="isNewMasjid === '0' && selectedMasjidUnits.length > 0">
                            <button type="button"
                                    @click="importRegisteredUnits()"
                                    :class="importedUnitsNotice ? 'bg-[#DCFCE7] border-[#15803D] text-[#15803D]' : 'bg-[#F7DF9C] hover:bg-[#F2C96B] border-[#C68B2C] text-[#164236]'"
                                    class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 font-bold text-sm sm:text-base shadow-xs flex items-center justify-center gap-2 transition-colors cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                <span x-text="importedUnitsNotice ? 'Data AC Terdaftar Dimuat' : 'Gunakan Data AC Terdaftar (' + selectedMasjidUnits.reduce((acc, u) => acc + (parseInt(u.quantity) || 1), 0) + ' Unit)'"></span>
                            </button>
                        </template>
                    </div>

                    <!-- Daftar Baris Item AC -->
                    <div class="space-y-5">
                        <template x-for="(row, index) in serviceRows" :key="index">
                            <div :class="index % 2 === 0 ? 'border-[#164236]/45 bg-white' : 'border-[#C68B2C] bg-[#FFFDF7]'"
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
                                        <span :class="index % 2 === 0 ? 'bg-[#F2C96B] text-[#164236]' : 'bg-[#FEF7E6] text-[#925E12]'"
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
                                            class="min-h-[34px] px-3 py-1 rounded-lg bg-white/95 hover:bg-red-50 text-red-700 border border-red-200 font-bold text-xs sm:text-sm shrink-0 cursor-pointer">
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
                                        <div class="grid grid-cols-4 gap-2">
                                            <template x-for="pk in pkOptions" :key="pk">
                                                <button type="button"
                                                        @click="row.ac_type = pk"
                                                        :class="row.ac_type === pk ? 'bg-[#164236] text-[#FEF7E6] border-[#C68B2C] font-bold shadow-xs' : 'bg-white text-[#111827] border-[#A8A29E] hover:bg-[#FEF7E6] hover:border-[#C68B2C] font-semibold'"
                                                        class="min-h-[44px] px-1.5 py-2 rounded-xl border-2 text-xs sm:text-sm transition-colors cursor-pointer text-center"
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
                                                        :class="row.service_category === cat.key ? 'border-[#C68B2C] bg-[#FEF7E6]' : 'border-[#D6D3C9] bg-white hover:border-[#A8A29E]'"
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

                                    <!-- Nama Ruangan + Jumlah Unit Counter 48px -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                        <div class="space-y-1.5">
                                            <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                                Lokasi / Ruang AC <span class="font-normal text-[#374151]">(opsional)</span>
                                            </label>
                                            <input type="text"
                                                   x-model="row.room_name"
                                                   placeholder="Contoh: Ruang Utama"
                                                   class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl border-2 border-[#A8A29E] bg-white text-[#111827] text-base focus:outline-none focus:border-[#164236]">
                                        </div>

                                        <div class="space-y-1.5">
                                            <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                                Jumlah Unit AC:
                                            </label>
                                            <div class="flex items-center gap-2">
                                                <button type="button"
                                                        @click="if (row.quantity > 1) row.quantity--"
                                                        class="w-12 h-12 rounded-xl bg-white border-2 border-[#A8A29E] text-[#111827] hover:bg-[#F6F5F0] font-bold text-xl flex items-center justify-center cursor-pointer">
                                                    &minus;
                                                </button>
                                                <input type="number"
                                                       x-model.number="row.quantity"
                                                       min="1"
                                                       max="100"
                                                       class="w-16 h-12 text-center rounded-xl border-2 border-[#A8A29E] bg-white font-bold text-lg text-[#111827] focus:outline-none focus:border-[#164236]">
                                                <button type="button"
                                                        @click="if (row.quantity < 100) row.quantity++"
                                                        class="w-12 h-12 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-xl flex items-center justify-center cursor-pointer">
                                                    +
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer Subtotal Baris -->
                                <div :class="index % 2 === 0 ? 'bg-[#F6F5F0] border-t border-[#D6D3C9]' : 'bg-[#FEF7E6]/70 border-t border-[#C68B2C]/35'"
                                     class="px-3 sm:px-4 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-1 text-sm sm:text-base">
                                    <span class="text-[#374151]">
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
                            class="w-full min-h-[52px] py-3 px-4 rounded-xl border-2 border-dashed border-[#C68B2C] bg-[#FEF7E6] hover:bg-[#C68B2C] hover:text-white text-[#925E12] font-bold text-base flex items-center justify-center gap-2 cursor-pointer transition-colors">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Jenis AC / Keluhan Lain</span>
                    </button>
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- LANGKAH 3: JADWAL KEDATANGAN & RINGKASAN KONFIRMASI -->
            <!-- ================================================================= -->
            <div x-show="wizardStep === 3" x-cloak class="space-y-4">
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] border-t-4 border-t-[#C68B2C] p-4 sm:p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                        <h2 class="text-lg sm:text-xl font-bold text-[#111827]">3. Pilih Jadwal Kedatangan</h2>
                        <span class="hidden sm:inline-flex px-2.5 py-1 rounded-md text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] whitespace-nowrap shrink-0">
                            Langkah 3 dari 3
                        </span>
                    </div>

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
                               class="w-full min-h-[50px] px-4 py-2.5 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base font-semibold focus:outline-none focus:border-[#164236]">
                    </div>

                    <div class="space-y-2">
                        <label class="block text-base font-bold text-[#111827]">
                            Pilihan Waktu Kedatangan:
                        </label>
                        <div class="space-y-2">
                            <template x-for="opt in serviceTimeOptions" :key="opt.value">
                                <button type="button"
                                        @click="serviceTime = opt.value"
                                        :class="serviceTime === opt.value ? 'border-[#C68B2C] bg-[#FEF7E6] text-[#111827]' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0]'"
                                        class="w-full min-h-[56px] px-4 py-3 rounded-xl border-2 text-left cursor-pointer transition-colors flex items-center justify-between gap-3">
                                    <div>
                                        <span class="block font-bold text-base" x-text="opt.label"></span>
                                        <span class="block text-sm text-[#374151]" x-text="opt.hint"></span>
                                    </div>
                                    <span x-show="serviceTime === opt.value" class="px-2.5 py-1 rounded-md bg-[#C68B2C] text-white text-xs font-bold shrink-0">
                                        DIPILIH
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="notes" class="block text-base font-bold text-[#111827]">
                            Catatan Tambahan <span class="font-normal text-[#374151]">(opsional)</span>
                        </label>
                        <input type="text"
                               name="notes"
                               id="notes"
                               x-model="notes"
                               value="{{ old('notes') }}"
                               placeholder="Contoh: Butuh tangga tinggi untuk ruang sholat utama"
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236]">
                    </div>
                </div>

                <!-- Ringkasan Struk Sebelum Kirim -->
                <div class="bg-white border-2 border-[#164236] border-t-4 border-t-[#C68B2C] rounded-2xl p-4 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                        <h3 class="text-lg sm:text-xl font-bold text-[#111827]">Ringkasan Pesanan Anda</h3>
                        <span class="px-2.5 py-1 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold whitespace-nowrap shrink-0">
                            Siap Dikirim
                        </span>
                    </div>

                    <div class="space-y-1.5 text-sm sm:text-base text-[#374151] pb-3 border-b border-[#D6D3C9]">
                        <div>Masjid: <strong class="text-[#111827]" x-text="selectedMasjidDisplay"></strong></div>
                        <div>Pengurus: <strong class="text-[#111827]" x-text="picName + ' (' + picPhone + ')'"></strong></div>
                        <div>Hari &amp; Tanggal: <strong class="text-[#111827]" x-text="formattedServiceDate"></strong></div>
                        <div>Waktu: <strong class="text-[#111827]" x-text="serviceTime"></strong></div>
                    </div>

                    <div class="space-y-2 text-sm sm:text-base">
                        <template x-for="(row, idx) in serviceRows" :key="idx">
                            <div class="flex justify-between gap-3">
                                <span class="text-[#374151]">
                                    <strong class="text-[#111827]" x-text="row.quantity + 'x ' + row.ac_type"></strong>
                                    <span x-text="' (' + row.service_category + (row.room_name ? ' - ' + row.room_name : '') + ')'"></span>
                                </span>
                                <strong class="text-[#111827] shrink-0" x-text="'Rp ' + formatRupiah(getRowSubtotal(row))"></strong>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t-2 border-[#D6D3C9] flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-base font-bold text-[#111827]">Perkiraan Biaya Awal</span>
                            <span class="block text-xs sm:text-sm text-[#374151]">*Belum pasti, menyesuaikan kondisi di lokasi</span>
                        </div>
                        <span class="text-xl sm:text-2xl font-bold text-[#164236] shrink-0">
                            Rp <span x-text="formatRupiah(totalEstimatedAmount)"></span>
                        </span>
                    </div>
                </div>

                @if(!empty($turnstileSiteKey))
                    <!-- Verifikasi Keamanan Otomatis (Cloudflare Turnstile) -->
                    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#111827]">Verifikasi Keamanan Otomatis</span>
                            <span class="text-[11px] font-semibold text-[#164236] bg-[#EBF2EE] border border-[#164236]/20 px-2 py-0.5 rounded-md">Anti-Bot</span>
                        </div>
                        <div class="cf-turnstile"
                             data-sitekey="{{ $turnstileSiteKey }}"
                             data-theme="light"
                             data-language="id"></div>
                        @error('cf-turnstile-response')
                            <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <!-- ================================================================= -->
            <!-- STICKY BOTTOM BAR: TOTAL & NAVIGASI LANGKAH -->
            <!-- ================================================================= -->
            <div class="sticky bottom-0 -mx-3 sm:mx-0 sm:bottom-2 z-30 bg-white/95 backdrop-blur-xs border-t-2 sm:border-2 border-[#C68B2C] rounded-none sm:rounded-2xl px-3 py-2.5 sm:p-4 shadow-[0_-6px_20px_-6px_rgba(22,66,54,0.16)] sm:shadow-lg space-y-2 sm:space-y-3">
                <div x-show="wizardStep >= 2" x-cloak class="flex items-center justify-between gap-2">
                    <span class="text-sm sm:text-base font-bold text-[#374151]" x-text="'Total: ' + totalUnits + ' Unit AC'"></span>
                    <span class="text-base sm:text-lg font-bold text-[#164236]">
                        Perkiraan: Rp <span x-text="formatRupiah(totalEstimatedAmount)"></span>
                    </span>
                </div>

                <div class="flex items-center gap-2.5">
                    <button type="button"
                            x-show="wizardStep > 1"
                            x-cloak
                            @click="prevStep()"
                            class="min-h-[48px] sm:min-h-[52px] px-4 py-2.5 sm:py-3 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-base cursor-pointer transition-colors">
                        Kembali
                    </button>

                    <button type="button"
                            x-show="wizardStep === 1"
                            @click="nextStep()"
                            class="btn-cta-sheen flex-1 min-h-[48px] sm:min-h-[54px] px-5 py-2.5 sm:py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base border-b-[3px] border-[#C68B2C] inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        <span>Lanjut Pilih AC</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>

                    <button type="button"
                            x-show="wizardStep === 2"
                            x-cloak
                            @click="nextStep()"
                            class="btn-cta-sheen flex-1 min-h-[48px] sm:min-h-[54px] px-5 py-2.5 sm:py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base border-b-[3px] border-[#C68B2C] inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        <span>Lanjut Pilih Jadwal</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>

                    <button type="button"
                            x-show="wizardStep === 3"
                            x-cloak
                            @click="openConfirmModal()"
                            class="btn-cta-sheen flex-1 min-h-[48px] sm:min-h-[54px] px-5 py-2.5 sm:py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base border-b-[3px] border-[#C68B2C] cursor-pointer transition-colors">
                        Kirim Pesanan Servis
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL KONFIRMASI PENGIRIMAN PESANAN -->
    <dialog id="order-confirm-dialog"
            x-ref="confirmDialog"
            closedby="any"
            aria-labelledby="order-confirm-title"
            class="m-auto w-[min(94vw,30rem)] rounded-2xl border border-[#D6D3C9] bg-white p-0 text-[#111827] shadow-2xl overflow-hidden">
        <!-- Header Zamrud Motif Kisi Halus + Aksen Emas -->
        <div class="emerald-lattice-bg border-b-[3px] border-[#C68B2C] px-5 py-4 text-white flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-white/15 border border-[#F2C96B]/60 text-[#F2C96B] flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#F2C96B]">Ringkasan &amp; Konfirmasi</span>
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
            <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] flex items-start justify-between gap-3">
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
                <span class="px-2.5 py-1 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60 text-[11px] font-bold whitespace-nowrap shrink-0">
                    Siap Dikirim
                </span>
            </div>

            <!-- 2 Tile Jadwal Kunjungan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="p-3 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-white border border-[#D6D3C9] text-[#164236] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block text-[11px] font-semibold text-[#6B7280]">Hari &amp; Tanggal</span>
                        <strong class="block text-xs sm:text-sm text-[#111827] leading-snug" x-text="formattedServiceDate"></strong>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-white border border-[#D6D3C9] text-[#925E12] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block text-[11px] font-semibold text-[#6B7280]">Waktu Kunjungan</span>
                        <strong class="block text-xs sm:text-sm text-[#111827] leading-snug" x-text="serviceTime"></strong>
                    </div>
                </div>
            </div>

            <!-- Rincian Item Layanan AC (Sama Lengkapnya dengan Ringkasan) -->
            <div class="rounded-xl border border-[#E7E5DC] bg-white overflow-hidden">
                <div class="px-3.5 py-2 bg-[#FAF9F6] border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#374151]">Rincian Layanan AC</span>
                    <span class="px-2 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold" x-text="totalUnits + ' Unit AC'"></span>
                </div>
                <div class="divide-y divide-[#E7E5DC] text-xs sm:text-sm">
                    <template x-for="(row, idx) in serviceRows" :key="'confirm-' + idx">
                        <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/45 font-bold text-[11px]"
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
            <div x-show="notes.trim() !== ''" x-cloak class="px-3.5 py-2.5 rounded-xl bg-[#FAF9F6] border border-[#E7E5DC] text-xs sm:text-sm">
                <span class="text-[#6B7280] font-semibold">Catatan Tambahan:</span>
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
            <div class="px-3.5 py-2.5 rounded-xl bg-[#FEF7E6] border border-[#C68B2C]/45 text-xs text-[#925E12] leading-relaxed">
                Pastikan nomor WhatsApp aktif agar Admin dapat segera mengonfirmasi jadwal kedatangan teknisi.
            </div>
        </div>

        <!-- Bar Aksi Modal -->
        <div class="px-4 sm:px-5 py-3.5 bg-[#FAF9F6] border-t border-[#E7E5DC] grid grid-cols-2 gap-2.5">
            <button type="button"
                    autofocus
                    @click="closeConfirmModal()"
                    class="w-full min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer transition-colors">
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
