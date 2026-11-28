@extends('layouts.app', ['title' => 'Herlink - Pemesanan Servis AC Masjid & Musholla'])

@section('content')
<div class="max-w-[560px] mx-auto py-2 sm:py-4 space-y-4"
     x-data="{
        activeMode: '{{ ($errors->has('track_order_number') || request('order_number')) ? 'lacak' : 'pesan' }}',
        wizardStep: {{ ($errors->any() && !$errors->has('track_order_number')) ? 1 : 1 }},
        stepError: '',

        isNewMasjid: '{{ old('is_new_masjid', '0') }}',
        selectedMasjidId: '{{ old('masjid_id', '') }}',
        newMasjidName: '{{ old('new_masjid_name', '') }}',
        masjids: {{ Js::from($masjids) }},
        selectedMasjidUnits: [],
        masjidQuery: '',
        filteredMasjids: [],
        showDropdown: false,
        address: '{{ old('address', '') }}',
        picName: '{{ old('pic_name', '') }}',
        picPhone: '{{ old('pic_phone', '') }}',
        serviceTime: @js(old('service_time', 'Pagi (08:30 - 11:30 WIB)')),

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
            { value: 'Sore Ba\'da Ashar (16:00 - 17:30 WIB)', label: 'Sore Ba\'da Ashar (16:00 - 17:30 WIB)', hint: 'Setelah sholat Ashar' },
            { value: 'Kapan Saja / Fleksibel', label: 'Kapan Saja / Fleksibel', hint: 'Mengikuti jadwal teknisi tersedia' }
        ],

        serviceRows: [
            {
                room_name: '',
                ac_type: '1 PK',
                service_category: 'Cuci Rutin',
                quantity: 1,
                ac_unit_id: null,
            }
        ],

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
                this.stepError = 'Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit). Contoh: 081234567890.';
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

        handleSubmit(e) {
            if (!this.validateStep1()) {
                e.preventDefault();
                this.wizardStep = 1;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }
     }"
     x-init="
        filteredMasjids = masjids;
        @if(old('masjid_id'))
            let found = masjids.find(m => m.id == {{ old('masjid_id') }});
            if (found) { selectMasjid(found); }
        @endif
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
    <div class="grid grid-cols-2 gap-2 bg-white p-1.5 rounded-2xl border-2 border-[#D6D3C9] shadow-xs">
        <button type="button"
                @click="activeMode = 'pesan'"
                :class="activeMode === 'pesan' ? 'bg-[#164236] text-white font-bold shadow-xs' : 'bg-transparent text-[#111827] hover:bg-[#F6F5F0] font-semibold'"
                class="min-h-[50px] px-3 py-2.5 rounded-xl text-sm sm:text-base transition-colors cursor-pointer text-center">
            Pesan Servis Baru
        </button>
        <button type="button"
                @click="activeMode = 'lacak'"
                :class="activeMode === 'lacak' ? 'bg-[#164236] text-white font-bold shadow-xs' : 'bg-transparent text-[#111827] hover:bg-[#F6F5F0] font-semibold'"
                class="min-h-[50px] px-3 py-2.5 rounded-xl text-sm sm:text-base transition-colors cursor-pointer text-center">
            Cek Status Pesanan
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 2: CEK STATUS PESANAN (FOKUS & LEGA) -->
    <!-- ========================================================================= -->
    <div x-show="activeMode === 'lacak'" x-cloak class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-4">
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
                       class="w-full min-h-[52px] px-4 py-3 bg-white border-2 {{ $errors->has('track_order_number') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-base sm:text-lg font-mono font-bold placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
                @error('track_order_number')
                    <p class="text-sm text-red-700 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full min-h-[54px] px-5 py-3 bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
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

        <!-- Indikator 3 Langkah Jelas -->
        <div class="bg-white border-2 border-[#D6D3C9] rounded-2xl p-2.5 shadow-xs">
            <div class="grid grid-cols-3 gap-2 text-center">
                <button type="button" @click="goToStep(1)"
                        :class="wizardStep === 1 ? 'bg-[#164236] text-white font-bold' : (wizardStep > 1 ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] font-bold' : 'bg-[#F6F5F0] text-[#374151] font-semibold')"
                        class="min-h-[54px] p-2 rounded-xl text-sm transition-colors cursor-pointer">
                    <span class="block text-xs uppercase tracking-wide opacity-90">Langkah 1</span>
                    <span>Masjid</span>
                </button>
                <button type="button" @click="goToStep(2)"
                        :class="wizardStep === 2 ? 'bg-[#164236] text-white font-bold' : (wizardStep > 2 ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] font-bold' : 'bg-[#F6F5F0] text-[#374151] font-semibold')"
                        class="min-h-[54px] p-2 rounded-xl text-sm transition-colors cursor-pointer">
                    <span class="block text-xs uppercase tracking-wide opacity-90">Langkah 2</span>
                    <span>Pilih AC</span>
                </button>
                <button type="button" @click="goToStep(3)"
                        :class="wizardStep === 3 ? 'bg-[#164236] text-white font-bold' : 'bg-[#F6F5F0] text-[#374151] font-semibold'"
                        class="min-h-[54px] p-2 rounded-xl text-sm transition-colors cursor-pointer">
                    <span class="block text-xs uppercase tracking-wide opacity-90">Langkah 3</span>
                    <span>Jadwal</span>
                </button>
            </div>
        </div>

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

        <form method="POST" action="{{ route('order.store') }}" @submit="handleSubmit($event)" class="space-y-4">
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
            <div x-show="wizardStep === 1" class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-5">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                    <h2 class="text-xl font-bold text-[#111827]">1. Lokasi Masjid &amp; Pengurus</h2>
                    <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]">
                        Langkah 1 dari 3
                    </span>
                </div>

                <!-- 2 Kartu Pilihan Besar: Sudah Pernah Servis vs Masjid Baru -->
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button"
                            @click="isNewMasjid = '0'; stepError = '';"
                            :class="isNewMasjid === '0' ? 'border-[#164236] bg-[#EBF2EE] text-[#0F2F26]' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0]'"
                            class="min-h-[68px] p-3.5 rounded-xl border-2 text-left cursor-pointer transition-colors">
                        <span class="block font-bold text-sm sm:text-base">Sudah Pernah Servis</span>
                        <span class="block text-xs sm:text-sm mt-0.5 text-[#374151]">Cari masjid terdaftar</span>
                    </button>
                    <button type="button"
                            @click="isNewMasjid = '1'; selectedMasjidId = ''; masjidQuery = ''; selectedMasjidUnits = []; stepError = '';"
                            :class="isNewMasjid === '1' ? 'border-[#164236] bg-[#EBF2EE] text-[#0F2F26]' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0]'"
                            class="min-h-[68px] p-3.5 rounded-xl border-2 text-left cursor-pointer transition-colors">
                        <span class="block font-bold text-sm sm:text-base">Daftarkan Baru</span>
                        <span class="block text-xs sm:text-sm mt-0.5 text-[#374151]">Masjid belum terdaftar</span>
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
                           class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base font-medium placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">

                    <!-- Kotak Rekomendasi Autocomplete Lega -->
                    <div x-show="showDropdown && filteredMasjids.length > 0"
                         @click.away="showDropdown = false"
                         class="absolute z-30 left-0 right-0 mt-1 bg-white border-2 border-[#164236] rounded-xl shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="item in filteredMasjids" :key="item.id">
                            <button type="button"
                                    @click="selectMasjid(item)"
                                    class="w-full text-left px-4 py-3.5 hover:bg-[#EBF2EE] border-b border-[#D6D3C9] last:border-0 transition-colors cursor-pointer">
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
                           class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
                    @error('new_masjid_name')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Kotak Daftar AC Terdaftar di Masjid Ini -->
                <div x-show="isNewMasjid === '0' && selectedMasjidId" x-cloak class="space-y-2">
                    <template x-if="selectedMasjidUnits.length > 0">
                        <div class="p-4 rounded-xl bg-[#EBF2EE] border-2 border-[#164236]/30 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm sm:text-base font-bold text-[#164236]">
                                    Daftar AC di Masjid Ini:
                                </span>
                                <span class="px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-[#164236] text-white"
                                      x-text="'Total ' + selectedMasjidUnits.reduce((acc, u) => acc + (parseInt(u.quantity) || 1), 0) + ' Unit'"></span>
                            </div>

                            <div class="divide-y divide-[#D6D3C9] bg-white rounded-xl border border-[#D6D3C9] overflow-hidden text-sm sm:text-base">
                                <template x-for="unit in selectedMasjidUnits" :key="unit.id">
                                    <div class="p-3 flex items-center justify-between gap-2">
                                        <div>
                                            <strong class="text-[#111827] block" x-text="unit.room_name"></strong>
                                            <span class="text-[#374151] text-sm" x-text="(unit.brand ? unit.brand + ' • ' : '') + unit.ac_type"></span>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-[#111827] font-bold text-sm shrink-0"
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
                              class="w-full px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20"></textarea>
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
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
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
                                  class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236]"
                                  x-text="picPhone.length + ' digit'"></span>
                        </div>
                        <span id="pic_phone-hint" class="block text-xs sm:text-sm text-[#374151]">
                            Format: Hanya angka, diawali <strong>08</strong> (10–14 digit) atau <strong>628</strong> (maks. 15 digit). Contoh: <code class="font-mono">081234567890</code>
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
                               placeholder="081234567890"
                               class="wa-phone-input w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base font-mono font-bold placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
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
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                        <div>
                            <h2 class="text-xl font-bold text-[#111827]">2. Pilih AC &amp; Keluhan</h2>
                            <p class="text-sm text-[#374151] mt-0.5">
                                Pilih ukuran PK dan keluhannya. Bisa tambah lebih dari 1 jenis AC.
                            </p>
                        </div>
                        <template x-if="isNewMasjid === '0' && selectedMasjidUnits.length > 0">
                            <button type="button"
                                    @click="importRegisteredUnits()"
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl border-2 border-[#164236] bg-[#EBF2EE] text-[#164236] hover:bg-[#164236] hover:text-white text-sm font-bold transition-colors cursor-pointer self-start">
                                Gunakan Data AC Terdaftar &rarr;
                            </button>
                        </template>
                    </div>

                    <!-- Daftar Baris Item AC -->
                    <div class="space-y-4">
                        <template x-for="(row, index) in serviceRows" :key="index">
                            <div class="p-4 rounded-xl border-2 border-[#D6D3C9] bg-[#F6F5F0] space-y-4">
                                <input type="hidden" :name="'service_items[' + index + '][ac_type]'" :value="row.ac_type">
                                <input type="hidden" :name="'service_items[' + index + '][service_category]'" :value="row.service_category">
                                <input type="hidden" :name="'service_items[' + index + '][room_name]'" :value="row.room_name">
                                <input type="hidden" :name="'service_items[' + index + '][quantity]'" :value="row.quantity">
                                <input type="hidden" :name="'service_items[' + index + '][ac_unit_id]'" :value="row.ac_unit_id || ''">

                                <!-- Header Item -->
                                <div class="flex items-center justify-between pb-2 border-b border-[#D6D3C9]">
                                    <span class="font-bold text-[#164236] text-base" x-text="'Daftar AC #' + (index + 1)"></span>
                                    <button type="button"
                                            x-show="serviceRows.length > 1"
                                            @click="removeRow(index)"
                                            class="min-h-[36px] px-3 py-1 rounded-lg border border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-sm cursor-pointer">
                                        Hapus
                                    </button>
                                </div>

                                <!-- Pilihan Kapasitas PK (Tombol Grid Lega) -->
                                <div class="space-y-2">
                                    <label class="block text-sm sm:text-base font-bold text-[#111827]">
                                        A. Ukuran / Kapasitas PK AC:
                                    </label>
                                    <div class="grid grid-cols-4 gap-2">
                                        <template x-for="pk in pkOptions" :key="pk">
                                            <button type="button"
                                                    @click="row.ac_type = pk"
                                                    :class="row.ac_type === pk ? 'bg-[#164236] text-white border-[#164236] font-bold' : 'bg-white text-[#111827] border-[#A8A29E] hover:bg-[#EBF2EE] font-semibold'"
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
                                                    :class="row.service_category === cat.key ? 'border-[#164236] bg-[#EBF2EE]' : 'border-[#D6D3C9] bg-white hover:border-[#A8A29E]'"
                                                    class="w-full p-3.5 rounded-xl border-2 text-left cursor-pointer transition-colors flex items-center justify-between gap-3">
                                                <div>
                                                    <span class="block font-bold text-base text-[#111827]" x-text="cat.title"></span>
                                                    <span class="block text-sm text-[#374151] mt-0.5" x-text="cat.desc"></span>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="block font-bold text-base text-[#164236]" x-text="'Rp ' + formatRupiah(getCategoryRate(cat.key, row.ac_type))"></span>
                                                    <span class="block text-xs font-bold"
                                                          :class="row.service_category === cat.key ? 'text-[#164236]' : 'text-[#374151]'"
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

                                <!-- Subtotal Baris -->
                                <div class="pt-3 border-t border-[#D6D3C9] flex items-center justify-between text-sm sm:text-base">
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
                            class="w-full min-h-[52px] py-3 px-4 rounded-xl border-2 border-dashed border-[#164236] bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] font-bold text-base flex items-center justify-center gap-2 cursor-pointer transition-colors">
                        <span>+ Tambah Jenis AC / Keluhan Lain</span>
                    </button>
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- LANGKAH 3: JADWAL KEDATANGAN & RINGKASAN KONFIRMASI -->
            <!-- ================================================================= -->
            <div x-show="wizardStep === 3" x-cloak class="space-y-4">
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                        <h2 class="text-xl font-bold text-[#111827]">3. Pilih Jadwal Kedatangan</h2>
                        <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]">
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
                                        :class="serviceTime === opt.value ? 'border-[#164236] bg-[#EBF2EE] text-[#0F2F26]' : 'border-[#D6D3C9] bg-white text-[#111827] hover:bg-[#F6F5F0]'"
                                        class="w-full min-h-[56px] px-4 py-3 rounded-xl border-2 text-left cursor-pointer transition-colors flex items-center justify-between gap-3">
                                    <div>
                                        <span class="block font-bold text-base" x-text="opt.label"></span>
                                        <span class="block text-sm text-[#374151]" x-text="opt.hint"></span>
                                    </div>
                                    <span x-show="serviceTime === opt.value" class="px-2.5 py-1 rounded-md bg-[#164236] text-white text-xs font-bold shrink-0">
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
                               value="{{ old('notes') }}"
                               placeholder="Contoh: Butuh tangga tinggi untuk ruang sholat utama"
                               class="w-full min-h-[50px] px-4 py-3 bg-white border-2 border-[#A8A29E] rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236]">
                    </div>
                </div>

                <!-- Ringkasan Struk Sebelum Kirim -->
                <div class="bg-white border-2 border-[#164236] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                        <h3 class="text-lg sm:text-xl font-bold text-[#111827]">Ringkasan Pesanan Anda</h3>
                        <span class="px-2.5 py-1 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold">
                            Siap Dikirim
                        </span>
                    </div>

                    <div class="space-y-1.5 text-sm sm:text-base text-[#374151] pb-3 border-b border-[#D6D3C9]">
                        <div>Masjid: <strong class="text-[#111827]" x-text="selectedMasjidDisplay"></strong></div>
                        <div>Pengurus: <strong class="text-[#111827]" x-text="picName + ' (' + picPhone + ')'"></strong></div>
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
            </div>

            <!-- ================================================================= -->
            <!-- STICKY BOTTOM BAR: TOTAL & NAVIGASI LANGKAH -->
            <!-- ================================================================= -->
            <div class="sticky bottom-2 z-30 bg-white border-2 border-[#164236] rounded-2xl p-4 shadow-lg space-y-3">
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
                            class="min-h-[52px] px-4 py-3 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-base cursor-pointer transition-colors">
                        Kembali
                    </button>

                    <button type="button"
                            x-show="wizardStep === 1"
                            @click="nextStep()"
                            class="flex-1 min-h-[54px] px-5 py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base cursor-pointer transition-colors">
                        Lanjut Pilih AC &rarr;
                    </button>

                    <button type="button"
                            x-show="wizardStep === 2"
                            x-cloak
                            @click="nextStep()"
                            class="flex-1 min-h-[54px] px-5 py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base cursor-pointer transition-colors">
                        Lanjut Pilih Jadwal &rarr;
                    </button>

                    <button type="submit"
                            x-show="wizardStep === 3"
                            x-cloak
                            class="flex-1 min-h-[54px] px-5 py-3 rounded-xl bg-[#164236] hover:bg-[#0F2F26] text-white font-bold text-base cursor-pointer transition-colors">
                        Kirim Pesanan Servis
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Informasi Bantuan -->
    <div class="pt-2 pb-4 text-center text-sm text-[#374151]">
        Butuh bantuan? Anda bisa menghubungi Admin melalui WhatsApp setelah pesanan terkirim.
    </div>

</div>
@endsection
