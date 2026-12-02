@extends('layouts.app', ['title' => 'Kuitansi Herlink - ' . $order->order_number])

@section('content')
@php
    $signatureUrl = $signatureData['signature_url'] ?? null;
    $hasUploadedSignature = (bool) ($signatureData['has_uploaded_signature'] ?? false);
    $signerRole = $signatureData['signer_role'] ?? 'Pengelola Servis AC';
    $signerName = $signatureData['signer_name'] ?? 'Admin Operasional';
@endphp

<div class="max-w-3xl mx-auto space-y-4 py-1 sm:py-2 print:max-w-none print:space-y-0 print:py-0"
     x-data="{
        showSignatureModal: {{ $errors->hasAny(['signature', 'signer_role', 'signer_name']) ? 'true' : 'false' }},
        previewUrl: @js($signatureUrl),
        objectUrl: null,
        onFileChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            if (this.objectUrl) {
                URL.revokeObjectURL(this.objectUrl);
            }
            this.objectUrl = URL.createObjectURL(file);
            this.previewUrl = this.objectUrl;
        }
     }"
     @keydown.escape.window="showSignatureModal = false">

    <!-- Tombol Aksi Atas (Tidak Dicetak) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 no-print">
        @auth
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.dashboard', ['tab' => 'selesai']) }}"
                   class="w-full md:w-auto shrink-0 whitespace-nowrap min-h-[42px] inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#EBF2EE] text-[#164236] border border-[#D6D3C9] hover:border-[#164236]/40 font-bold text-sm shadow-xs transition-colors text-decoration-none">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                    <span>Kembali ke Meja Admin</span>
                </a>
            @endif
        @endauth

        <div class="grid grid-cols-1 sm:grid-cols-2 md:flex md:items-center gap-2 md:ml-auto">
            <button type="button" onclick="printSinglePageReceipt()"
                    class="btn-cta-sheen shrink-0 whitespace-nowrap min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold shadow-xs cursor-pointer transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                <span>Cetak Kuitansi</span>
            </button>

            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                       class="shrink-0 whitespace-nowrap min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#15803D] hover:bg-[#166534] text-white text-sm font-bold shadow-xs text-decoration-none cursor-pointer transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                        </svg>
                        <span>Kirim ke WhatsApp DKM</span>
                    </a>
                @endif
            @endauth
        </div>
    </div>

    <!-- KUITANSI RESMI CETAK (Clean & Print-Friendly 1 Halaman A4) -->
    <div id="receipt-sheet" class="receipt-sheet bg-white rounded-2xl border border-[#D6D3C9] shadow-sm overflow-hidden print:rounded-xl print:border print:border-[#D6D3C9] print:shadow-none">

        <!-- Header Kop Resmi Emerald & Emas -->
        <div class="emerald-lattice-bg bg-[#164236] text-white px-5 py-4 sm:px-7 sm:py-5 border-b-[3px] border-[#C68B2C] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 print:flex-row print:items-center print:px-5 print:py-3.5 print:gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="bg-white p-1 rounded-full ring-2 ring-[#F2C96B] shrink-0">
                    <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-12 h-12 sm:w-14 sm:h-14 print:w-11 print:h-11 rounded-full object-contain">
                </div>
                <div class="w-[2px] h-11 sm:h-12 print:h-10 rounded-full bg-gradient-to-b from-[#FFF5CC] via-[#F2C96B] to-[#C68B2C] shrink-0" aria-hidden="true"></div>
                <div class="min-w-0 space-y-0.5">
                    <span class="block text-[11px] font-bold uppercase tracking-widest text-[#F2C96B]">
                        KUITANSI RESMI HERLINK
                    </span>
                    <h1 class="leading-none">
                        <span class="brand-herlink text-2xl sm:text-3xl leading-none">Herlink</span>
                    </h1>
                    <p class="text-xs text-[#D8E7DF] leading-snug">Layanan Perawatan &amp; Perbaikan Pendingin Ruang Ibadah</p>
                </div>
            </div>
            <div class="pt-2.5 sm:pt-0 border-t sm:border-t-0 border-white/15 sm:text-right shrink-0">
                <span class="block text-[11px] uppercase font-semibold text-[#D8E7DF] tracking-wider">No. Kuitansi</span>
                <span class="block text-base sm:text-lg font-bold text-white font-mono whitespace-nowrap">{{ $order->order_number }}</span>
            </div>
        </div>

        <!-- Isi Kuitansi -->
        <div class="p-4 sm:p-7 space-y-5 print:p-5 print:space-y-3.5">

            <!-- Strip Status Verifikasi & Stempel Lunas -->
            <div class="p-4 rounded-xl bg-[#EBF2EE] border-2 border-[#164236]/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:flex-row print:items-center print:p-3 print:gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-[#164236] text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="block text-xs sm:text-sm font-bold text-[#164236] uppercase tracking-wide">STATUS: SUDAH DIBAYAR</span>
                        <span class="block text-sm text-[#374151] font-medium">Pembayaran servis telah diverifikasi lunas oleh admin.</span>
                    </div>
                </div>
                <span class="px-4 py-2 rounded-xl bg-[#DCFCE7] text-[#15803D] border-2 border-dashed border-[#15803D] font-extrabold text-xs sm:text-sm tracking-wider uppercase text-center shrink-0">
                    LUNAS &amp; BERES
                </span>
            </div>

            <!-- Identitas Masjid & Pelunasan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-[#E7E5DC] border-y border-[#E7E5DC] text-sm print:grid-cols-2 print:divide-y-0 print:divide-x">
                <div class="py-3 sm:py-3.5 sm:pr-5 space-y-1 print:py-2.5 print:pr-4">
                    <span class="text-[#164236] uppercase font-bold tracking-wider block text-[11px]">Ditagihkan Kepada</span>
                    <strong class="text-base font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                    <p class="text-xs sm:text-sm text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>
                    <p class="text-xs sm:text-sm text-[#111827] pt-0.5">Kontak: <strong>{{ $order->masjid->pic_name }}</strong> ({{ $order->masjid->pic_phone }})</p>
                </div>

                <div class="py-3 sm:py-3.5 sm:pl-5 space-y-1.5 print:py-2.5 print:pl-4">
                    <span class="text-[#925E12] uppercase font-bold tracking-wider block text-[11px]">Informasi Pembayaran</span>
                    <div class="space-y-1.5 text-xs sm:text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[#374151]">Waktu Bayar</span>
                            <strong class="text-[#111827] text-right">{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[#374151]">Metode</span>
                            <strong class="text-[#111827] text-right">{{ $metodeText }}</strong>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[#374151]">Teknisi</span>
                            <strong class="text-[#111827] text-right">{{ $order->technician->name ?? 'Tim Teknisi' }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rincian Biaya (Daftar Clean Responsif & Print-Friendly) -->
            <div class="rounded-xl border border-[#D6D3C9] bg-white overflow-hidden">
                <div class="px-3.5 py-2.5 bg-[#FAF9F6] border-b border-[#D6D3C9] flex items-center justify-between gap-2 text-xs font-bold uppercase tracking-wider text-[#374151]">
                    <span>Rincian Pekerjaan Servis</span>
                    <span>Subtotal</span>
                </div>

                <div class="divide-y divide-[#E7E5DC]">
                    @if($order->serviceItems->isNotEmpty())
                        @foreach($order->serviceItems as $sItem)
                            <div class="receipt-item px-3.5 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base leading-snug">
                                        {{ $sItem->service_category }} ({{ $sItem->ac_type }})
                                    </strong>
                                    <span class="text-xs sm:text-sm text-[#374151] block">
                                        @if($sItem->room_name)Lokasi: {{ $sItem->room_name }} &bull; @endif{{ $sItem->quantity }} Unit &times; Rp {{ number_format($sItem->price_per_unit, 0, ',', '.') }}
                                    </span>
                                </div>
                                <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                    Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}
                                </strong>
                            </div>
                        @endforeach
                    @else
                        <div class="receipt-item px-3.5 py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <strong class="text-[#111827] block text-sm sm:text-base leading-snug">{{ $order->dkm_complaint }}</strong>
                                <span class="text-xs sm:text-sm text-[#374151] block">{{ $order->ac_count }} Unit &bull; Jasa perawatan pendingin ruang ibadah</span>
                            </div>
                            <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                Rp {{ number_format($order->base_amount, 0, ',', '.') }}
                            </strong>
                        </div>
                    @endif

                    @if($order->spareparts->isNotEmpty())
                        @foreach($order->spareparts as $item)
                            <div class="receipt-item px-3.5 py-3 flex items-start justify-between gap-3 bg-[#FFFDF7]">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base leading-snug">{{ $item->item_name }}</strong>
                                    <span class="text-xs sm:text-sm text-[#374151] block">{{ $item->quantity }}x &times; Rp {{ number_format($item->price, 0, ',', '.') }} / unit</span>
                                </div>
                                <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </strong>
                            </div>
                        @endforeach
                    @elseif($order->additional_amount > 0)
                        <div class="receipt-item px-3.5 py-3 flex items-start justify-between gap-3 bg-[#FFFDF7]">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <strong class="text-[#111827] block text-sm sm:text-base leading-snug">Suku Cadang / Tindakan Tambahan</strong>
                                <span class="text-xs sm:text-sm text-[#374151] block">{{ $order->additional_notes }}</span>
                            </div>
                            <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                Rp {{ number_format($order->additional_amount, 0, ',', '.') }}
                            </strong>
                        </div>
                    @endif
                </div>

                <!-- Total Akhir -->
                <div class="bg-[#164236] text-white px-3.5 py-3.5 flex items-center justify-between gap-2 print:py-2.5">
                    <span class="font-bold text-[#F2C96B] text-xs sm:text-sm uppercase tracking-wider">TOTAL DIBAYARKAN</span>
                    <span class="font-extrabold text-white text-lg sm:text-xl whitespace-nowrap">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Garis Sobek Kuitansi, Catatan & Pengesahan -->
            <div class="pt-5 border-t border-dashed border-[#D6D3C9] flex flex-col sm:flex-row sm:items-end justify-between gap-5 text-sm print:flex-row print:items-end print:pt-3.5 print:gap-4">
                <p class="max-w-sm text-xs sm:text-sm text-[#374151] leading-relaxed italic">
                    Terima kasih atas kepercayaannya. Semoga AC masjid senantiasa sejuk dan memberikan kenyamanan bagi jamaah ibadah.
                </p>
                <div class="text-center self-end shrink-0 space-y-1.5">
                    <span class="block text-[11px] uppercase font-bold text-[#374151] tracking-wider">{{ $signerRole }}</span>
                    @if($signatureUrl)
                        <div class="py-1 print:py-0.5">
                            <img src="{{ $signatureUrl }}"
                                 alt="Tanda Tangan &amp; Stempel Pengelola"
                                 class="h-16 sm:h-20 print:h-14 w-auto max-w-[180px] object-contain mx-auto mix-blend-multiply">
                        </div>
                    @else
                        <div class="py-2 print:py-1">
                            <span class="inline-block px-3 py-1 rounded-full bg-[#EBF2EE] text-[#164236] border border-[#164236]/25 text-xs font-bold">
                                Terverifikasi Lunas
                            </span>
                        </div>
                    @endif
                    <span class="block font-bold text-[#111827] border-t border-[#A8A29E] pt-1.5 px-5">{{ $signerName }}</span>
                </div>
            </div>

        </div>

    </div>

    @auth
        @if(auth()->user()->role === 'admin')
            <!-- Panel Pengaturan Tanda Tangan dari Web (Tidak Dicetak) -->
            <div class="no-print bg-white border border-[#D6D3C9] rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="space-y-0.5">
                    <strong class="block text-sm sm:text-base font-bold text-[#111827]">Pengaturan Tanda Tangan &amp; Stempel Kuitansi</strong>
                    <span class="block text-xs sm:text-sm text-[#374151]">
                        @if($signatureUrl)
                            Gambar tanda tangan sedang terpasang dan otomatis muncul di kuitansi resmi.
                        @else
                            Belum ada gambar tanda tangan. Anda bisa langsung upload dari tombol di samping.
                        @endif
                    </span>
                </div>
                <button type="button"
                        @click="showSignatureModal = true"
                        class="shrink-0 whitespace-nowrap min-h-[42px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl bg-[#EBF2EE] hover:bg-[#164236] text-[#164236] hover:text-white border border-[#164236]/30 font-bold text-xs sm:text-sm cursor-pointer transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    <span>Upload / Atur Tanda Tangan</span>
                </button>
            </div>

            <!-- Modal Upload & Atur Tanda Tangan -->
            <div x-show="showSignatureModal"
                 x-cloak
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="signatureModalTitle"
                 class="no-print fixed inset-0 z-50 bg-black/55 flex items-center justify-center p-3 sm:p-4">
                <div @click.outside="showSignatureModal = false"
                     class="bg-white rounded-2xl border border-[#D6D3C9] max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                    <div class="sticky top-0 z-10 bg-[#FAF9F6] px-4 sm:px-5 py-3.5 border-b border-[#E7E5DC] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="signatureModalTitle" class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Upload &amp; Atur Tanda Tangan Kuitansi</h2>
                            <p class="text-xs text-[#374151]">Berlaku otomatis untuk seluruh kuitansi cetak maupun link DKM.</p>
                        </div>
                        <button type="button"
                                @click="showSignatureModal = false"
                                aria-label="Tutup jendela pengaturan tanda tangan"
                                class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#FEE2E2] hover:border-[#FCA5A5] text-[#374151] hover:text-[#B91C1C] flex items-center justify-center cursor-pointer transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST"
                          action="{{ route('admin.receipt.signature.update') }}"
                          enctype="multipart/form-data"
                          class="p-4 sm:p-5 space-y-4">
                        @csrf

                        <!-- Pratinjau Tanda Tangan -->
                        <div class="bg-[#FAF9F6] border border-dashed border-[#A8A29E] rounded-xl p-4 text-center space-y-2">
                            <span class="block text-xs font-bold uppercase tracking-wider text-[#374151]">Pratinjau Tanda Tangan</span>
                            <template x-if="previewUrl">
                                <img :src="previewUrl"
                                     alt="Pratinjau Tanda Tangan"
                                     class="h-20 w-auto max-w-[220px] object-contain mx-auto mix-blend-multiply">
                            </template>
                            <template x-if="!previewUrl">
                                <p class="text-sm text-[#374151] py-3">Belum ada gambar tanda tangan dipilih.</p>
                            </template>
                        </div>

                        <div>
                            <label for="signatureFile" class="block text-sm font-bold text-[#111827] mb-1">
                                Pilih Gambar Tanda Tangan / Stempel (PNG, JPG, WEBP - Maks 2 MB)
                            </label>
                            <input type="file"
                                   id="signatureFile"
                                   name="signature"
                                   accept="image/png,image/jpeg,image/webp"
                                   @change="onFileChange($event)"
                                   class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#A8A29E] bg-white text-sm text-[#111827] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#EBF2EE] file:text-[#164236] file:font-bold file:cursor-pointer">
                            @error('signature')
                                <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="signerRole" class="block text-sm font-bold text-[#111827] mb-1">Jabatan di Atas TTD</label>
                                <input type="text"
                                       id="signerRole"
                                       name="signer_role"
                                       value="{{ old('signer_role', $signerRole) }}"
                                       placeholder="Pengelola Servis AC"
                                       class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#A8A29E] focus:border-[#164236] focus:outline-none text-sm text-[#111827]">
                                @error('signer_role')
                                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="signerName" class="block text-sm font-bold text-[#111827] mb-1">Nama Penanda Tangan</label>
                                <input type="text"
                                       id="signerName"
                                       name="signer_name"
                                       value="{{ old('signer_name', $signerName) }}"
                                       placeholder="Admin Operasional"
                                       class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#A8A29E] focus:border-[#164236] focus:outline-none text-sm text-[#111827]">
                                @error('signer_name')
                                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                            <button type="button"
                                    @click="showSignatureModal = false"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    class="btn-cta-sheen min-h-[44px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm cursor-pointer transition-colors">
                                Simpan Tanda Tangan
                            </button>
                        </div>
                    </form>

                    @if($hasUploadedSignature)
                        <form method="POST"
                              action="{{ route('admin.receipt.signature.destroy') }}"
                              onsubmit="return confirm('Hapus gambar tanda tangan yang terpasang?')"
                              class="px-4 sm:px-5 pb-4 sm:pb-5 -mt-1 flex justify-start">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl border border-red-300 bg-white hover:bg-red-50 text-red-700 font-bold text-xs sm:text-sm cursor-pointer transition-colors">
                                Hapus Gambar TTD
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    @endauth

</div>

<style>
@page {
    size: A4 portrait;
    margin: 8mm;
}

@media print {
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    html {
        font-size: 13px !important;
        height: auto !important;
        background: white !important;
    }

    body {
        display: block !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        background-color: white !important;
    }

    .no-print,
    header,
    footer {
        display: none !important;
    }

    #receipt-sheet {
        width: 100% !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
        zoom: var(--print-scale, 1);
    }

    .receipt-item {
        padding: 0.5rem 0.75rem !important;
    }
}
</style>

<script>
function applySinglePageReceiptScale() {
    const sheet = document.getElementById('receipt-sheet');
    if (!sheet) return;
    const estimatedPrintHeight = sheet.offsetHeight * 0.82;
    const maxA4Height = 960;
    if (estimatedPrintHeight > maxA4Height) {
        const scale = Math.max(0.6, Math.min(1, maxA4Height / estimatedPrintHeight));
        sheet.style.setProperty('--print-scale', scale.toFixed(3));
    } else {
        sheet.style.removeProperty('--print-scale');
    }
}

function resetSinglePageReceiptScale() {
    const sheet = document.getElementById('receipt-sheet');
    if (sheet) {
        sheet.style.removeProperty('--print-scale');
    }
}

function printSinglePageReceipt() {
    applySinglePageReceiptScale();
    window.print();
}

window.addEventListener('beforeprint', applySinglePageReceiptScale);
window.addEventListener('afterprint', resetSinglePageReceiptScale);
</script>
@endsection
