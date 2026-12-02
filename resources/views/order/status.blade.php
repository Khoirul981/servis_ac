@extends('layouts.app', ['title' => 'Status Pesanan Herlink - ' . $order->order_number])

@section('content')
@php
    $step2Done = in_array($order->status, ['dijadwalkan', 'dikerjakan', 'pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar', 'selesai'], true);
    $step3Done = in_array($order->status, ['pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar', 'selesai'], true);
    $step3Active = $order->status === 'dikerjakan';
    $step4Done = $order->isPaid();
    $step4Active = in_array($order->status, ['pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar'], true);
    $isCostFinal = $order->isPaid() || in_array($order->status, ['pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar', 'selesai'], true);
@endphp

<div class="max-w-2xl mx-auto py-1 sm:py-4 space-y-4">

    <!-- Tombol Navigasi Atas -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('order.create') }}" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] text-sm font-bold text-[#164236] inline-flex items-center gap-1.5 transition-colors text-decoration-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <span>Formulir Pemesanan</span>
        </a>
        <span class="text-xs sm:text-sm text-[#374151] font-medium">
            Diperbarui: {{ $order->updated_at->translatedFormat('d M Y, H:i') }} WIB
        </span>
    </div>

    <!-- Header Ringkas -->
    <div class="text-center space-y-1.5 pt-0.5">
        <span class="inline-block px-3 py-0.5 rounded-full text-xs font-bold bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] uppercase tracking-wider">
            Pesanan Diterima
        </span>
        <h1 class="text-xl sm:text-2xl font-bold text-[#111827]">
            Data &amp; Status Pesanan Servis
        </h1>
        <p class="text-sm text-[#374151] leading-relaxed max-w-md mx-auto">
            Permintaan servis AC masjid telah masuk ke meja kerja Admin Herlink.
        </p>
    </div>

    <!-- KARTU UTAMA STATUS & DATA PESANAN -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 border-t-[#164236] p-4 sm:p-6 shadow-sm space-y-5">

        <!-- Header Nomor Registrasi & Status -->
        <div class="space-y-3 pb-4 border-b border-[#E7E5DC]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div x-data="{
                    copied: false,
                    orderCode: @js($order->order_number),
                    async copyOrderCode() {
                        try {
                            if (navigator.clipboard && window.isSecureContext) {
                                await navigator.clipboard.writeText(this.orderCode);
                            } else {
                                const area = document.createElement('textarea');
                                area.value = this.orderCode;
                                area.setAttribute('readonly', '');
                                area.style.position = 'fixed';
                                area.style.opacity = '0';
                                document.body.appendChild(area);
                                area.select();
                                document.execCommand('copy');
                                document.body.removeChild(area);
                            }
                            this.copied = true;
                            setTimeout(() => { this.copied = false; }, 2500);
                        } catch (e) {
                            console.error(e);
                        }
                    }
                }">
                    <span class="text-xs font-bold text-[#374151] uppercase tracking-wider block">
                        Nomor Registrasi Pesanan
                    </span>
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <span class="text-xl sm:text-2xl font-bold text-[#111827] font-mono tracking-tight">
                            {{ $order->order_number }}
                        </span>
                        <button type="button"
                                @click="copyOrderCode()"
                                aria-live="polite"
                                :class="copied ? 'border-[#15803D] bg-[#DCFCE7] text-[#15803D]' : 'border-[#164236]/40 bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236]'"
                                class="min-h-[36px] px-3 py-1 rounded-lg border text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                            <template x-if="!copied">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                                    </svg>
                                    <span>Salin Kode</span>
                                </span>
                            </template>
                            <template x-if="copied">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Kode Disalin!</span>
                                </span>
                            </template>
                        </button>
                    </div>
                </div>
                <div class="shrink-0">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider
                        @if($order->status === 'selesai') bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]
                        @elseif(in_array($order->status, ['dijadwalkan', 'dikerjakan', 'menunggu_verifikasi'], true)) bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]
                        @elseif($order->status === 'pekerjaan_selesai') bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]
                        @elseif($order->status === 'menunggu_bayar') bg-[#FFEDD5] text-[#C2410C] border border-[#FDBA74]
                        @elseif($order->status === 'batal') bg-[#FEE2E2] text-[#B91C1C] border border-[#FCA5A5]
                        @else bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60
                        @endif">
                        Status: {{ $order->statusLabel() }}
                    </span>
                </div>
            </div>

            <!-- Pengingat Simpan Kode Ringkas -->
            <div class="bg-[#FEF7E6]/80 border border-[#C68B2C]/45 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm space-y-0.5">
                <strong class="block font-bold text-[#925E12]">Simpan atau Salin Kode Pesanan Anda</strong>
                <p class="text-[#374151] leading-relaxed">
                    Simpan kode <strong class="font-mono text-[#111827]">{{ $order->order_number }}</strong> untuk cek perkembangan servis &amp; kuitansi kapan saja di menu <strong>Cek Status Pesanan</strong>.
                </p>
            </div>
        </div>

        <!-- PERKEMBANGAN PENGERJAAN SERVIS (LIST BERSIH TANPA BULATAN ANGKA) -->
        @if($order->status === 'batal')
            <div class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#B91C1C] text-sm sm:text-base font-bold">
                Pesanan Servis Ini Dibatalkan. Silakan buat pesanan baru atau hubungi Admin jika ada kekeliruan.
            </div>
        @else
            <div class="space-y-2">
                <h2 class="text-xs sm:text-sm font-bold text-[#374151] uppercase tracking-wider">
                    Perkembangan Pengerjaan Servis
                </h2>
                <div class="rounded-xl border border-[#D6D3C9] bg-white divide-y divide-[#E7E5DC] overflow-hidden">
                    <!-- Tahap 1 -->
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 bg-[#DCFCE7]/60">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-[#15803D] mt-1.5 shrink-0" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <strong class="block text-[#111827] text-sm leading-snug">Pesanan Diterima</strong>
                                <span class="block text-xs text-[#374151] leading-snug">Permintaan servis masuk ke meja Admin</span>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold text-[#15803D] whitespace-nowrap shrink-0">SELESAI</span>
                    </div>

                    <!-- Tahap 2 -->
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 {{ $step2Done ? 'bg-[#DCFCE7]/60' : 'bg-[#FEF7E6]/60' }}">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $step2Done ? 'bg-[#15803D]' : 'bg-[#C68B2C]' }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <strong class="block text-[#111827] text-sm leading-snug">Teknisi Dijadwalkan</strong>
                                <span class="block text-xs text-[#374151] leading-snug">
                                    {{ $order->technician ? 'Teknisi: ' . $order->technician->name : 'Menunggu Admin menunjuk teknisi & jadwal' }}
                                </span>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold whitespace-nowrap shrink-0 {{ $step2Done ? 'text-[#15803D]' : 'text-[#925E12]' }}">
                            {{ $step2Done ? 'SELESAI' : 'MENUNGGU' }}
                        </span>
                    </div>

                    <!-- Tahap 3 -->
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 {{ $step3Done ? 'bg-[#DCFCE7]/60' : ($step3Active ? 'bg-[#E0F2FE]/55' : '') }}">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $step3Done ? 'bg-[#15803D]' : ($step3Active ? 'bg-[#0369A1]' : 'bg-[#D6D3C9]') }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <strong class="block text-[#111827] text-sm leading-snug">Pengerjaan di Lokasi</strong>
                                <span class="block text-xs text-[#374151] leading-snug">
                                    {{ $step3Done ? 'Pekerjaan selesai & foto bukti telah diunggah' : ($step3Active ? 'Teknisi sedang mengerjakan servis AC di masjid' : 'Teknisi akan menuju masjid sesuai jadwal') }}
                                </span>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold whitespace-nowrap shrink-0 {{ $step3Done ? 'text-[#15803D]' : ($step3Active ? 'text-[#0369A1]' : 'text-[#6B7280]') }}">
                            {{ $step3Done ? 'SELESAI' : ($step3Active ? 'DIKERJAKAN' : 'NANTI') }}
                        </span>
                    </div>

                    <!-- Tahap 4 -->
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 {{ $step4Done ? 'bg-[#DCFCE7]/60' : ($step4Active ? 'bg-[#FFEDD5]/55' : '') }}">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $step4Done ? 'bg-[#15803D]' : ($step4Active ? 'bg-[#C2410C]' : 'bg-[#D6D3C9]') }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <strong class="block text-[#111827] text-sm leading-snug">Selesai &amp; Pelunasan</strong>
                                <span class="block text-xs text-[#374151] leading-snug">
                                    {{ $step4Done ? 'Pembayaran telah diverifikasi lunas oleh Admin' : ($step4Active ? 'Menunggu pelaporan bukti bayar & verifikasi Admin' : 'Pembayaran dilakukan setelah servis selesai') }}
                                </span>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold whitespace-nowrap shrink-0 {{ $step4Done ? 'text-[#15803D]' : ($step4Active ? 'text-[#C2410C]' : 'text-[#6B7280]') }}">
                            {{ $step4Done ? 'LUNAS' : ($step4Active ? 'PROSES' : 'NANTI') }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- STATUS PEMBAYARAN -->
        @if($order->isPaid())
            <div class="p-4 rounded-xl bg-[#DCFCE7] border border-[#86EFAC] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs uppercase tracking-wider font-bold text-[#15803D] block">Status Pembayaran</span>
                        <h2 class="text-lg sm:text-xl font-bold text-[#15803D]">SUDAH DIBAYAR (LUNAS)</h2>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-[#15803D] text-white font-bold text-xs whitespace-nowrap shrink-0">
                        Terverifikasi Admin
                    </span>
                </div>

                <div class="pt-2.5 border-t border-[#86EFAC] space-y-3">
                    <div class="text-xs sm:text-sm text-[#111827]">
                        <span>Waktu Pelunasan: <strong>{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong></span>
                        <span class="block sm:inline sm:ml-2">Metode: <strong class="uppercase">{{ $order->payment_method ?? 'Lunas' }}</strong></span>
                    </div>
                    <a href="{{ route('order.public_receipt', ['order_number' => $order->order_number]) }}"
                       class="min-h-[54px] w-full rounded-xl px-4 py-3 bg-gradient-to-r from-[#F6D680] via-[#ECC15B] to-[#DFAC42] hover:from-[#F0CB6B] hover:to-[#D49C30] border-2 border-[#B0791D] shadow-sm hover:shadow-md flex items-center justify-between gap-3 transition-all text-decoration-none">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-[#164236] text-[#FEF7E6] flex items-center justify-center shrink-0" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm sm:text-base font-extrabold text-[#164236] leading-tight">Lihat Kuitansi Resmi</span>
                                <span class="block text-xs font-medium text-[#164236]/85 leading-snug">Bukti pelunasan resmi siap cetak / simpan PDF</span>
                            </span>
                        </span>
                        <span class="px-2.5 py-1.5 rounded-lg bg-[#164236] text-[#FEF7E6] text-xs font-bold inline-flex items-center gap-1 shrink-0">
                            <span>Buka</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </span>
                    </a>
                </div>
            </div>
        @else
            <div class="p-4 rounded-xl bg-[#FEF7E6] border border-[#C68B2C]/60 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs uppercase tracking-wider font-bold text-[#925E12] block">Status Pembayaran</span>
                        <h2 class="text-lg sm:text-xl font-bold text-[#111827]">BELUM DIBAYAR</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap shrink-0
                        @if($order->status === 'menunggu_verifikasi') bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]
                        @elseif($order->status === 'pekerjaan_selesai') bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]
                        @else bg-white text-[#925E12] border border-[#C68B2C]/60
                        @endif">
                        @if($order->status === 'menunggu_verifikasi')
                            Menunggu Verifikasi Admin
                        @elseif($order->status === 'pekerjaan_selesai')
                            Menunggu Pelaporan Teknisi
                        @else
                            Menunggu Verifikasi Admin
                        @endif
                    </span>
                </div>

                @if($order->status === 'menunggu_verifikasi' || ($order->status === 'pekerjaan_selesai' && $order->payment_proof))
                    <div class="pt-2 border-t border-[#C68B2C]/25 text-xs sm:text-sm text-[#111827] space-y-1">
                        <p class="font-bold">Bukti Pembayaran / Transfer Telah Dikirim Teknisi</p>
                        <p class="text-[#374151] leading-relaxed">
                            Foto bukti pembayaran ({{ $order->paymentMethodLabel() }}) telah masuk ke sistem dan saat ini sedang dicek oleh Admin.
                        </p>
                    </div>
                @elseif($order->status === 'pekerjaan_selesai')
                    <div class="pt-2 border-t border-[#C68B2C]/25 text-xs sm:text-sm text-[#111827] space-y-1">
                        <p class="font-bold">Pekerjaan Servis Selesai di Lokasi</p>
                        <p class="text-[#374151] leading-relaxed">
                            Teknisi telah menyelesaikan pengerjaan AC di lokasi masjid. Menunggu teknisi mengirimkan laporan bukti pembayaran untuk diverifikasi Admin.
                        </p>
                    </div>
                @else
                    <p class="text-xs sm:text-sm text-[#374151] leading-relaxed pt-2 border-t border-[#C68B2C]/25">
                        Pembayaran servis dapat diselesaikan saat teknisi selesai bekerja di lokasi masjid atau melalui transfer yang akan diverifikasi oleh Admin.
                    </p>
                @endif
            </div>
        @endif

        <!-- INFORMASI MASJID & JADWAL (SATU KARTU TERBAGI RAPI) -->
        <div class="rounded-xl border border-[#D6D3C9] bg-[#FAF9F6] grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-[#D6D3C9] text-sm">
            <div class="p-3.5 sm:p-4 space-y-1.5">
                <span class="text-[#374151] font-bold uppercase tracking-wider block text-xs">Lokasi Masjid / Musholla</span>
                <strong class="text-base font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                <p class="text-xs sm:text-sm text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>
                <div class="pt-2 border-t border-[#E7E5DC] text-xs sm:text-sm text-[#111827]">
                    <span>Pengurus: <strong>{{ $order->masjid->pic_name }}</strong></span>
                    <span class="block font-mono text-[#374151] mt-0.5">{{ $order->masjid->pic_phone }}</span>
                </div>
            </div>

            <div class="p-3.5 sm:p-4 space-y-2 flex flex-col justify-between">
                <div class="space-y-2">
                    <span class="text-[#374151] font-bold uppercase tracking-wider block text-xs">Informasi Jadwal Servis</span>
                    <div>
                        <span class="text-xs text-[#374151] block">Jadwal Kunjungan:</span>
                        <strong class="text-[#111827] text-sm block">
                            {{ $order->service_date ? $order->service_date->translatedFormat('l, d F Y') : 'Menunggu Konfirmasi' }}
                            @if($order->service_time) &bull; {{ $order->service_time }} @endif
                        </strong>
                    </div>
                    <div>
                        <span class="text-xs text-[#374151] block">Teknisi Bertugas:</span>
                        <strong class="text-[#111827] text-sm block">
                            {{ $order->technician->name ?? 'Belum Ditugaskan (Menunggu Admin)' }}
                        </strong>
                    </div>
                </div>

                <div class="pt-2 border-t border-[#E7E5DC] text-xs sm:text-sm">
                    <span class="text-[#374151]">Keluhan: <strong class="text-[#111827]">{{ $order->dkm_complaint }}</strong></span>
                </div>
            </div>
        </div>

        <!-- RINCIAN BIAYA SERVIS (DAFTAR STRUK RESPONSIF, TANPA TERPOTONG DI MOBILE) -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs sm:text-sm font-bold text-[#374151] uppercase tracking-wider">
                    Rincian Biaya Servis
                </h3>
                <span class="text-xs font-semibold text-[#6B7280] uppercase">Subtotal</span>
            </div>

            <div class="rounded-xl border border-[#D6D3C9] bg-white overflow-hidden">
                <div class="divide-y divide-[#E7E5DC]">
                    @if($order->serviceItems->isNotEmpty())
                        @foreach($order->serviceItems as $sItem)
                            <div class="px-3.5 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <div class="font-bold text-[#111827] text-sm sm:text-base leading-snug">
                                        {{ $sItem->service_category }} ({{ $sItem->ac_type }})
                                    </div>
                                    <div class="text-xs sm:text-sm text-[#374151] flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                        @if($sItem->room_name)
                                            <span>Ruangan: {{ $sItem->room_name }}</span>
                                            <span aria-hidden="true">&bull;</span>
                                        @endif
                                        <span>{{ $sItem->quantity }} Unit &times; Rp {{ number_format($sItem->price_per_unit, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                    Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}
                                </strong>
                            </div>
                        @endforeach
                    @else
                        <div class="px-3.5 py-3 flex items-start justify-between gap-3">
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
                            <div class="px-3.5 py-3 flex items-start justify-between gap-3 bg-[#FFFDF7]">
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
                        <div class="px-3.5 py-3 flex items-start justify-between gap-3 bg-[#FFFDF7]">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <strong class="text-[#111827] block text-sm sm:text-base leading-snug">Tambahan Suku Cadang / Freon</strong>
                                <span class="text-xs sm:text-sm text-[#374151] block">{{ $order->additional_notes }}</span>
                            </div>
                            <strong class="text-sm sm:text-base font-bold text-[#111827] shrink-0 text-right whitespace-nowrap pt-0.5">
                                Rp {{ number_format($order->additional_amount, 0, ',', '.') }}
                            </strong>
                        </div>
                    @endif
                </div>

                <!-- Footer Total Biaya -->
                <div class="bg-[#F6F5F0] border-t border-[#D6D3C9] px-3.5 py-3 space-y-1.5">
                    @if($isCostFinal)
                        @if($order->additional_amount > 0)
                            <div class="flex items-center justify-between gap-2 text-xs sm:text-sm text-[#374151]">
                                <span>Biaya Jasa Servis:</span>
                                <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-xs sm:text-sm text-[#374151]">
                                <span>Tambahan Suku Cadang:</span>
                                <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <span class="font-bold text-[#111827] text-xs sm:text-sm">TOTAL AKHIR PEMBAYARAN:</span>
                            <span class="font-bold text-[#164236] text-lg sm:text-xl whitespace-nowrap">
                                Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                            </span>
                        </div>
                    @elseif($order->status === 'batal')
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#111827] text-xs sm:text-sm">Perkiraan Biaya:</span>
                            <span class="font-bold text-[#374151] text-lg sm:text-xl whitespace-nowrap">
                                Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                            </span>
                        </div>
                    @else
                        @if($order->additional_amount > 0)
                            <div class="flex items-center justify-between gap-2 text-xs sm:text-sm text-[#374151]">
                                <span>Biaya Awal:</span>
                                <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-xs sm:text-sm text-[#374151]">
                                <span>Tambahan Suku Cadang:</span>
                                <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-0.5">
                                <span class="font-bold text-[#111827] text-xs sm:text-sm">TOTAL SEMENTARA:</span>
                                <span class="font-bold text-[#164236] text-lg sm:text-xl whitespace-nowrap">
                                    Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#111827] text-xs sm:text-sm">BIAYA AWAL (BELUM PASTI):</span>
                                <span class="font-bold text-[#164236] text-lg sm:text-xl whitespace-nowrap">
                                    Rp {{ number_format($order->base_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <p class="text-xs sm:text-sm text-[#374151] leading-relaxed italic">
                @if($order->isPaid())
                    * Total akhir pembayaran di atas sudah final dan telah diverifikasi lunas oleh Admin Herlink.
                @elseif($isCostFinal)
                    * Total akhir pembayaran di atas sudah final sesuai hasil pengerjaan teknisi di lokasi.
                @elseif($order->status === 'batal')
                    * Pesanan servis ini telah dibatalkan.
                @elseif($order->additional_amount > 0)
                    * Biaya di atas masih bersifat sementara selama proses pengerjaan. Total akhir pembayaran akan ditetapkan setelah teknisi menyelesaikan servis di lokasi.
                @else
                    * Biaya di atas merupakan biaya awal dan belum pasti. Biaya akhir dapat disesuaikan jika terdapat kebutuhan penambahan freon, suku cadang, atau tindakan khusus setelah teknisi memeriksa unit AC di lokasi masjid.
                @endif
            </p>
        </div>

        <!-- FOTO BUKTI SERVIS JIKA SUDAH DIUNGGAH -->
        @if($order->photos->isNotEmpty())
            <div class="space-y-2.5 pt-3 border-t border-[#E7E5DC]"
                 x-data="{
                    activeLightboxUrl: '',
                    lightboxCaption: '',
                    openLightbox(url, caption) {
                        this.activeLightboxUrl = url;
                        this.lightboxCaption = caption || 'Foto Dokumentasi Servis';
                    }
                 }"
                 @keydown.escape.window="activeLightboxUrl = ''">
                <h3 class="text-xs sm:text-sm font-bold text-[#374151] uppercase tracking-wider">
                    Foto Dokumentasi Pengerjaan ({{ $order->photos->count() }})
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
                    @foreach($order->photos as $photo)
                        <div class="rounded-xl border border-[#D6D3C9] overflow-hidden bg-white flex flex-col justify-between">
                            <div class="relative cursor-pointer group bg-[#F6F5F0]"
                                 @click="openLightbox('{{ asset('storage/' . $photo->photo_url) }}', '{{ addslashes(ucfirst($photo->photo_type) . ($photo->caption ? ' - ' . $photo->caption : '')) }}')">
                                <img src="{{ asset('storage/' . $photo->photo_url) }}" alt="Foto Servis" class="w-full h-32 sm:h-36 object-cover group-hover:opacity-90 transition-opacity">
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md text-[11px] font-bold uppercase shadow-xs
                                    @if($photo->photo_type === 'sebelum') bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]
                                    @elseif($photo->photo_type === 'sesudah') bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]
                                    @else bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]
                                    @endif">
                                    {{ ucfirst($photo->photo_type) }}
                                </span>
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/65 text-white text-[11px] font-semibold">
                                    Ketuk Perbesar
                                </span>
                            </div>
                            <div class="p-2">
                                <p class="text-[#374151] truncate text-xs sm:text-sm">{{ $photo->caption ?: 'Dokumentasi' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- MODAL LIGHTBOX FOTO DOKUMENTASI -->
                <div x-show="activeLightboxUrl"
                     x-cloak
                     @click.self="activeLightboxUrl = ''"
                     class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-3 sm:p-4">
                    <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-2xl w-full overflow-hidden shadow-2xl">
                        <div class="p-3.5 bg-[#FAF9F6] border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Foto Dokumentasi Servis'"></span>
                            <button type="button"
                                    @click="activeLightboxUrl = ''"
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
                    </div>
                </div>
            </div>
        @endif

        <!-- TOMBOL KONFIRMASI WA ADMIN -->
        <div class="pt-4 border-t border-[#E7E5DC] space-y-2.5">
            <a href="{{ $whatsappUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="w-full min-h-[50px] py-3 px-4 bg-[#15803D] hover:bg-[#166534] text-white font-bold text-sm sm:text-base rounded-xl shadow-sm transition-colors inline-flex items-center justify-center gap-2 text-center text-decoration-none">
                <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                </svg>
                <span>{{ ($order->isPaid() || $order->status === 'batal') ? 'Hubungi Admin Herlink' : 'Konfirmasi Pesanan via WhatsApp' }}</span>
            </a>

            <p class="text-center text-xs sm:text-sm text-[#374151] leading-relaxed">
                @if($order->status === 'batal')
                    Butuh penjelasan atau ingin menjadwalkan ulang? Hubungi WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>).
                @elseif($order->isPaid())
                    Ada pertanyaan atau butuh bantuan terkait hasil servis? Hubungi WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>).
                @else
                    Kirimkan rincian pesanan langsung ke WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>) agar jadwal teknisi dapat segera dikonfirmasi.
                @endif
            </p>
        </div>

        <!-- TAUTAN BUAT PESANAN LAIN -->
        <div class="pt-3 border-t border-[#E7E5DC] text-center">
            <a href="{{ route('order.create') }}"
               class="text-sm sm:text-base font-bold text-[#164236] hover:underline transition-colors inline-flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
                <span>Buat Pesanan Baru Lainnya</span>
            </a>
        </div>

    </div>

    <!-- KOTAK CARI NOMOR PESANAN LAIN -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-3.5 sm:p-5 shadow-sm">
        <form method="GET" action="{{ route('order.track') }}" class="flex flex-col sm:flex-row gap-2.5">
            <input type="text"
                   name="order_number"
                   required
                   placeholder="Cek nomor pesanan lain (mis: SO-{{ now()->format('Ymd') }}-001)"
                   class="flex-1 min-h-[46px] sm:min-h-[50px] px-3.5 sm:px-4 py-2 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] font-mono font-bold outline-none focus:border-[#164236] bg-white">
            <button type="submit"
                    class="min-h-[46px] sm:min-h-[50px] px-5 py-2 bg-[#164236] hover:bg-[#103128] text-white rounded-xl text-sm sm:text-base font-bold cursor-pointer transition-colors whitespace-nowrap">
                Cari Pesanan
            </button>
        </form>
    </div>

</div>
@endsection
