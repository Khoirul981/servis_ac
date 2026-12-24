@extends('layouts.app', ['title' => 'Pelaporan Pembayaran - ' . $order->masjid->name])

@section('content')
@php
    $hasSubmittedProof = $order->status === 'menunggu_verifikasi' || (bool) $order->payment_proof;
@endphp
<div class="max-w-xl mx-auto space-y-4 py-1 sm:py-2" x-data="paymentReport()" @keydown.escape.window="if (activeLightboxUrl) { activeLightboxUrl = ''; } else { closeEditProofModal(); }">

    <!-- Tombol Navigasi Atas -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('technician.order.show', $order->id) }}" class="min-h-[44px] px-3 py-1.5 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] inline-flex items-center gap-1.5 text-sm font-bold text-[#164236] transition-colors text-decoration-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <span>Lembar Kerja (Arsip)</span>
        </a>
        <a href="{{ route('technician.dashboard') }}" class="min-h-[44px] px-3 py-1.5 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] inline-flex items-center text-sm font-bold text-[#374151] text-decoration-none">
            Beranda Tugas
        </a>
    </div>

    <!-- Header Kartu Masjid & Status Terkunci -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 border-t-[#164236] p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="space-y-1.5 pb-3 border-b border-[#E7E5DC]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs sm:text-sm font-mono font-bold text-[#374151] whitespace-nowrap">{{ $order->order_number }}</span>
                <span class="px-2.5 sm:px-3 py-1 rounded-lg text-xs font-bold shrink-0 whitespace-nowrap
                    {{ $order->isPaid() ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : ($order->status === 'menunggu_verifikasi' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60') }}">
                    {{ $order->statusLabel() }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-[#111827] leading-snug">{{ $order->masjid->name }}</h1>
        </div>

        <p class="text-sm text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>

        @include('technician.partials.order-info-card', [
            'order' => $order,
            'showItems' => false,
        ])

        <!-- Banner Pekerjaan Fisik Telah Selesai & Terkunci -->
        <div class="p-3 bg-[#DCFCE7]/65 rounded-xl border border-[#86EFAC] text-xs sm:text-sm flex items-center justify-between gap-2">
            <span class="text-[#15803D] font-bold flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#15803D] shrink-0"></span>
                Pekerjaan fisik selesai &amp; data terkunci.
            </span>
            <span class="px-2 py-0.5 rounded bg-[#15803D] text-white font-mono text-[11px] font-bold shrink-0">TERKUNCI</span>
        </div>
    </div>

    <!-- Rincian Biaya Servis Akhir -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-4 sm:p-5 shadow-sm space-y-3">
        <h2 class="text-xs sm:text-sm font-bold text-[#374151] uppercase tracking-wider">
            Rincian Tagihan Servis
        </h2>

        <div class="bg-[#FAF9F6] rounded-xl p-3.5 border border-[#D6D3C9] text-sm space-y-2.5">
            @if($order->serviceItems->isNotEmpty())
                <div class="space-y-1.5 pb-2.5 border-b border-[#E7E5DC]">
                    <span class="text-[#374151] font-bold block text-xs uppercase">Rincian Servis AC:</span>
                    @foreach($order->serviceItems as $sItem)
                        <div class="flex justify-between gap-2 text-[#111827]">
                            <span>{{ $sItem->quantity }}x {{ $sItem->ac_type }} - {{ $sItem->service_category }} @if($sItem->room_name)({{ $sItem->room_name }})@endif</span>
                            <strong class="shrink-0 whitespace-nowrap">Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="flex justify-between gap-2 text-[#374151]">
                <span>Biaya Servis Dasar ({{ $order->ac_count }} Unit AC):</span>
                <strong class="text-[#111827] whitespace-nowrap shrink-0">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
            </div>
            @if($order->additional_amount > 0)
                <div class="flex justify-between gap-2 text-[#374151]">
                    <span>Tambahan Suku Cadang / Tindakan:</span>
                    <strong class="text-[#111827] whitespace-nowrap shrink-0">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                </div>
                @if($order->additional_notes)
                    <p class="text-xs sm:text-sm text-[#374151] italic pl-3 border-l-2 border-[#A8A29E]">
                        Rincian: {{ $order->additional_notes }}
                    </p>
                @endif
            @endif
            <div class="pt-2.5 border-t border-[#D6D3C9] flex justify-between items-center gap-2 font-bold text-sm sm:text-base text-[#111827]">
                <span>Total Tagihan Pelunasan:</span>
                <span class="text-lg sm:text-xl text-[#164236] whitespace-nowrap shrink-0">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- BAGIAN STATUS PEMBAYARAN & UPLOAD BUKTI FOTO -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 {{ $order->isPaid() ? 'border-t-[#15803D]' : ($order->status === 'menunggu_verifikasi' ? 'border-t-[#0369A1]' : 'border-t-[#C68B2C]') }} p-4 sm:p-5 shadow-sm space-y-4">
        <div class="pb-2.5 border-b border-[#E7E5DC]">
            <span class="block text-[11px] font-bold uppercase tracking-wider {{ $order->isPaid() ? 'text-[#15803D]' : ($order->status === 'menunggu_verifikasi' ? 'text-[#0369A1]' : 'text-[#925E12]') }}">
                {{ $order->isPaid() ? '✓ Pembayaran Lunas' : ($order->status === 'menunggu_verifikasi' ? 'Verifikasi Admin' : 'Laporan Pembayaran') }}
            </span>
            <h2 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Pelaporan Bukti Pembayaran</h2>
            <span class="text-xs sm:text-sm text-[#374151]">Kirim foto bukti transfer/pembayaran dari DKM ke Admin</span>
        </div>

        @if($order->isPaid())
            <!-- KASUS 1: SUDAH DIBAYAR & DIVERIFIKASI ADMIN -->
            <div class="p-3.5 sm:p-4 rounded-xl bg-[#DCFCE7]/70 border border-[#86EFAC] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs sm:text-sm font-bold text-[#15803D] uppercase tracking-wider">
                        Pembayaran Telah Diverifikasi LUNAS
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#15803D] text-white whitespace-nowrap shrink-0">
                        {{ $order->paymentMethodLabel() }}
                    </span>
                </div>
                <p class="text-sm text-[#111827] leading-relaxed">
                    Pembayaran telah diverifikasi oleh Admin pada <strong>{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong>. Kuitansi resmi telah terbit.
                </p>
                <div class="pt-2 border-t border-[#86EFAC]">
                    <a href="{{ route('order.public_receipt', ['order_number' => $order->order_number]) }}" target="_blank"
                       class="btn-cta-sheen w-full min-h-[48px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base shadow-xs text-decoration-none transition-colors">
                        <span>Buka Kuitansi Resmi</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                </div>
            </div>

        @elseif($order->status === 'menunggu_verifikasi' || $order->payment_proof)
            <!-- KASUS 2: BUKTI SUDAH DIUNGGAH, MENUNGGU VERIFIKASI ADMIN -->
            <div class="p-3.5 sm:p-4 rounded-xl bg-[#FFEDD5]/75 border border-[#FDBA74] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs sm:text-sm font-bold text-[#C2410C] uppercase tracking-wider">
                        Menunggu Verifikasi Admin
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-[#9A3412] border border-[#FDBA74] whitespace-nowrap shrink-0">
                        {{ $order->paymentMethodLabel() }}
                    </span>
                </div>

                <p class="text-sm text-[#111827] leading-relaxed">
                    Foto bukti pembayaran telah berhasil dikirimkan ke meja kerja Admin. Admin sedang memeriksa mutasi rekening dan menerbitkan kuitansi resmi.
                </p>

                @if($order->payment_proof)
                    <div class="pt-2.5 border-t border-[#FDBA74]/70 flex items-center gap-3.5">
                        <button type="button"
                                @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', 'Bukti Transfer - {{ $order->order_number }}')"
                                aria-label="Perbesar foto bukti pembayaran"
                                class="relative group shrink-0 rounded-xl overflow-hidden border border-[#164236]/40 hover:border-[#164236] shadow-xs cursor-pointer transition-all">
                            <img src="{{ asset('storage/' . $order->payment_proof) }}"
                                 alt="Bukti Transfer"
                                 class="w-20 h-20 object-cover block group-hover:opacity-90 transition-opacity">
                            <span class="absolute bottom-0 right-0 w-6 h-6 rounded-tl-lg bg-[#164236]/85 text-white flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                                </svg>
                            </span>
                        </button>
                        <div class="text-sm min-w-0">
                            <span class="font-bold text-[#111827] block">Foto Bukti Terlampir</span>
                            <button type="button"
                                    @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', 'Bukti Transfer - {{ $order->order_number }}')"
                                    class="min-h-[44px] px-3 py-1.5 mt-1.5 rounded-xl bg-white hover:bg-[#EBF2EE] border border-[#164236] text-[#164236] font-bold text-xs sm:text-sm shadow-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                                </svg>
                                <span>Lihat Resolusi Penuh</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endif

                <div class="pt-2.5 border-t border-[#FDBA74]/70">
                    <button type="button"
                            @click="openEditProofModal()"
                            class="btn-cta-sheen w-full min-h-[48px] py-2.5 px-4 rounded-xl border border-[#164236] bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>Ganti / Perbarui Foto Bukti Pembayaran</span>
                    </button>
                </div>
            </div>

        @else
            <!-- KASUS 3: STATUS PEKERJAAN_SELESAI (BELUM ADA BUKTI FOTO DARI TEKNISI) -->
            <div class="p-3.5 sm:p-4 rounded-xl bg-[#FEF7E6] border border-[#C68B2C]/60 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs sm:text-sm font-bold text-[#925E12] uppercase tracking-wider">
                        Belum Ada Bukti Pembayaran
                    </span>
                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-white text-[#925E12] border border-[#C68B2C]/60 whitespace-nowrap shrink-0">
                        Nunggu Bukti Foto
                    </span>
                </div>
                <p class="text-sm text-[#111827] leading-relaxed">
                    Pekerjaan fisik telah selesai dan data servis telah dikunci. Jika pengurus DKM telah mentransfer atau menyerahkan pembayaran, silakan pilih metode dan unggah bukti pembayaran di bawah ini agar Admin dapat memverifikasi.
                </p>
            </div>
        @endif

        <!-- Formulir Upload Bukti Pembayaran -->
        @if(!$order->isPaid())
            <div x-show="showForm" class="space-y-4 pt-1">
                <form method="POST" action="{{ route('technician.order.payment_proof', $order->id) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <!-- Pilihan Metode Pembayaran -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-800">
                            Metode Pembayaran yang Digunakan: <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <label class="border rounded-lg p-3 text-center cursor-pointer text-xs font-medium transition-all"
                                   :class="paymentMethod === 'transfer' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold shadow-xs' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'">
                                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="sr-only">
                                <span class="block">Transfer Bank</span>
                                <span class="text-[10px] text-gray-500 block mt-0.5">Bukti transfer wajib</span>
                            </label>
                            <label class="border rounded-lg p-3 text-center cursor-pointer text-xs font-medium transition-all"
                                   :class="paymentMethod === 'qris' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold shadow-xs' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'">
                                <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="sr-only">
                                <span class="block">QRIS</span>
                                <span class="text-[10px] text-gray-500 block mt-0.5">Bukti QRIS wajib</span>
                            </label>
                            <label class="border rounded-lg p-3 text-center cursor-pointer text-xs font-medium transition-all"
                                   :class="paymentMethod === 'cash' ? 'border-[#1E3E34] bg-[#EBF2EE] text-[#1E3E34] font-bold shadow-xs' : 'border-gray-200 hover:border-gray-300 text-gray-700 bg-white'">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">
                                <span class="block">Tunai (Cash)</span>
                                <span class="text-[10px] text-red-600 font-bold block mt-0.5">Wajib foto handover!</span>
                            </label>
                        </div>
                        
                        <!-- Cash Payment Requirement Indicator -->
                        <div x-show="paymentMethod === 'cash'" class="mt-2 p-2.5 bg-red-50 border border-red-200 rounded-lg text-xs space-y-1">
                            <div class="flex items-center gap-1.5 text-red-800 font-semibold">
                                <span class="w-3.5 h-3.5 rounded-full bg-red-500 flex items-center justify-center text-white text-[10px] font-bold">!</span>
                                <span>Pembayaran Tunai (Cash) Wajib Foto Handover</span>
                            </div>
                            <p class="text-red-700 ml-5 leading-relaxed">
                                Foto bukti serah terima uang (foto kedua tangan memegang uang) wajib dilampirkan sebagai bukti handover dari DKM ke teknisi.
                            </p>
                        </div>
                    </div>

                    <!-- Unggah Foto Bukti Transfer / Pembayaran -->
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-gray-800">
                            Foto Bukti Transfer / Pembayaran:
                            <span class="text-gray-500 font-normal" x-text="paymentMethod === 'cash' ? '(WAJIB - Foto handover uang)' : '(Wajib untuk Transfer/QRIS)'"></span>
                        </label>

                        <!-- Preview Foto jika sudah dipilih -->
                        <template x-if="paymentProofPreview">
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <img :src="paymentProofPreview" alt="Pratinjau Bukti" class="w-16 h-16 object-cover rounded-lg border border-gray-300 shadow-xs">
                                        <div class="text-xs">
                                            <span class="font-semibold text-gray-900 block">Foto Bukti Terpilih</span>
                                            <span class="text-gray-500 text-[11px] block">Akan dikirim ke Admin untuk dicek</span>
                                        </div>
                                    </div>
                                    <button type="button" @click="clearPaymentProof()" class="min-h-[44px] px-3 py-1.5 rounded-md border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium cursor-pointer shrink-0">
                                        Ganti Foto
                                    </button>
                                </div>
                                <!-- Compression Status -->
                                <template x-if="paymentProofCompressionStatus">
                                    <div class="px-3 py-2 bg-green-50 border border-green-200 rounded-lg text-xs text-green-800 flex items-center gap-1.5">
                                        <span class="w-3.5 h-3.5 rounded-full bg-[#15803D] flex items-center justify-center text-white text-[10px] font-bold">✓</span>
                                        <span x-text="paymentProofCompressionStatus"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Input File / Kamera -->
                        <div x-show="!paymentProofPreview" class="border-2 border-dashed border-gray-300 hover:border-[#1E3E34] rounded-xl p-4 text-center bg-gray-50/50 transition-colors">
                            <label class="cursor-pointer block space-y-2">
                                <div class="mx-auto w-10 h-10 rounded-full bg-[#EBF2EE] text-[#1E3E34] flex items-center justify-center font-bold text-xs uppercase tracking-wider">
                                    FOTO
                                </div>
                                <div class="text-xs text-gray-700">
                                    <span class="font-bold text-[#1E3E34]">Pilih dari Galeri</span> atau <span class="font-bold text-[#1E3E34]">Ambil Foto Kamera</span>
                                </div>
                                <template x-if="paymentMethod === 'cash'">
                                    <span class="text-[11px] text-red-600 font-semibold block">Foto handover uang (kedua tangan memegang uang) - WAJIB (Maks. 5 MB)</span>
                                </template>
                                <template x-if="paymentMethod !== 'cash'">
                                    <span class="text-[11px] text-gray-500 block">Struk transfer ATM, screenshot m-banking, atau kuitansi QRIS (Maks. 5 MB)</span>
                                </template>
                                <input type="file" 
                                       id="paymentProofInput"
                                       name="payment_proof" 
                                       accept="image/*" 
                                       @change="handlePaymentProofChange($event)"
                                       class="hidden">
                            </label>
                        </div>
                    </div>

                    <button type="submit" 
                            class="w-full min-h-[48px] py-3.5 px-6 bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-sm rounded-lg shadow-xs transition-colors flex items-center justify-center cursor-pointer">
                        Kirim Bukti Pembayaran ke Admin
                    </button>
                </form>
            </div>
        @endif
    </div>

    @if(!$order->isPaid() && $hasSubmittedProof)
        <!-- MODAL POPUP GANTI / PERBARUI BUKTI PEMBAYARAN -->
        <div x-show="showEditProofModal" x-cloak class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" @click.self="closeEditProofModal()">
            <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="p-4 sm:p-5 bg-[#F6F5F0] border-b border-[#D6D3C9] flex items-center justify-between gap-3 sticky top-0 z-10">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#164236] text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-base sm:text-lg font-bold text-[#111827] truncate">Perbarui Bukti Pembayaran</h3>
                            <span class="text-xs text-[#374151] block truncate">{{ $order->order_number }}</span>
                        </div>
                    </div>
                    <button type="button"
                            @click="closeEditProofModal()"
                            aria-label="Tutup form edit bukti"
                            class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    @if($errors->any())
                        <div class="p-3.5 rounded-xl bg-[#FEF2F2] border border-[#FCA5A5] text-sm text-[#991B1B] space-y-1">
                            @foreach($errors->all() as $error)
                                <p class="font-semibold">{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    @include('technician.partials.payment-proof-form', ['order' => $order, 'isModal' => true])
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL LIGHTBOX / PRATINJAU BESAR FOTO -->
    <div x-show="activeLightboxUrl" x-cloak class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-3 sm:p-4" @click.self="activeLightboxUrl = ''">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-2xl w-full overflow-hidden shadow-2xl">
            <div class="p-3.5 bg-[#FAF9F6] border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Foto Bukti Pembayaran'"></span>
                <button type="button"
                        @click="activeLightboxUrl = ''"
                        aria-label="Tutup pratinjau"
                        class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-2 bg-black flex items-center justify-center">
                <img :src="activeLightboxUrl" alt="Foto Penuh" class="max-h-[78vh] object-contain w-auto rounded">
            </div>
        </div>
    </div>

</div>

<script>
function paymentReport() {
    const initialProofUrl = '{{ $order->payment_proof ? asset("storage/" . $order->payment_proof) : "" }}';

    return {
        paymentMethod: '{{ old("payment_method", $order->payment_method ?? "transfer") }}',
        initialPaymentProofUrl: initialProofUrl,
        paymentProofPreview: initialProofUrl,
        hasNewFile: false,
        showEditProofModal: {{ $hasSubmittedProof && $errors->any() ? 'true' : 'false' }},
        activeLightboxUrl: '',
        lightboxCaption: '',
        paymentProofCompressed: null,
        paymentProofCompressionStatus: '',
        paymentProofReadyToUpload: false,

        openEditProofModal() {
            this.showEditProofModal = true;
        },

        closeEditProofModal() {
            this.showEditProofModal = false;
            if (!this.hasNewFile && !this.paymentProofPreview && this.initialPaymentProofUrl) {
                this.paymentProofPreview = this.initialPaymentProofUrl;
            } else if (this.hasNewFile) {
                this.paymentProofPreview = this.initialPaymentProofUrl;
                this.hasNewFile = false;
                const input = document.getElementById('paymentProofInput');
                if (input) input.value = '';
            }
        },

        handlePaymentProofChange(event) {
            const file = event.target.files[0];
            if (!file) return;

            this.paymentProofCompressionStatus = 'Mengompres foto di HP...';
            this.paymentProofReadyToUpload = false;

            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = (e) => {
                const img = new Image();
                img.src = e.target.result;
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;

                    const maxDim = 1280;
                    if (width > maxDim || height > maxDim) {
                        if (width > height) {
                            height = Math.round((height * maxDim) / width);
                            width = maxDim;
                        } else {
                            width = Math.round((width * maxDim) / height);
                            height = maxDim;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob((blob) => {
                        const originalSizeMb = (file.size / (1024 * 1024)).toFixed(2);
                        const compressedSizeKb = Math.round(blob.size / 1024);

                        this.paymentProofCompressed = new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });

                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(this.paymentProofCompressed);
                        document.getElementById('paymentProofInput').files = dataTransfer.files;

                        this.paymentProofPreview = URL.createObjectURL(blob);
                        this.paymentProofCompressionStatus = `Foto siap! Ukuran disusutkan dari ${originalSizeMb} MB menjadi ${compressedSizeKb} KB (Hemat kuota).`;
                        this.paymentProofReadyToUpload = true;
                    }, 'image/jpeg', 0.75);
                };
            };
        },

        clearPaymentProof() {
            this.paymentProofPreview = '';
            this.paymentProofCompressed = null;
            this.paymentProofCompressionStatus = '';
            this.paymentProofReadyToUpload = false;
            const input = document.getElementById('paymentProofInput');
            if (input) input.value = '';
        },

        openLightbox(url, caption) {
            this.activeLightboxUrl = url;
            this.lightboxCaption = caption;
        }
    };
}
</script>
@endsection
