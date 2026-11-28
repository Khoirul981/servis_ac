@extends('layouts.app', ['title' => 'Status Pesanan Herlink - ' . $order->order_number])

@section('content')
@php
    $step1Done = true;
    $step2Done = in_array($order->status, ['dijadwalkan', 'dikerjakan', 'pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar', 'selesai']);
    $step3Done = in_array($order->status, ['pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar', 'selesai']);
    $step3Active = $order->status === 'dikerjakan';
    $step4Done = $order->isPaid();
    $step4Active = in_array($order->status, ['pekerjaan_selesai', 'menunggu_verifikasi', 'menunggu_bayar']);
@endphp

<div class="max-w-2xl mx-auto py-2 sm:py-5 space-y-5">

    <!-- Tombol Navigasi Atas -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('order.create') }}" class="min-h-[42px] px-3.5 py-2 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] text-sm font-bold text-[#164236] inline-flex items-center gap-1 transition-colors text-decoration-none">
            &larr; Formulir Pemesanan
        </a>
        <span class="text-sm text-[#374151] font-medium">
            Pembaruan: {{ $order->updated_at->translatedFormat('d M Y, H:i') }} WIB
        </span>
    </div>

    <!-- Header Pesanan Berhasil Dikirim -->
    <div class="text-center space-y-2 pt-1">
        <span class="inline-block px-3.5 py-1 rounded-full text-xs sm:text-sm font-bold bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] uppercase tracking-wider">
            Pesanan Diterima
        </span>
        <h1 class="text-2xl font-bold text-[#111827]">
            Pesanan Anda Berhasil Dikirim
        </h1>
        <p class="text-sm sm:text-base text-[#374151] leading-relaxed max-w-lg mx-auto">
            Permintaan servis AC masjid telah masuk ke meja kerja admin pengelola kami.
        </p>
    </div>

    <!-- KARTU STATUS & PROGRES PESANAN -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-7 shadow-sm space-y-6">

        <!-- Header Nomor Registrasi & Status Pengerjaan -->
        <div class="space-y-4 pb-4 border-b-2 border-[#D6D3C9]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
                    <span class="text-xs sm:text-sm font-bold text-[#374151] uppercase tracking-wider block">
                        Nomor Registrasi Pesanan:
                    </span>
                    <div class="flex flex-wrap items-center gap-2.5 mt-1">
                        <span class="text-2xl font-bold text-[#111827] font-mono tracking-tight">
                            {{ $order->order_number }}
                        </span>
                        <button type="button"
                                @click="copyOrderCode()"
                                aria-live="polite"
                                :class="copied ? 'border-[#15803D] bg-[#DCFCE7] text-[#15803D]' : 'border-[#164236] bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236]'"
                                class="min-h-[42px] px-3.5 py-2 rounded-xl border-2 text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                            <template x-if="!copied">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                                    </svg>
                                    <span>Salin Kode</span>
                                </span>
                            </template>
                            <template x-if="copied">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Kode Disalin!</span>
                                </span>
                            </template>
                        </button>
                    </div>
                </div>
                <div>
                    <span class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold uppercase tracking-wider
                        @if($order->status === 'selesai') bg-[#DCFCE7] text-[#15803D] border-2 border-[#86EFAC]
                        @elseif($order->status === 'menunggu_verifikasi') bg-[#E0F2FE] text-[#0369A1] border-2 border-[#BAE6FD]
                        @elseif($order->status === 'pekerjaan_selesai') bg-[#FEF3C7] text-[#92400E] border-2 border-[#FCD34D]
                        @elseif($order->status === 'menunggu_bayar') bg-[#FFEDD5] text-[#C2410C] border-2 border-[#FDBA74]
                        @elseif($order->status === 'dikerjakan') bg-[#E0F2FE] text-[#0369A1] border-2 border-[#BAE6FD]
                        @elseif($order->status === 'dijadwalkan') bg-[#E0F2FE] text-[#0369A1] border-2 border-[#BAE6FD]
                        @elseif($order->status === 'batal') bg-[#FEE2E2] text-[#B91C1C] border-2 border-[#FCA5A5]
                        @else bg-[#FEF7E6] text-[#925E12] border-2 border-[#C68B2C]
                        @endif">
                        Status: {{ $order->statusLabel() }}
                    </span>
                </div>
            </div>

            <!-- Pemberitahuan Simpan / Salin Kode Pesanan -->
            <div class="bg-[#FEF7E6] border-2 border-[#C68B2C]/60 rounded-xl p-3.5 sm:p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-[#C68B2C] text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                </div>
                <div class="space-y-0.5 text-sm">
                    <strong class="block font-bold text-[#925E12]">Simpan atau Salin Kode Pesanan Anda</strong>
                    <p class="text-[#374151] leading-relaxed">
                        Mohon simpan, catat, atau salin kode <strong class="font-mono text-[#111827]">{{ $order->order_number }}</strong> (atau screenshot halaman ini) agar Anda dapat mengecek perkembangan servis &amp; kuitansi kapan saja melalui menu <strong>Lacak Pesanan</strong>.
                    </p>
                </div>
            </div>
        </div>

        <!-- STEPPER PROGRES 4 TAHAP ALA CEK PAKET -->
        @if($order->status === 'batal')
            <div class="p-4 rounded-xl bg-[#FEE2E2] border-2 border-[#FCA5A5] text-[#B91C1C] text-base font-bold">
                Pesanan Servis Ini Dibatalkan. Silakan buat pesanan baru atau hubungi Admin jika ada kekeliruan.
            </div>
        @else
            <div class="space-y-2.5">
                <h2 class="text-sm sm:text-base font-bold text-[#111827] uppercase tracking-wider">
                    Perkembangan Pengerjaan Servis
                </h2>
                <div class="space-y-2">
                    <!-- Langkah 1 -->
                    <div class="p-3.5 rounded-xl border bg-[#DCFCE7] border-[#86EFAC] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#15803D] text-white font-bold text-sm flex items-center justify-center shrink-0">&#10003;</span>
                            <div>
                                <strong class="block text-[#111827] text-sm sm:text-base">1. Pesanan Diterima</strong>
                                <span class="block text-xs sm:text-sm text-[#374151]">Permintaan servis masuk ke meja Admin</span>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-[#15803D] shrink-0">SELESAI</span>
                    </div>

                    <!-- Langkah 2 -->
                    <div class="p-3.5 rounded-xl border flex items-center justify-between gap-2 {{ $step2Done ? 'bg-[#DCFCE7] border-[#86EFAC]' : 'bg-[#FEF7E6] border-2 border-[#C68B2C]' }}">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full font-bold text-sm flex items-center justify-center shrink-0 {{ $step2Done ? 'bg-[#15803D] text-white' : 'bg-[#C68B2C] text-white' }}">
                                {{ $step2Done ? '✓' : '2' }}
                            </span>
                            <div>
                                <strong class="block text-[#111827] text-sm sm:text-base">2. Teknisi Dijadwalkan</strong>
                                <span class="block text-xs sm:text-sm text-[#374151]">
                                    {{ $order->technician ? 'Teknisi: ' . $order->technician->name : 'Menunggu Admin menunjuk teknisi & jadwal' }}
                                </span>
                            </div>
                        </div>
                        <span class="text-xs font-bold shrink-0 {{ $step2Done ? 'text-[#15803D]' : 'text-[#925E12]' }}">
                            {{ $step2Done ? 'SELESAI' : 'MENUNGGU' }}
                        </span>
                    </div>

                    <!-- Langkah 3 -->
                    <div class="p-3.5 rounded-xl border flex items-center justify-between gap-2 {{ $step3Done ? 'bg-[#DCFCE7] border-[#86EFAC]' : ($step3Active ? 'bg-[#E0F2FE] border-2 border-[#0369A1]' : 'bg-[#F6F5F0] border-[#D6D3C9]') }}">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full font-bold text-sm flex items-center justify-center shrink-0 {{ $step3Done ? 'bg-[#15803D] text-white' : ($step3Active ? 'bg-[#0369A1] text-white' : 'bg-white border-2 border-[#A8A29E] text-[#374151]') }}">
                                {{ $step3Done ? '✓' : '3' }}
                            </span>
                            <div>
                                <strong class="block text-[#111827] text-sm sm:text-base">3. Pengerjaan di Lokasi</strong>
                                <span class="block text-xs sm:text-sm text-[#374151]">
                                    {{ $step3Done ? 'Pekerjaan selesai & foto bukti telah diunggah' : ($step3Active ? 'Teknisi sedang mengerjakan servis AC di masjid' : 'Teknisi akan menuju masjid sesuai jadwal') }}
                                </span>
                            </div>
                        </div>
                        <span class="text-xs font-bold shrink-0 {{ $step3Done ? 'text-[#15803D]' : ($step3Active ? 'text-[#0369A1]' : 'text-[#374151]') }}">
                            {{ $step3Done ? 'SELESAI' : ($step3Active ? 'DIKERJAKAN' : 'NANTI') }}
                        </span>
                    </div>

                    <!-- Langkah 4 -->
                    <div class="p-3.5 rounded-xl border flex items-center justify-between gap-2 {{ $step4Done ? 'bg-[#DCFCE7] border-[#86EFAC]' : ($step4Active ? 'bg-[#FFEDD5] border-2 border-[#C2410C]' : 'bg-[#F6F5F0] border-[#D6D3C9]') }}">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full font-bold text-sm flex items-center justify-center shrink-0 {{ $step4Done ? 'bg-[#15803D] text-white' : ($step4Active ? 'bg-[#C2410C] text-white' : 'bg-white border-2 border-[#A8A29E] text-[#374151]') }}">
                                {{ $step4Done ? '✓' : '4' }}
                            </span>
                            <div>
                                <strong class="block text-[#111827] text-sm sm:text-base">4. Selesai &amp; Pelunasan</strong>
                                <span class="block text-xs sm:text-sm text-[#374151]">
                                    {{ $step4Done ? 'Pembayaran telah diverifikasi lunas oleh Admin' : ($step4Active ? 'Menunggu pelaporan bukti bayar & verifikasi Admin' : 'Pembayaran dilakukan setelah servis selesai') }}
                                </span>
                            </div>
                        </div>
                        <span class="text-xs font-bold shrink-0 {{ $step4Done ? 'text-[#15803D]' : ($step4Active ? 'text-[#C2410C]' : 'text-[#374151]') }}">
                            {{ $step4Done ? 'LUNAS' : ($step4Active ? 'PROSES' : 'NANTI') }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- ========================================================================= -->
        <!-- STATUS PEMBAYARAN (BELUM DIBAYAR VS SUDAH DIBAYAR) -->
        <!-- ========================================================================= -->
        @if($order->isPaid())
            <div class="p-4 sm:p-5 rounded-xl bg-[#DCFCE7] border-2 border-[#86EFAC] space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-[#15803D] text-white flex items-center justify-center font-bold text-sm shrink-0">
                                &#10003;
                            </span>
                            <span class="text-xs sm:text-sm uppercase tracking-wider font-bold text-[#15803D]">
                                Status Pembayaran:
                            </span>
                        </div>
                        <h2 class="text-xl font-bold text-[#15803D]">
                            SUDAH DIBAYAR (LUNAS)
                        </h2>
                    </div>
                    <span class="px-3.5 py-1.5 rounded-lg bg-[#15803D] text-white font-bold text-xs sm:text-sm self-start sm:self-center">
                        Terverifikasi Admin
                    </span>
                </div>

                <div class="text-sm text-[#111827] pt-3 border-t border-[#86EFAC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span>Waktu Pelunasan: <strong>{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong></span>
                        <span class="block sm:inline sm:ml-2">Metode: <strong class="uppercase">{{ $order->payment_method ?? 'Lunas' }}</strong></span>
                    </div>
                    <a href="{{ route('order.public_receipt', ['order_number' => $order->order_number]) }}"
                       class="min-h-[48px] inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base text-decoration-none transition-colors">
                        Lihat Kuitansi Resmi &rarr;
                    </a>
                </div>
            </div>
        @else
            <div class="p-4 sm:p-5 rounded-xl bg-[#FEF7E6] border-2 border-[#C68B2C] space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-[#C68B2C] text-white flex items-center justify-center font-bold text-sm shrink-0">
                                !
                            </span>
                            <span class="text-xs sm:text-sm uppercase tracking-wider font-bold text-[#925E12]">
                                Status Pembayaran:
                            </span>
                        </div>
                        <h2 class="text-xl font-bold text-[#111827]">
                            BELUM DIBAYAR
                        </h2>
                    </div>
                    <span class="px-3 py-1.5 rounded-lg text-xs sm:text-sm font-bold self-start sm:self-center
                        @if($order->status === 'menunggu_verifikasi') bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]
                        @elseif($order->status === 'pekerjaan_selesai') bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]
                        @else bg-white text-[#925E12] border border-[#C68B2C]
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
                    <div class="pt-2.5 border-t border-[#C68B2C]/30 text-sm text-[#111827] space-y-1">
                        <p class="font-bold">Bukti Pembayaran / Transfer Telah Dikirim Teknisi</p>
                        <p class="text-[#374151] leading-relaxed">
                            Foto bukti pembayaran ({{ $order->paymentMethodLabel() }}) telah masuk ke sistem dan saat ini sedang dicek oleh Admin.
                        </p>
                    </div>
                @elseif($order->status === 'pekerjaan_selesai')
                    <div class="pt-2.5 border-t border-[#C68B2C]/30 text-sm text-[#111827] space-y-1">
                        <p class="font-bold">Pekerjaan Servis Selesai di Lokasi</p>
                        <p class="text-[#374151] leading-relaxed">
                            Teknisi telah menyelesaikan pengerjaan AC di lokasi masjid. Menunggu teknisi mengirimkan laporan bukti pembayaran untuk diverifikasi Admin.
                        </p>
                    </div>
                @else
                    <p class="text-sm text-[#374151] leading-relaxed pt-2.5 border-t border-[#C68B2C]/30">
                        Pembayaran servis dapat diselesaikan saat teknisi selesai bekerja di lokasi masjid atau melalui transfer yang akan diverifikasi oleh Admin.
                    </p>
                @endif
            </div>
        @endif

        <!-- INFORMASI MASJID & JADWAL -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm sm:text-base">
            <div class="p-4 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] space-y-2">
                <span class="text-[#374151] font-bold uppercase tracking-wider block text-xs">Lokasi Masjid / Musholla</span>
                <strong class="text-base sm:text-lg font-bold text-[#111827] block">{{ $order->masjid->name }}</strong>
                <p class="text-sm text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>
                <div class="pt-2 border-t border-[#D6D3C9] text-sm text-[#111827]">
                    <span>Pengurus: <strong>{{ $order->masjid->pic_name }}</strong></span>
                    <span class="block font-mono text-[#374151] mt-0.5">{{ $order->masjid->pic_phone }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] space-y-2.5 flex flex-col justify-between">
                <div class="space-y-2">
                    <span class="text-[#374151] font-bold uppercase tracking-wider block text-xs">Informasi Jadwal Servis</span>
                    <div>
                        <span class="text-sm text-[#374151] block">Jadwal Kunjungan:</span>
                        <strong class="text-[#111827] text-sm sm:text-base block">
                            {{ $order->service_date ? $order->service_date->translatedFormat('l, d F Y') : 'Menunggu Konfirmasi' }}
                            @if($order->service_time) &bull; {{ $order->service_time }} @endif
                        </strong>
                    </div>
                    <div>
                        <span class="text-sm text-[#374151] block">Teknisi Bertugas:</span>
                        <strong class="text-[#111827] text-sm sm:text-base block">
                            {{ $order->technician->name ?? 'Belum Ditugaskan (Menunggu Admin)' }}
                        </strong>
                    </div>
                </div>

                <div class="pt-2 border-t border-[#D6D3C9] text-sm">
                    <span class="text-[#374151]">Keluhan: <strong class="text-[#111827]">{{ $order->dkm_complaint }}</strong></span>
                </div>
            </div>
        </div>

        <!-- RINCIAN BIAYA SERVIS -->
        <div class="space-y-3 pt-1">
            <h3 class="text-base font-bold text-[#111827] uppercase tracking-wider">
                Rincian Biaya Servis
            </h3>

            <div class="border-2 border-[#D6D3C9] rounded-xl overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F5F0] text-[#111827] font-bold border-b-2 border-[#D6D3C9] text-xs sm:text-sm uppercase">
                        <tr>
                            <th class="p-3.5">Keterangan Layanan</th>
                            <th class="p-3.5 text-center">Jumlah</th>
                            <th class="p-3.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D6D3C9]">
                        @if($order->serviceItems->isNotEmpty())
                            @foreach($order->serviceItems as $sItem)
                                <tr>
                                    <td class="p-3.5">
                                        <div class="font-bold text-[#111827] text-sm sm:text-base">
                                            {{ $sItem->service_category }} ({{ $sItem->ac_type }})
                                        </div>
                                        @if($sItem->room_name)
                                            <div class="text-sm text-[#374151]">Ruangan: {{ $sItem->room_name }}</div>
                                        @endif
                                        <span class="text-xs sm:text-sm text-[#374151]">@ Rp {{ number_format($sItem->price_per_unit, 0, ',', '.') }} / unit</span>
                                    </td>
                                    <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $sItem->quantity }} Unit</td>
                                    <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">
                                        Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td class="p-3.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base">{{ $order->dkm_complaint }}</strong>
                                    <span class="text-[#374151] text-sm">Jasa perawatan pendingin ruang ibadah</span>
                                </td>
                                <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $order->ac_count }} Unit</td>
                                <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">
                                    Rp {{ number_format($order->base_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif

                        @if($order->spareparts->isNotEmpty())
                            @foreach($order->spareparts as $item)
                                <tr>
                                    <td class="p-3.5">
                                        <strong class="text-[#111827] block text-sm sm:text-base">{{ $item->item_name }}</strong>
                                        <span class="text-[#374151] text-sm">@ Rp {{ number_format($item->price, 0, ',', '.') }} / unit</span>
                                    </td>
                                    <td class="p-3.5 text-center font-bold text-[#111827] whitespace-nowrap">{{ $item->quantity }}x</td>
                                    <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        @elseif($order->additional_amount > 0)
                            <tr>
                                <td class="p-3.5">
                                    <strong class="text-[#111827] block text-sm sm:text-base">Tambahan Suku Cadang / Freon</strong>
                                    <span class="text-[#374151] text-sm">{{ $order->additional_notes }}</span>
                                </td>
                                <td class="p-3.5 text-center font-bold text-[#111827]">1</td>
                                <td class="p-3.5 text-right font-bold text-[#111827] whitespace-nowrap">
                                    Rp {{ number_format($order->additional_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot class="bg-[#F6F5F0] border-t-2 border-[#D6D3C9]">
                        @if($order->additional_amount > 0)
                            <tr>
                                <td colspan="2" class="p-3 text-right font-semibold text-[#374151] text-sm">Biaya Awal:</td>
                                <td class="p-3 text-right font-bold text-[#111827] text-sm whitespace-nowrap">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="p-3 text-right font-semibold text-[#374151] text-sm">Tambahan Suku Cadang:</td>
                                <td class="p-3 text-right font-bold text-[#111827] text-sm whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="p-3.5 text-right font-bold text-[#111827] text-sm sm:text-base">TOTAL AKHIR PEMBAYARAN:</td>
                                <td class="p-3.5 text-right font-bold text-[#164236] text-lg sm:text-xl whitespace-nowrap">
                                    Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="2" class="p-3.5 text-right font-bold text-[#111827] text-sm sm:text-base">BIAYA AWAL (BELUM PASTI):</td>
                                <td class="p-3.5 text-right font-bold text-[#164236] text-lg sm:text-xl whitespace-nowrap">
                                    Rp {{ number_format($order->base_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
            <p class="text-sm text-[#374151] leading-relaxed italic">
                * Biaya di atas merupakan biaya awal dan belum pasti. Biaya akhir dapat disesuaikan jika terdapat kebutuhan penambahan freon, suku cadang, atau tindakan khusus setelah teknisi memeriksa unit AC di lokasi masjid.
            </p>
        </div>

        <!-- FOTO BUKTI SERVIS JIKA SUDAH DIUNGGAH -->
        @if($order->photos->isNotEmpty())
            <div class="space-y-3 pt-4 border-t border-[#D6D3C9]">
                <h3 class="text-base font-bold text-[#111827] uppercase tracking-wider">
                    Foto Dokumentasi Pengerjaan ({{ $order->photos->count() }})
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($order->photos as $photo)
                        <div class="rounded-xl border border-[#D6D3C9] overflow-hidden bg-[#F6F5F0]">
                            <img src="{{ asset('storage/' . $photo->photo_url) }}" alt="Foto Servis" class="w-full h-36 object-cover">
                            <div class="p-2.5 space-y-1">
                                <span class="px-2 py-0.5 rounded text-xs font-bold uppercase inline-block
                                    @if($photo->photo_type === 'sebelum') bg-[#FEF3C7] text-[#92400E]
                                    @elseif($photo->photo_type === 'sesudah') bg-[#DCFCE7] text-[#15803D]
                                    @else bg-[#E0F2FE] text-[#0369A1]
                                    @endif">
                                    {{ ucfirst($photo->photo_type) }}
                                </span>
                                <p class="text-[#374151] truncate text-sm">{{ $photo->caption ?: 'Dokumentasi' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- TOMBOL KONFIRMASI WA ADMIN -->
        <div class="pt-4 border-t border-[#D6D3C9] space-y-3">
            @if($order->isPaid() || $order->status === 'batal')
                <a href="{{ $whatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl transition-colors flex items-center justify-center text-decoration-none">
                    Hubungi Admin Herlink via WhatsApp
                </a>
                <p class="text-center text-sm text-[#374151]">
                    @if($order->status === 'batal')
                        Butuh penjelasan atau ingin menjadwalkan ulang? Hubungi WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>).
                    @else
                        Ada pertanyaan atau butuh bantuan terkait hasil servis? Hubungi WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>).
                    @endif
                </p>
            @else
                <a href="{{ $whatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl transition-colors flex items-center justify-center text-decoration-none">
                    Konfirmasi Pesanan via WhatsApp
                </a>
                <p class="text-center text-sm text-[#374151]">
                    Kirimkan rincian pesanan langsung ke WhatsApp Admin Herlink (<strong>{{ $adminPhone }}</strong>) agar jadwal teknisi dapat segera dikonfirmasi.
                </p>
            @endif
        </div>

        <!-- TAUTAN BUAT PESANAN LAIN -->
        <div class="pt-4 border-t border-[#D6D3C9] text-center">
            <a href="{{ route('order.create') }}"
               class="text-base font-bold text-[#164236] hover:underline transition-colors inline-block">
                &larr; Buat Pesanan Baru Lainnya
            </a>
        </div>

    </div>

    <!-- KOTAK CARI NOMOR PESANAN LAIN -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-4 sm:p-5 shadow-sm">
        <form method="GET" action="{{ route('order.track') }}" class="flex flex-col sm:flex-row gap-2.5">
            <input type="text"
                   name="order_number"
                   required
                   placeholder="Cek nomor pesanan lain (mis: SO-{{ now()->format('Ymd') }}-001)"
                   class="flex-1 min-h-[50px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] font-mono font-bold outline-none focus:border-[#164236] bg-white">
            <button type="submit"
                    class="min-h-[50px] px-5 py-2.5 bg-[#164236] hover:bg-[#103128] text-white rounded-xl text-sm sm:text-base font-bold cursor-pointer transition-colors whitespace-nowrap">
                Cari Pesanan
            </button>
        </form>
    </div>

</div>
@endsection
