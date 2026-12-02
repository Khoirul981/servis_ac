@extends('layouts.app', ['title' => 'Dashboard Tugas Teknisi - Herlink'])

@section('content')
<div class="max-w-xl mx-auto space-y-4 py-1 sm:py-2">

    <!-- Header Profil Teknisi -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold uppercase tracking-wider">
                Daftar Tugas Hari Ini
            </span>
            <h1 class="text-xl sm:text-2xl font-bold text-[#111827]">{{ Auth::user()->name }}</h1>
            <span class="block text-sm text-[#374151] font-mono">{{ Auth::user()->phone ?? Auth::user()->email }}</span>
        </div>
        <span class="px-3.5 py-2 rounded-xl bg-[#EBF2EE] text-[#164236] font-bold text-sm border border-[#164236]/20 self-start sm:self-center whitespace-nowrap">
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </span>
    </div>

    <!-- TUGAS AKTIF HARI INI -->
    <div class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-lg font-bold text-[#111827]">
                Tugas Aktif ({{ $activeOrders->count() }})
            </h2>
            <span class="text-sm text-[#374151] font-medium">Urut berdasarkan jadwal</span>
        </div>

        @forelse($activeOrders as $index => $order)
            @php
                $cleanPhone = preg_replace('/[^0-9]/', '', $order->masjid->pic_phone);
                if (str_starts_with($cleanPhone, '08')) { $cleanPhone = '628' . substr($cleanPhone, 2); }
                $waText = urlencode("Assalamualaikum Pak {$order->masjid->pic_name}, saya " . Auth::user()->name . " dari tim Herlink terkait jadwal servis di {$order->masjid->name}.");
                $waUrl = "https://wa.me/{$cleanPhone}?text={$waText}";

                $mapsQuery = urlencode($order->masjid->name . ', ' . $order->masjid->address);
                $mapsUrl = "https://www.google.com/maps/search/?api=1&query={$mapsQuery}";
            @endphp

            <div class="bg-white rounded-2xl border {{ $order->status === 'dikerjakan' ? 'border-[#164236]/50 border-t-4 border-t-[#164236]' : 'border-[#D6D3C9]' }} p-4 sm:p-5 shadow-sm space-y-4">

                <!-- Status & No Pesanan -->
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                    <div>
                        <span class="text-sm font-mono font-bold text-[#374151] block">{{ $order->order_number }}</span>
                        <h3 class="text-xl sm:text-2xl font-bold text-[#111827] mt-0.5 leading-snug">{{ $order->masjid->name }}</h3>
                    </div>
                    @if($order->status === 'dikerjakan')
                        <span class="px-3 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD] shrink-0">
                            Sedang Dikerjakan
                        </span>
                    @else
                        <span class="px-3 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] shrink-0">
                            Dijadwalkan
                        </span>
                    @endif
                </div>

                <!-- Info Lokasi, Kontak DKM & Ringkasan AC -->
                <div class="space-y-3">
                    <p class="text-sm sm:text-base text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>

                    @include('technician.partials.order-info-card', [
                        'order' => $order,
                        'showItems' => true,
                        'showPrices' => false,
                    ])
                </div>

                <!-- Dua Tombol Utilitas Berdampingan -->
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="{{ $mapsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="min-h-[48px] px-3 py-2 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors text-decoration-none">
                        <svg class="w-5 h-5 text-[#164236] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"></path>
                            <circle cx="12" cy="11" r="2.5"></circle>
                        </svg>
                        <span>Buka Maps</span>
                    </a>

                    <a href="{{ $waUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="min-h-[48px] px-3 py-2 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#DCFCE7]/50 hover:border-[#86EFAC] text-[#111827] text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors text-decoration-none">
                        <svg class="w-5 h-5 text-[#15803D] shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                        </svg>
                        <span>WhatsApp DKM</span>
                    </a>
                </div>

                <!-- Tombol Aksi Lembar Kerja (Minimal 54px, Hijau Zamrud #164236) -->
                <a href="{{ route('technician.order.show', $order->id) }}"
                   class="btn-cta-sheen w-full min-h-[54px] py-3.5 px-5 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl shadow-xs flex items-center justify-center transition-colors text-decoration-none cursor-pointer">
                    {{ $order->status === 'dikerjakan' ? 'Lanjutkan Pengerjaan Servis' : 'Buka Lembar Kerja Servis' }}
                </a>

            </div>
        @empty
            <div class="bg-white rounded-2xl border-2 border-dashed border-[#D6D3C9] p-8 text-center space-y-1.5">
                <p class="font-bold text-[#111827] text-lg">Tidak ada tugas aktif saat ini</p>
                <p class="text-sm sm:text-base text-[#374151]">Seluruh jadwal servis yang ditugaskan kepada Anda telah diselesaikan.</p>
            </div>
        @endforelse
    </div>

    <!-- RIWAYAT TUGAS TERAKHIR -->
    @if($completedOrders->isNotEmpty())
        <div class="space-y-3 pt-4 border-t border-[#D6D3C9]">
            <h2 class="text-sm font-bold text-[#374151] uppercase tracking-wider px-1">
                Riwayat Selesai Baru-Baru Ini ({{ $completedOrders->count() }})
            </h2>

            <div class="space-y-3">
                @foreach($completedOrders as $order)
                    @php
                        $needsPaymentProof = in_array($order->status, ['pekerjaan_selesai', 'menunggu_bayar']) && ! $order->payment_proof;
                        $isWaitingVerification = $order->status === 'menunggu_verifikasi';
                    @endphp
                    <div class="bg-white rounded-2xl border-2 p-4 sm:p-5 shadow-sm space-y-3 {{ $needsPaymentProof ? 'border-[#C68B2C]' : ($isWaitingVerification ? 'border-[#7DD3FC]' : 'border-[#D6D3C9]') }}">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                            <div class="space-y-0.5">
                                <span class="font-bold text-[#111827] block text-base sm:text-lg leading-snug">{{ $order->masjid->name }}</span>
                                <span class="text-sm text-[#374151] font-mono block">{{ $order->order_number }} &bull; {{ $order->ac_count }} Unit AC</span>
                                @if($order->service_date || $order->service_time)
                                    <span class="text-xs sm:text-sm text-[#374151] block">
                                        @if($order->service_date)
                                            {{ $order->service_date->locale('id')->translatedFormat('l, d F Y') }}
                                        @endif
                                        @if($order->service_date && $order->service_time)
                                            &bull;
                                        @endif
                                        {{ $order->service_time }}
                                    </span>
                                @endif
                            </div>
                            <span class="self-start shrink-0 inline-block px-3 py-1.5 rounded-lg font-bold text-xs sm:text-sm
                                {{ $order->status === 'selesai' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : ($isWaitingVerification ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]') }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </div>

                        <div class="pt-1 border-t border-[#D6D3C9]/80">
                            @if($needsPaymentProof)
                                <a href="{{ route('technician.order.payment', $order->id) }}"
                                   class="w-full min-h-[46px] px-4 py-2.5 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white font-bold text-sm sm:text-base shadow-xs inline-flex items-center justify-center gap-2 transition-colors text-decoration-none">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                    </svg>
                                    <span>Upload Bukti Pembayaran</span>
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            @elseif($isWaitingVerification)
                                <a href="{{ route('technician.order.payment', $order->id) }}"
                                   class="w-full min-h-[46px] px-4 py-2.5 rounded-xl bg-[#E0F2FE] hover:bg-[#BAE6FD] text-[#0369A1] border-2 border-[#7DD3FC] font-bold text-sm inline-flex items-center justify-center gap-2 transition-colors text-decoration-none">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    <span>Lihat Bukti (Menunggu Dicek Admin)</span>
                                </a>
                            @else
                                <a href="{{ route('technician.order.payment', $order->id) }}"
                                   class="w-full min-h-[46px] px-4 py-2.5 rounded-xl bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] border-2 border-[#164236]/25 font-bold text-sm inline-flex items-center justify-center gap-2 transition-colors text-decoration-none">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Lihat Rincian Pembayaran</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
