@extends('layouts.app', ['title' => 'Kuitansi Herlink - ' . $order->order_number])

@section('content')
@php
    $signatureUrl = $signatureData['signature_url'] ?? null;
    $hasUploadedSignature = (bool) ($signatureData['has_uploaded_signature'] ?? false);
    $signerRole = $signatureData['signer_role'] ?? 'Pengelola Servis AC';
    $signerName = $signatureData['signer_name'] ?? 'Admin Operasional';
@endphp

<div class="max-w-3xl mx-auto space-y-5 py-2 print:max-w-none print:space-y-0 print:py-0"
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
                   class="w-full md:w-auto shrink-0 whitespace-nowrap min-h-[46px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-[#EBF2EE] text-[#164236] border-2 border-[#164236] font-bold text-sm shadow-xs transition-colors text-decoration-none">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Meja Admin</span>
                </a>
            @endif
        @endauth

        <div class="grid grid-cols-1 sm:grid-cols-2 md:flex md:items-center gap-2.5 md:ml-auto">
            <button type="button" onclick="printSinglePageReceipt()"
                    class="shrink-0 whitespace-nowrap min-h-[46px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold shadow-xs cursor-pointer transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                <span>Cetak Kuitansi</span>
            </button>

            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                       class="shrink-0 whitespace-nowrap min-h-[46px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#FEF7E6] hover:bg-[#FDEBC8] text-[#925E12] text-sm font-bold border-2 border-[#C68B2C] shadow-xs text-decoration-none cursor-pointer transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                        <span>Kirim ke WhatsApp DKM</span>
                    </a>
                @endif
            @endauth
        </div>
    </div>

    <!-- KUITANSI RESMI CETAK (Print-Friendly 1 Halaman A4) -->
    <div id="receipt-sheet" class="receipt-sheet bg-white rounded-2xl border-2 border-[#D6D3C9] shadow-md overflow-hidden print:rounded-xl print:border print:border-[#D6D3C9] print:shadow-none">

        <!-- Header Kop Resmi Emerald & Emas -->
        <div class="bg-[#164236] text-white px-6 py-5 sm:px-8 sm:py-6 border-b-4 border-[#C68B2C] flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:flex-row print:items-center print:px-5 print:py-3.5 print:gap-3">
            <div class="flex items-center gap-3.5">
                <div class="bg-white p-1 rounded-full ring-2 ring-[#C68B2C] shrink-0">
                    <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-14 h-14 sm:w-16 sm:h-16 print:w-12 print:h-12 rounded-full object-contain">
                </div>
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded bg-[#C68B2C]/25 text-[#FEF7E6] border border-[#C68B2C]/60 text-xs font-bold uppercase tracking-wider">
                        KUITANSI RESMI HERLINK
                    </span>
                    <h1 class="leading-none flex items-center gap-1.5 pt-0.5">
                        <span class="brand-herlink text-2xl sm:text-3xl leading-none">Herlink</span>
                        <svg class="w-4 h-4 text-[#E5B85C] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 1.5 14.7 9.3 22.5 12l-7.8 2.7L12 22.5l-2.7-7.8L1.5 12l7.8-2.7L12 1.5Z"/>
                        </svg>
                    </h1>
                    <div class="h-[1.5px] w-24 bg-gradient-to-r from-[#E5B85C] via-[#C68B2C]/60 to-transparent rounded-full"></div>
                    <p class="text-xs sm:text-sm text-[#EBF2EE]">Layanan Perawatan &amp; Perbaikan Pendingin Ruang Ibadah</p>
                </div>
            </div>
            <div class="bg-white/10 border border-white/25 rounded-xl px-4 py-2.5 sm:text-right shrink-0">
                <span class="block text-xs uppercase font-bold text-[#FEF7E6] tracking-wider">Bukti Pelunasan Resmi</span>
                <span class="block text-lg sm:text-xl font-bold text-white font-mono">{{ $order->order_number }}</span>
            </div>
        </div>

        <!-- Isi Kuitansi -->
        <div class="p-6 sm:p-8 space-y-6 print:p-5 print:space-y-3.5">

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
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm print:grid-cols-2 print:gap-3">
                <div class="space-y-1 p-4 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] border-l-4 border-l-[#164236] print:p-3">
                    <span class="text-[#164236] uppercase font-bold tracking-wider block text-xs">Ditagihkan Kepada</span>
                    <strong class="text-base font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                    <p class="text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>
                    <p class="text-[#111827] pt-1">Kontak: <strong>{{ $order->masjid->pic_name }}</strong> ({{ $order->masjid->pic_phone }})</p>
                </div>

                <div class="space-y-2 p-4 rounded-xl bg-[#FEF7E6]/60 border border-[#C68B2C]/35 border-l-4 border-l-[#C68B2C] print:p-3">
                    <span class="text-[#925E12] uppercase font-bold tracking-wider block text-xs">Informasi Pembayaran</span>
                    <div class="space-y-1.5">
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

            <!-- Tabel Rincian Biaya -->
            <div class="border-2 border-[#D6D3C9] rounded-xl overflow-hidden">
                <table class="receipt-table w-full text-sm text-left">
                    <thead class="bg-[#EBF2EE] text-[#164236] font-bold border-b-2 border-[#164236]/20 uppercase text-xs sm:text-sm">
                        <tr>
                            <th class="p-3.5">Deskripsi Pekerjaan Servis</th>
                            <th class="p-3.5 text-center">Unit</th>
                            <th class="p-3.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D6D3C9]">
                        @if($order->serviceItems->isNotEmpty())
                            @foreach($order->serviceItems as $sItem)
                                <tr class="odd:bg-white even:bg-[#F6F5F0]/50">
                                    <td class="p-3.5">
                                        <strong class="text-[#111827] block text-sm sm:text-base">
                                            {{ $sItem->service_category }} ({{ $sItem->ac_type }})
                                        </strong>
                                        <span class="text-[#374151] text-sm">
                                            @if($sItem->room_name) Lokasi: {{ $sItem->room_name }} &bull; @endif
                                            @ Rp {{ number_format($sItem->price_per_unit, 0, ',', '.') }} / unit
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $sItem->quantity }}</td>
                                    <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr class="odd:bg-white even:bg-[#F6F5F0]/50">
                                <td class="p-3.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base">{{ $order->dkm_complaint }}</strong>
                                    <span class="text-[#374151] text-sm">Pembersihan filter, evaporator, blower indoor, condenser outdoor &amp; pengecekan kelistrikan</span>
                                </td>
                                <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $order->ac_count }}</td>
                                <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif

                        @if($order->spareparts->isNotEmpty())
                            @foreach($order->spareparts as $item)
                                <tr class="odd:bg-white even:bg-[#F6F5F0]/50">
                                    <td class="p-3.5">
                                        <strong class="text-[#111827] block text-sm sm:text-base">{{ $item->item_name }}</strong>
                                        <span class="text-[#374151] text-sm">@ Rp {{ number_format($item->price, 0, ',', '.') }} / unit</span>
                                    </td>
                                    <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $item->quantity }}x</td>
                                    <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @elseif($order->additional_amount > 0)
                            <tr class="odd:bg-white even:bg-[#F6F5F0]/50">
                                <td class="p-3.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base">Suku Cadang / Tindakan Tambahan</strong>
                                    <span class="text-[#374151] text-sm">{{ $order->additional_notes }}</span>
                                </td>
                                <td class="p-3.5 text-center font-bold text-[#111827]">1</td>
                                <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot class="bg-[#164236] text-white border-t-2 border-[#164236]">
                        <tr>
                            <td colspan="2" class="p-4 text-right font-bold text-[#FEF7E6] text-sm sm:text-base uppercase tracking-wider">TOTAL DIBAYARKAN:</td>
                            <td class="p-4 text-right font-extrabold text-white text-lg sm:text-xl whitespace-nowrap">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Garis Sobek Kuitansi, Catatan & Pengesahan -->
            <div class="pt-6 border-t-2 border-dashed border-[#D6D3C9] flex flex-col sm:flex-row sm:items-end justify-between gap-6 text-sm print:flex-row print:items-end print:pt-4 print:gap-4">
                <div class="max-w-sm p-3.5 rounded-xl bg-[#FEF7E6]/70 border border-[#C68B2C]/30 text-[#374151] leading-relaxed italic print:p-2.5">
                    Terima kasih atas kepercayaannya. Semoga AC masjid senantiasa sejuk dan memberikan kenyamanan bagi jamaah ibadah.
                </div>
                <div class="text-center self-end shrink-0 space-y-2">
                    <span class="block text-xs uppercase font-bold text-[#374151] tracking-wider">{{ $signerRole }}</span>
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
                    <span class="block font-bold text-[#111827] border-t-2 border-[#A8A29E] pt-1.5 px-5">{{ $signerName }}</span>
                </div>
            </div>

        </div>

    </div>

    @auth
        @if(auth()->user()->role === 'admin')
            <!-- Panel Pengaturan Tanda Tangan dari Web (Tidak Dicetak) -->
            <div class="no-print bg-[#EBF2EE] border-2 border-[#164236]/20 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <strong class="block text-sm sm:text-base font-bold text-[#164236]">Pengaturan Tanda Tangan &amp; Stempel Kuitansi</strong>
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
                        class="shrink-0 whitespace-nowrap min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-[#F6F5F0] text-[#164236] border-2 border-[#164236] font-bold text-sm shadow-xs cursor-pointer transition-colors">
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
                 class="no-print fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div @click.outside="showSignatureModal = false"
                     class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full shadow-xl overflow-hidden">
                    <div class="bg-[#164236] text-white px-5 py-4 border-b-2 border-[#C68B2C] flex items-center justify-between gap-3">
                        <div>
                            <h2 id="signatureModalTitle" class="text-base sm:text-lg font-bold">Upload &amp; Atur Tanda Tangan Kuitansi</h2>
                            <p class="text-xs text-[#EBF2EE]">Berlaku otomatis untuk seluruh kuitansi cetak maupun link DKM.</p>
                        </div>
                        <button type="button"
                                @click="showSignatureModal = false"
                                aria-label="Tutup jendela pengaturan tanda tangan"
                                class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center cursor-pointer transition-colors">
                            &times;
                        </button>
                    </div>

                    <form method="POST"
                          action="{{ route('admin.receipt.signature.update') }}"
                          enctype="multipart/form-data"
                          class="p-5 space-y-4">
                        @csrf

                        <!-- Pratinjau Tanda Tangan -->
                        <div class="bg-[#F6F5F0] border-2 border-dashed border-[#A8A29E] rounded-xl p-4 text-center space-y-2">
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
                                   class="w-full min-h-[44px] px-3 py-2 rounded-xl border-2 border-[#A8A29E] bg-white text-sm text-[#111827] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#EBF2EE] file:text-[#164236] file:font-bold file:cursor-pointer">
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
                                       class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border-2 border-[#A8A29E] focus:border-[#164236] focus:outline-none text-sm text-[#111827]">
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
                                       class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border-2 border-[#A8A29E] focus:border-[#164236] focus:outline-none text-sm text-[#111827]">
                                @error('signer_name')
                                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2 border-t border-[#D6D3C9]">
                            <button type="button"
                                    @click="showSignatureModal = false"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    class="min-h-[44px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm cursor-pointer transition-colors">
                                Simpan Tanda Tangan
                            </button>
                        </div>
                    </form>

                    @if($hasUploadedSignature)
                        <form method="POST"
                              action="{{ route('admin.receipt.signature.destroy') }}"
                              onsubmit="return confirm('Hapus gambar tanda tangan yang terpasang?')"
                              class="px-5 pb-5 -mt-1 flex justify-start">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="min-h-[40px] px-4 py-1.5 rounded-xl border-2 border-red-300 bg-white hover:bg-red-50 text-red-700 font-bold text-xs sm:text-sm cursor-pointer transition-colors">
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

    html,
    html.font-large {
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

    .receipt-table th,
    .receipt-table td {
        padding: 0.45rem 0.7rem !important;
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
