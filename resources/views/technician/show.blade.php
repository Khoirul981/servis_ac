@extends('layouts.app', ['title' => 'Lembar Kerja Servis - ' . $order->masjid->name])

@section('content')
<div class="max-w-xl mx-auto space-y-4 py-1 sm:py-2" x-data="technicianWork()">
@php
    $beforePhotoCount = $order->photos->where('photo_type', 'sebelum')->count();
    $afterPhotoCount = $order->photos->where('photo_type', 'sesudah')->count();
    $hasRequiredPhotos = $beforePhotoCount >= 1 && $afterPhotoCount >= 1;
@endphp

    <!-- Tombol Kembali & Cetak Lembar Kerja -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('technician.dashboard') }}" class="min-h-[44px] px-3 py-1.5 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] inline-flex items-center gap-1.5 text-sm font-bold text-[#164236] transition-colors text-decoration-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <span>Kembali ke Daftar Tugas</span>
        </a>
        <a href="{{ route('technician.order.print', $order->id) }}" target="_blank" rel="noopener"
           class="min-h-[44px] px-3.5 py-1.5 rounded-xl border-2 border-[#C68B2C] bg-[#FEF7E6] hover:bg-[#FDEBC2] inline-flex items-center gap-1.5 text-sm font-bold text-[#164236] transition-colors text-decoration-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6 18.25m11.28-4.421c.24.03.48.062.72.096m-.72-.096L18 18.25M6.75 18.75h10.5a1.5 1.5 0 0 0 1.5-1.5V9.75a1.5 1.5 0 0 0-1.5-1.5h-10.5a1.5 1.5 0 0 0-1.5 1.5v7.5a1.5 1.5 0 0 0 1.5 1.5Zm9-10.5v-3a1.5 1.5 0 0 0-1.5-1.5h-4.5a1.5 1.5 0 0 0-1.5 1.5v3" />
            </svg>
            <span>Cetak Lembar Kerja</span>
        </a>
    </div>

    <!-- Banner Terkunci jika Pekerjaan Fisik Telah Selesai -->
    @if($order->isWorkCompleted())
        <div class="p-4 sm:p-5 rounded-2xl bg-[#DCFCE7] border border-[#86EFAC] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-[#15803D] text-base flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#15803D] shrink-0"></span>
                    Pekerjaan Selesai &amp; Data Terkunci
                </span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#15803D] text-white shrink-0">TERKUNCI</span>
            </div>
            <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                Foto bukti dan rincian biaya sudah dikunci permanen (data unit AC masjid tetap bisa dikelola). Lanjutkan ke halaman pelaporan pembayaran untuk mengirim bukti ke Admin.
            </p>
            <div class="pt-1">
                <a href="{{ route('technician.order.payment', $order->id) }}"
                   class="inline-flex items-center gap-1 px-4 py-2 rounded-lg bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-xs transition-colors text-decoration-none">
                    Buka Halaman Pelaporan Bukti Pembayaran &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- KARTU FOKUS UTAMA MASJID -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 border-t-[#164236] p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E7E5DC]">
            <div>
                <span class="text-xs sm:text-sm font-mono font-bold text-[#374151] block">{{ $order->order_number }}</span>
                <h1 class="text-xl sm:text-2xl font-bold text-[#111827] mt-0.5 leading-snug">{{ $order->masjid->name }}</h1>
            </div>
            <span class="px-2.5 sm:px-3 py-1 rounded-lg text-xs font-bold shrink-0 whitespace-nowrap
                {{ $order->status === 'dikerjakan' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60' }}">
                {{ $order->statusLabel() }}
            </span>
        </div>

        <p class="text-sm text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>

        @include('technician.partials.order-info-card', [
            'order' => $order,
            'showItems' => true,
            'showPrices' => true,
            'editableItems' => $order->status === \App\Models\Order::STATUS_DIKERJAKAN,
        ])

        <!-- Dua Tombol Navigasi Cepat -->
        <div class="grid grid-cols-2 gap-2 pt-2">
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
               class="min-h-[44px] px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-800 text-xs font-medium flex items-center justify-center">
                Buka Google Maps
            </a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
               class="min-h-[48px] px-3 py-2 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#DCFCE7]/50 hover:border-[#86EFAC] text-[#111827] text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors text-decoration-none">
                <svg class="w-5 h-5 text-[#15803D] shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m5.81 13.97c-.24.68-1.42 1.3-1.95 1.38-.51.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.04-2.48c.27-.3.6-.37.8-.37l.58.01c.19 0 .44-.07.69.53.26.62.87 2.13.95 2.28.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.61.18.3.79 1.3 1.69 2.11 1.16 1.04 2.14 1.36 2.44 1.51.3.15.48.13.66-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41Z" />
                </svg>
                <span>WhatsApp DKM</span>
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- DAFTAR AC DI MASJID INI (HANYA UNTUK MASJID YANG DITUGASKAN KE TEKNISI) -->
    <!-- ========================================================================= -->
    <div class="rounded-2xl border border-[#164236]/30 bg-white shadow-sm overflow-hidden" x-data="{ openAcSection: false }">
        <div class="px-4 py-3.5 emerald-lattice-bg bg-[#164236] text-white flex items-center justify-between gap-3 cursor-pointer" @click="openAcSection = !openAcSection">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-[#F2C96B]/20 ring-1 ring-[#F2C96B]/60 text-[#F2C96B] flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M3 12h18m-2.5-6.5L12 12m0 0L5.5 5.5M12 12l6.5 6.5M12 12l-6.5 6.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-white leading-tight truncate">Daftar AC di Masjid Ini</h2>
                    <span class="block text-xs sm:text-sm text-[#D8E7DF] mt-0.5">
                        Total: {{ $order->masjid->acUnits->sum('quantity') ?: $order->masjid->acUnits->count() }} Unit Terpasang
                    </span>
                </div>
            </div>
            <button type="button"
                    :class="openAcSection ? 'border-white/40 bg-white/15 hover:bg-white/25 text-white' : 'border-[#C68B2C] bg-[#FEF7E6] hover:bg-[#F7DF9C] text-[#164236]'"
                    class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                <span x-text="openAcSection ? 'Tutup Daftar' : 'Kelola Unit AC'"></span>
                <svg class="w-4 h-4 transition-transform duration-150 shrink-0" :class="openAcSection ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </div>

        <div x-show="openAcSection" x-cloak class="p-4 sm:p-5 space-y-3.5 bg-white border-t-[3px] border-[#C68B2C]">
            @if($order->masjid->acUnits->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    @foreach($order->masjid->acUnits as $unit)
                        <div class="p-4 rounded-xl border border-[#E7E5DC] bg-[#FAF9F6] space-y-3 flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <strong class="text-[#111827] text-base leading-snug block">{{ $unit->room_name }}</strong>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-[#EBF2EE] text-[#164236] font-bold text-xs border border-[#164236]/20 shrink-0">
                                        {{ $unit->quantity ?? 1 }} Unit
                                    </span>
                                </div>
                                <div class="space-y-1.5 text-sm text-[#374151]">
                                    <div class="flex items-center justify-between gap-2">
                                        <span>Tipe / PK</span>
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#D6D3C9] font-bold text-xs text-[#164236]">
                                            {{ $unit->ac_type }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span>Merk</span>
                                        <strong class="text-[#111827] text-right truncate">{{ $unit->brand ?: '-' }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-200">
                                <button type="button"
                                        @click="openEditAc({{ $unit->id }}, '{{ addslashes($unit->room_name) }}', '{{ addslashes($unit->ac_type) }}', '{{ addslashes($unit->brand ?? '') }}', {{ $unit->quantity ?? 1 }})"
                                        class="min-h-[44px] px-3 py-1.5 rounded-lg border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs transition-colors cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('technician.order.ac.destroy', ['id' => $order->id, 'unit_id' => $unit->id]) }}" data-confirm='{ "title": "Hapus Unit AC", "message": "Apakah Anda yakin ingin menghapus unit AC di {{ addslashes($unit->room_name) }} ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }' class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[44px] px-3 py-1.5 rounded-lg border border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-xs transition-colors cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-xl bg-[#FAF9F6] border border-dashed border-[#D6D3C9] text-center text-sm text-[#374151]">
                    Belum ada data unit AC yang dicatat untuk masjid ini. Silakan catat unit AC di bawah.
                </div>
            @endif

            <!-- Tombol Tambah Unit AC Baru -->
            <button type="button"
                    @click="showAddAcModal = true"
                    class="btn-cta-sheen w-full min-h-[48px] py-2.5 px-4 bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Catat / Tambah Unit AC Masjid Ini</span>
            </button>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 1: KEDATANGAN DI LOKASI -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 {{ $order->status === 'dikerjakan' || $order->isWorkCompleted() ? 'border-t-[#15803D]' : 'border-t-[#164236]' }} p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-[#E7E5DC]">
            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider {{ $order->status === 'dikerjakan' || $order->isWorkCompleted() ? 'text-[#15803D]' : 'text-[#164236]' }}">
                    {{ $order->status === 'dikerjakan' || $order->isWorkCompleted() ? '✓ Langkah 1' : 'Langkah 1' }}
                </span>
                <h2 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Kedatangan di Lokasi</h2>
            </div>
            @if($order->isWorkCompleted())
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] whitespace-nowrap shrink-0">Selesai</span>
            @elseif($order->status === 'dikerjakan')
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC] whitespace-nowrap shrink-0">Di Lokasi</span>
            @else
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60 whitespace-nowrap shrink-0">Belum Tiba</span>
            @endif
        </div>

        @if($order->status === 'dijadwalkan')
            <p class="text-sm text-[#374151] leading-relaxed">
                Tekan tombol di bawah saat Anda telah tiba di masjid untuk menandai bahwa pekerjaan servis dimulai.
            </p>
            <form method="POST" action="{{ route('technician.order.start', $order->id) }}">
                @csrf
                <button type="submit"
                        class="w-full min-h-[48px] py-3 px-5 bg-[#1E3E34] hover:bg-[#142B24] text-white font-medium text-sm rounded-lg shadow-xs flex items-center justify-center cursor-pointer transition-colors">
                    Saya Sudah Tiba & Mulai Bekerja
                </button>
            </form>
        @else
            <div class="bg-[#DCFCE7]/55 border border-[#86EFAC] rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-sm">
                <span class="text-[#15803D] font-bold">
                    {{ $order->isWorkCompleted() ? 'Kedatangan tercatat & pekerjaan di lokasi telah selesai.' : 'Pekerjaan sedang berlangsung di lokasi masjid.' }}
                </span>
                @if($order->status === 'dikerjakan')
                    <form method="POST" action="{{ route('technician.order.revert', $order->id) }}" data-confirm='{ "title": "Batalkan Status Tiba", "message": "Apakah Anda yakin ingin membatalkan status tiba dan mengembalikannya ke status dijadwalkan?", "confirmLabel": "Ya, batalkan", "cancelLabel": "Batal" }' class="inline">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-3.5 py-1.5 rounded-xl border border-red-300 bg-white hover:bg-red-50 text-red-700 font-bold text-xs sm:text-sm transition-colors cursor-pointer whitespace-nowrap self-start sm:self-auto">
                            Batalkan Status Tiba
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 2: FOTO BUKTI SERVIS -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 {{ $hasRequiredPhotos ? 'border-t-[#15803D]' : 'border-t-[#164236]' }} p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-[#E7E5DC]">
            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider {{ $hasRequiredPhotos ? 'text-[#15803D]' : 'text-[#164236]' }}">
                    {{ $hasRequiredPhotos ? '✓ Langkah 2' : 'Langkah 2' }}
                </span>
                <h2 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Foto Bukti Servis</h2>
                <span class="text-xs sm:text-sm text-[#374151]">Wajib minimal 1 foto Sebelum &amp; 1 foto Sesudah</span>
            </div>
            <span class="text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 whitespace-nowrap {{ $hasRequiredPhotos ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/60' }}">
                {{ $order->photos->count() }} Foto
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs sm:text-sm font-bold">
            <div class="px-3 py-2 rounded-xl border {{ $beforePhotoCount >= 1 ? 'bg-[#DCFCE7]/70 border-[#86EFAC] text-[#15803D]' : 'bg-[#FEF7E6] border-[#C68B2C]/50 text-[#925E12]' }} flex items-center justify-between gap-2">
                <span>{{ $beforePhotoCount >= 1 ? '✓ Foto Sebelum' : 'Wajib: Sebelum' }}</span>
                <span>({{ $beforePhotoCount }})</span>
            </div>
            <div class="px-3 py-2 rounded-xl border {{ $afterPhotoCount >= 1 ? 'bg-[#DCFCE7]/70 border-[#86EFAC] text-[#15803D]' : 'bg-[#FEF7E6] border-[#C68B2C]/50 text-[#925E12]' }} flex items-center justify-between gap-2">
                <span>{{ $afterPhotoCount >= 1 ? '✓ Foto Sesudah' : 'Wajib: Sesudah' }}</span>
                <span>({{ $afterPhotoCount }})</span>
            </div>
        </div>

        <!-- Pratinjau Galeri Mini -->
        @if($order->photos->isNotEmpty())
            <div class="space-y-2 pt-1">
                <span class="text-xs font-bold text-[#374151] block uppercase tracking-wider">
                    Daftar Foto Bukti ({{ $order->photos->count() }}):
                </span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    @foreach($order->photos as $photo)
                        <div class="rounded-xl border border-[#D6D3C9] overflow-hidden bg-white flex flex-col justify-between">
                            <div class="relative cursor-pointer group bg-[#F6F5F0]" @click="openLightbox('{{ $photo->url }}', '{{ addslashes($photo->caption ?? '') }}')">
                                <img src="{{ $photo->url }}" alt="Bukti Servis" class="w-full h-36 sm:h-40 object-cover group-hover:opacity-90 transition-opacity">
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider shadow-xs {{ $photo->photo_type === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : ($photo->photo_type === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]') }}">
                                    {{ $photo->photo_type }}
                                </span>
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/65 text-white text-[11px] font-semibold">
                                    Ketuk Perbesar
                                </span>
                            </div>

                            <div class="p-3 text-sm space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-[#111827] font-semibold leading-snug">
                                        {{ $photo->caption ?: 'Tanpa keterangan' }}
                                    </p>
                                    <span class="text-xs text-[#374151] whitespace-nowrap">
                                        {{ $photo->created_at->translatedFormat('d M, H:i') }}
                                    </span>
                                </div>

                                @if(!$order->isWorkCompleted())
                                    <!-- Aksi CRUD: Edit & Hapus -->
                                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100">
                                        <button type="button"
                                                @click="openEditPhoto({{ $photo->id }}, '{{ $photo->photo_type }}', '{{ addslashes($photo->caption ?? '') }}')"
                                                class="min-h-[44px] px-3 py-1 rounded-lg border border-[#A8A29E] hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('technician.order.photo.destroy', $photo->id) }}" class="inline" data-confirm='{ "title": "Hapus Foto Bukti", "message": "Apakah Anda yakin ingin menghapus foto bukti servis ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }'>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[44px] px-3 py-1 rounded-lg border border-red-300 text-red-700 hover:bg-red-50 font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Required Photo Types Indicator -->
        @if(!$order->isWorkCompleted())
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-2">
                <span class="text-xs font-semibold text-gray-700 block uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded border border-gray-300 flex items-center justify-center text-[10px] font-bold text-gray-400">!</span>
                    Foto Wajib untuk Menyelesaikan Pekerjaan:
                </span>
                <div class="flex flex-wrap gap-2">
                    <span class="px-3 py-1.5 rounded-lg text-xs font-medium border-2 transition-all
                        {{ $order->hasSebelumPhoto() ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-amber-50 border-amber-200 text-amber-600 opacity-60' }}"
                        :class="{ 'opacity-100': {{ $order->hasSebelumPhoto() ? 'true' : 'false' }} }">
                        <span class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full {{ $order->hasSebelumPhoto() ? 'bg-amber-600' : 'bg-gray-300' }}"></span>
                            Sebelum Servis
                            @if($order->hasSebelumPhoto())
                                <span class="text-[10px] font-bold">&#10003;</span>
                            @endif
                        </span>
                    </span>
                    <span class="px-3 py-1.5 rounded-lg text-xs font-medium border-2 transition-all
                        {{ $order->hasSesudahPhoto() ? 'bg-green-50 border-green-300 text-green-800' : 'bg-green-50 border-green-200 text-green-600 opacity-60' }}"
                        :class="{ 'opacity-100': {{ $order->hasSesudahPhoto() ? 'true' : 'false' }} }">
                        <span class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full {{ $order->hasSesudahPhoto() ? 'bg-green-600' : 'bg-gray-300' }}"></span>
                            Sesudah Servis
                            @if($order->hasSesudahPhoto())
                                <span class="text-[10px] font-bold">&#10003;</span>
                            @endif
                        </span>
                    </span>
                    <span class="px-3 py-1.5 rounded-lg text-xs font-medium border-2 bg-blue-50 border-blue-200 text-blue-600 opacity-60">
                        <span class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span>
                            Sparepart (Opsional)
                        </span>
                    </span>
                </div>
            </div>
        @endif

        @if(!$order->isWorkCompleted())
            <form method="POST" action="{{ route('technician.order.photo', $order->id) }}" enctype="multipart/form-data" @submit="handleSubmitPhoto" class="space-y-3.5 pt-3 border-t border-[#E7E5DC]">
                @csrf

                <div>
                    <label class="block text-sm font-bold text-[#111827] mb-1.5">Kategori Foto:</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="min-h-[44px] flex items-center justify-center border rounded-xl p-2 text-center cursor-pointer text-sm transition-all"
                               :class="photoType === 'sebelum' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sebelum" x-model="photoType" class="sr-only">
                            <span>Sebelum</span>
                        </label>
                        <label class="min-h-[44px] flex items-center justify-center border rounded-xl p-2 text-center cursor-pointer text-sm transition-all"
                               :class="photoType === 'sesudah' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sesudah" x-model="photoType" class="sr-only">
                            <span>Sesudah</span>
                        </label>
                        <label class="min-h-[44px] flex items-center justify-center border rounded-xl p-2 text-center cursor-pointer text-sm transition-all"
                               :class="photoType === 'sparepart' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sparepart" x-model="photoType" class="sr-only">
                            <span>Sparepart</span>
                        </label>
                    </div>
                </div>

                <!-- Kotak Upload Garis Putus-Putus (Sesuai Panduan Section 5.2) -->
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 bg-gray-50 text-center hover:bg-gray-100 transition-colors">
                    <label for="cameraInput" class="block cursor-pointer">
                        <span class="block text-sm font-semibold text-gray-800">Ambil Foto Kamera</span>
                        <span class="block text-xs text-gray-500 mt-0.5">Sentuh untuk memanggil kamera atau galeri</span>
                        <input type="file"
                               id="cameraInput"
                               accept="image/*"
                               capture="environment"
                               @change="handleFileSelect"
                               class="sr-only">
                    </label>

                    <input type="file" name="photo" id="compressedPhotoInput" class="hidden">

                    <!-- Pratinjau Gambar yang Baru Dipilih -->
                    <div x-show="previewUrl" class="mt-3 p-3 bg-white border border-[#D6D3C9] rounded-xl space-y-2 text-left shadow-xs">
                        <div class="flex items-center justify-between text-xs sm:text-sm pb-2 border-b border-[#E7E5DC]">
                            <span class="font-bold text-[#111827]">Pratinjau Foto Terpilih:</span>
                            <button type="button" @click="clearSelectedPhoto" class="text-xs sm:text-sm text-red-700 hover:underline font-bold cursor-pointer">
                                Batal / Ganti
                            </button>
                        </div>
                        <div class="flex items-start gap-3">
                            <button type="button"
                                    @click="openLightbox(previewUrl, 'Pratinjau Foto Terpilih')"
                                    aria-label="Perbesar pratinjau foto terpilih"
                                    class="relative group shrink-0 rounded-xl overflow-hidden border border-[#164236]/40 hover:border-[#164236] cursor-pointer">
                                <img :src="previewUrl" alt="Foto Terpilih" class="w-20 h-20 sm:w-24 sm:h-24 object-cover block group-hover:opacity-90 transition-opacity">
                                <span class="absolute bottom-0 right-0 w-6 h-6 rounded-tl-lg bg-[#164236]/85 text-white flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                                    </svg>
                                </span>
                            </button>
                            <div class="space-y-1.5 text-xs sm:text-sm flex-1">
                                <span class="inline-block px-2 py-0.5 rounded font-bold uppercase text-xs"
                                      :class="photoType === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : (photoType === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]')"
                                      x-text="'Kategori: ' + photoType"></span>
                                <p class="text-[#374151] leading-relaxed" x-text="compressionStatus"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Keterangan Singkat -->
                <div>
                    <input type="text"
                           name="caption"
                           placeholder="Keterangan foto (contoh: AC Shaf Depan)"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-xs text-gray-900 outline-none focus:border-[#1E3E34] bg-white">
                </div>

                <button type="submit"
                        :disabled="!readyToUpload || isUploading"
                        class="btn-cta-sheen w-full min-h-[48px] py-2.5 px-4 bg-[#164236] hover:bg-[#103128] disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-sm sm:text-base rounded-xl transition-colors cursor-pointer">
                    <span x-text="isUploading ? 'Sedang Mengunggah...' : 'Unggah Foto Ini'"></span>
                </button>
            </form>
        @else
            <div class="p-3 bg-[#F6F5F0] border border-[#D6D3C9] rounded-xl text-xs sm:text-sm text-[#374151] flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#374151] shrink-0"></span>
                <span>Pekerjaan fisik telah selesai dan data foto bukti servis telah dikunci (arsip).</span>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 3: BIAYA TAMBAHAN SPAREPART / SUKU CADANG -->
    <!-- ========================================================================= -->
    @php
        $hasSpareparts = $order->spareparts->isNotEmpty() || $order->additional_amount > 0;
    @endphp
    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm space-y-4"
         x-data="{
             showAddForm: false,
             newItemName: '',
             newItemQty: 1,
             newItemPrice: 0,
             get newSubtotal() {
                 return (parseInt(this.newItemQty) || 0) * (parseFloat(this.newItemPrice) || 0);
             },
             formatRupiah(val) {
                 return new Intl.NumberFormat('id-ID').format(val);
             }
         }">
        <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-[#E7E5DC]">
            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider {{ $order->additional_amount > 0 ? 'text-[#15803D]' : 'text-[#925E12]' }}">
                    {{ $order->additional_amount > 0 ? '✓ Langkah 3' : 'Langkah 3' }}
                </span>
                <h2 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Tambahan Suku Cadang</h2>
                <span class="text-xs sm:text-sm text-[#374151]">Opsional, bisa lebih dari satu item</span>
            </div>

            @if(!$order->isWorkCompleted())
                <button type="button"
                        @click="showAddForm = !showAddForm"
                        class="text-xs font-semibold text-[#1E3E34] hover:underline cursor-pointer">
                    <span x-text="showAddForm ? 'Tutup Form' : '+ Tambah Suku Cadang'"></span>
                </button>
            @elseif($hasSpareparts)
                <button type="button"
                        x-show="!showAddForm"
                        @click="showAddForm = true"
                        class="min-h-[44px] px-3.5 py-1.5 rounded-xl border border-[#C68B2C] bg-[#FEF7E6] hover:bg-[#F7DF9C] text-[#164236] text-xs sm:text-sm font-bold transition-colors cursor-pointer whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah</span>
                </button>
            @else
                <span class="px-2.5 py-1 rounded text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                    Terkunci
                </span>
            @endif
        </div>

        <!-- DAFTAR SUKU CADANG YANG TELAH DITAMBAHKAN -->
        @if($order->spareparts->isNotEmpty())
            <div class="rounded-xl border border-[#D6D3C9] bg-white overflow-hidden text-sm sm:text-base">
                <div class="px-3.5 py-2.5 bg-[#EBF2EE] border-b border-[#D6D3C9] flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#164236]">Daftar Suku Cadang Tercatat</span>
                    <span class="px-2 py-0.5 rounded-md bg-[#164236] text-white text-xs font-bold whitespace-nowrap shrink-0">{{ $order->spareparts->count() }} Item</span>
                </div>

                <div class="divide-y divide-[#E7E5DC]">
                    @foreach($order->spareparts as $item)
                        <div class="px-3.5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="space-y-0.5">
                                <strong class="text-sm font-semibold text-gray-900 block">{{ $item->item_name }}</strong>
                                <span class="text-gray-500 text-xs">
                                    {{ $item->quantity }} unit &times; Rp {{ number_format($item->price, 0, ',', '.') }} =
                                    <span class="font-semibold text-gray-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </span>
                            </div>

                            @if(!$order->isWorkCompleted())
                                <div class="flex items-center gap-1.5 self-end sm:self-auto">
                                    <button type="button"
                                            @click="openEditSparepart({{ $item->id }}, '{{ addslashes($item->item_name) }}', {{ $item->quantity }}, {{ (int)$item->price }})"
                                            class="min-h-[44px] px-3 py-1 rounded-lg border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('technician.order.sparepart.item.destroy', $item->id) }}" data-confirm='{ "title": "Hapus Suku Cadang", "message": "Apakah Anda yakin ingin menghapus suku cadang {{ addslashes($item->item_name) }} ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }' class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="min-h-[44px] px-3 py-1 rounded-lg border border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if(!$order->isWorkCompleted())
                    <div class="flex items-center justify-between pt-1 text-xs">
                        <button type="button"
                                @click="showAddForm = true"
                                class="text-xs font-semibold text-[#1E3E34] hover:underline cursor-pointer">
                            + Tambah Suku Cadang Lainnya
                        </button>
                        <form method="POST" action="{{ route('technician.order.sparepart.destroy', $order->id) }}" data-confirm='{ "title": "Hapus Semua Suku Cadang", "message": "Apakah Anda yakin ingin menghapus seluruh catatan suku cadang tambahan ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }' class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 hover:underline cursor-pointer">
                                Hapus Semua Suku Cadang
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @elseif($order->additional_amount > 0)
            <div class="rounded-xl border border-[#D6D3C9] bg-white overflow-hidden text-sm">
                <div class="px-3.5 py-2.5 bg-[#EBF2EE] border-b border-[#D6D3C9] flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#164236]">Biaya Tambahan Tercatat</span>
                    <span class="text-[#164236] font-bold text-base whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</span>
                </div>
                <div class="p-3.5 space-y-2">
                    <p class="text-[#374151] leading-relaxed">{{ $order->additional_notes }}</p>

                @if(!$order->isWorkCompleted())
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-200">
                        <form method="POST" action="{{ route('technician.order.sparepart.destroy', $order->id) }}" data-confirm='{ "title": "Hapus Biaya Tambahan", "message": "Apakah Anda yakin ingin menghapus catatan biaya tambahan ini?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }' class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1.5 rounded-md border border-red-200 text-red-600 hover:bg-red-50 font-semibold text-xs transition-colors cursor-pointer">
                                Hapus Biaya
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        @if(!$order->isWorkCompleted())
            <div @if($hasSpareparts) x-show="showAddForm" x-cloak @endif class="p-3.5 sm:p-4 rounded-xl border border-dashed border-[#C68B2C] bg-[#FEF7E6]/45">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h3 class="text-xs sm:text-sm font-bold text-[#925E12] uppercase tracking-wider">
                        {{ $hasSpareparts ? '+ Tambah Suku Cadang Berikutnya:' : 'Catat Suku Cadang / Tindakan Tambahan:' }}
                    </h3>
                    @if($hasSpareparts)
                        <button type="button"
                                @click="showAddForm = false"
                                aria-label="Tutup form"
                                class="w-8 h-8 rounded-lg border border-[#C68B2C]/60 bg-white hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-[#925E12] inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>

                <form method="POST" action="{{ route('technician.order.sparepart', $order->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-[#111827] mb-1">
                            Nama Suku Cadang / Tindakan: <span class="text-red-600">*</span>
                        </label>
                        <input type="text"
                               name="item_name"
                               x-model="newItemName"
                               required
                               placeholder="Contoh: Kapasitor 35uF, Tambah Freon R32 1kg, Pipa AC"
                               class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-xs text-gray-900 outline-none focus:border-[#1E3E34] bg-white">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        <div>
                            <label class="block text-sm font-bold text-[#111827] mb-1">
                                Jumlah (Qty): <span class="text-red-600">*</span>
                            </label>
                            <input type="number"
                                   name="quantity"
                                   x-model="newItemQty"
                                   min="1"
                                   max="999"
                                   required
                                   class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#111827] mb-1">
                                Harga Satuan (Rp): <span class="text-red-600">*</span>
                            </label>
                            <input type="number"
                                   name="price"
                                   x-model="newItemPrice"
                                   step="1000"
                                   min="0"
                                   required
                                   placeholder="Contoh: 75000"
                                   class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 text-xs text-gray-900 outline-none focus:border-[#1E3E34] bg-white font-mono">
                        </div>
                    </div>

                    <div class="p-3 bg-white rounded-xl border border-[#C68B2C]/40 text-sm flex justify-between items-center text-[#925E12]">
                        <span class="font-semibold">Subtotal Item Ini:</span>
                        <span class="font-bold text-base whitespace-nowrap" x-text="'Rp ' + formatRupiah(newSubtotal)"></span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        @if($order->spareparts->isNotEmpty() || $order->additional_amount > 0)
                            <button type="button" @click="showAddForm = false" class="px-3.5 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 cursor-pointer">
                                Batal
                            </button>
                        @endif
                        <button type="submit"
                                class="px-4 py-2 bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-xs rounded-lg transition-colors cursor-pointer">
                            + Simpan Suku Cadang ke Daftar
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="p-3 bg-[#F6F5F0] border border-[#D6D3C9] rounded-xl text-xs sm:text-sm text-[#374151] flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#374151] shrink-0"></span>
                <span>Data suku cadang telah dikunci bersamaan dengan konfirmasi penyelesaian pekerjaan.</span>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 4: KONFIRMASI PEKERJAAN SELESAI -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 {{ $order->isWorkCompleted() ? 'border-t-[#15803D]' : 'border-t-[#164236]' }} p-4 sm:p-5 shadow-sm space-y-3.5"
         x-data="{ showConfirmCompleteModal: false }">
        <div class="pb-2.5 border-b border-[#E7E5DC]">
            <span class="block text-[11px] font-bold uppercase tracking-wider {{ $order->isWorkCompleted() ? 'text-[#15803D]' : 'text-[#164236]' }}">
                {{ $order->isWorkCompleted() ? '✓ Langkah 4' : 'Langkah 4' }}
            </span>
            <h2 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Selesaikan Pekerjaan Fisik</h2>
            <span class="text-xs sm:text-sm text-[#374151]">Konfirmasi bahwa pekerjaan servis AC telah rampung</span>
        </div>

        <!-- Rincian Biaya Akhir -->
        <div class="bg-[#FAF9F6] rounded-xl p-3.5 border border-[#D6D3C9] text-sm space-y-2">
            <div class="flex justify-between gap-2 text-[#374151]">
                <span>Biaya Servis Dasar ({{ $order->ac_count }} Unit):</span>
                <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
            </div>
            @if($order->additional_amount > 0)
                <div class="flex justify-between gap-2 text-[#374151]">
                    <span>Tambahan Sparepart:</span>
                    <strong class="text-[#111827] whitespace-nowrap">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                </div>
            @endif
            <div class="pt-2.5 border-t border-[#D6D3C9] flex justify-between items-center gap-2 font-bold text-sm sm:text-base text-[#111827]">
                <span>Total Tagihan Servis:</span>
                <span class="text-lg sm:text-xl text-[#164236] whitespace-nowrap">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</span>
            </div>
        </div>

        @if(!$order->isWorkCompleted())
            @php
                $hasSebelum = $order->hasSebelumPhoto();
                $hasSesudah = $order->hasSesudahPhoto();
                $canComplete = $hasSebelum && $hasSesudah && $order->status === 'dikerjakan';
            @endphp

            @if(!$hasSebelum || !$hasSesudah)
                <div class="p-3 rounded-lg bg-[#FFEDD5] border border-[#FDBA74] text-[#C2410C] text-xs font-medium space-y-1">
                    <span class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-[#C2410C] flex items-center justify-center text-white text-[10px] font-bold">!</span>
                        <span>Tombol selesai terkunci. Wajib mengunggah:</span>
                    </span>
                    @if(!$hasSebelum)
                        <span class="ml-5 flex items-center gap-1 text-[#C2410C]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FDBA74]"></span>
                            Foto "Sebelum" (sebelum servis) - BELUM ADA
                        </span>
                    @endif
                    @if(!$hasSesudah)
                        <span class="ml-5 flex items-center gap-1 text-[#C2410C]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FDBA74]"></span>
                            Foto "Sesudah" (sesudah servis) - BELUM ADA
                        </span>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('technician.order.complete', $order->id) }}" data-confirm='{ "title": "Selesaikan Pekerjaan", "message": "Apakah Anda yakin seluruh pengerjaan servis AC di lokasi masjid telah selesai dikerjakan? Data pengerjaan akan terkunci setelah ini.", "confirmLabel": "Ya, selesaikan", "cancelLabel": "Batal" }' class="inline">
                @csrf
                <button type="submit"
                        @if($order->photos->isEmpty() || $order->status !== 'dikerjakan') disabled @endif
                        class="w-full min-h-[48px] py-3.5 px-6 bg-[#1E3E34] hover:bg-[#142B24] disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold text-sm rounded-lg shadow-xs transition-colors flex items-center justify-center cursor-pointer">
                    Konfirmasi Pekerjaan Servis Selesai & Kunci Data
                </button>
            </form>
        @else
            <div class="p-4 sm:p-5 rounded-xl bg-[#DCFCE7] border border-[#86EFAC] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-[#15803D] text-base flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#15803D] shrink-0"></span>
                        Pekerjaan Selesai &amp; Data Terkunci
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#15803D] text-white shrink-0">TERKUNCI</span>
                </div>
                <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                    Foto bukti dan rincian biaya sudah dikunci permanen (data unit AC masjid tetap bisa dikelola). Lanjutkan ke halaman pelaporan pembayaran untuk mengirim bukti ke Admin.
                </p>
                <a href="{{ route('technician.order.payment', $order->id) }}"
                   class="w-full min-h-[48px] py-3.5 px-6 bg-[#1E3E34] hover:bg-[#142B24] text-white font-semibold text-sm rounded-lg shadow-xs transition-colors flex items-center justify-center text-decoration-none cursor-pointer">
                    Buka Halaman Pelaporan Bukti Pembayaran &rarr;
                </a>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT KETERANGAN & KATEGORI FOTO -->
    <!-- ========================================================================= -->
    <div x-show="showEditPhotoModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showEditPhotoModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Foto Bukti Servis</h3>
                <button type="button" @click="showEditPhotoModal = false" aria-label="Tutup modal edit foto" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="'/teknisi/order/foto/' + editPhotoId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Kategori Foto:</label>
                    <select name="photo_type" x-model="editPhotoType" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                        <option value="sebelum">Sebelum Servis</option>
                        <option value="sesudah">Sesudah Servis</option>
                        <option value="sparepart">Sparepart / Komponen</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Keterangan Foto:</label>
                    <input type="text" name="caption" x-model="editPhotoCaption" placeholder="Contoh: AC Shaf Depan Kanan" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Ganti File Gambar (Opsional):</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm text-[#374151] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-2 file:border-[#A8A29E] file:text-sm file:font-bold file:bg-[#F6F5F0] file:text-[#111827] hover:file:bg-[#EBF2EE]">
                    <span class="text-sm text-[#374151] block">Pilih file baru jika ingin mengganti foto yang sudah ada.</span>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showEditPhotoModal = false" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL LIGHTBOX / PRATINJAU BESAR FOTO -->
    <!-- ========================================================================= -->
    <div x-show="activeLightboxUrl" x-cloak class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-3 sm:p-4" @click.self="activeLightboxUrl = ''">
        <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-2xl w-full overflow-hidden shadow-2xl">
            <div class="p-3.5 bg-[#FAF9F6] border-b border-[#E7E5DC] flex items-center justify-between gap-2">
                <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Foto Bukti Servis'"></span>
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

    <!-- ========================================================================= -->
    <!-- MODAL EDIT SUKU CADANG / SPAREPART -->
    <!-- ========================================================================= -->
    <div x-show="showEditSparepartModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showEditSparepartModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Suku Cadang</h3>
                <button type="button" @click="showEditSparepartModal = false" aria-label="Tutup modal edit suku cadang" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="'/teknisi/order/sparepart/' + editSparepartId" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Suku Cadang / Tindakan: <span class="text-red-600">*</span></label>
                    <input type="text" name="item_name" x-model="editSparepartName" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Jumlah (Qty): <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" x-model="editSparepartQty" min="1" max="999" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Harga Satuan (Rp): <span class="text-red-600">*</span></label>
                        <input type="number" name="price" x-model="editSparepartPrice" step="1000" min="0" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="p-3 bg-[#EBF2EE] rounded-xl border border-[#164236]/25 text-sm sm:text-base flex justify-between items-center text-[#164236]">
                    <span class="font-semibold">Subtotal Item:</span>
                    <span class="font-bold text-base sm:text-lg" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((parseInt(editSparepartQty) || 0) * (parseFloat(editSparepartPrice) || 0))"></span>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showEditSparepartModal = false" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL TAMBAH UNIT AC OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showAddAcModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showAddAcModal = false" class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
                <h3 class="text-lg font-bold text-[#111827]">Catat Unit AC Baru</h3>
                <button type="button" @click="showAddAcModal = false" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('technician.order.ac.store', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Nama Ruangan / Posisi AC <span class="text-red-600">*</span></label>
                    <input type="text" name="room_name" required placeholder="Contoh: Shaf Depan, Ruang Imam" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Tipe / Kapasitas PK <span class="text-red-600">*</span></label>
                        <select name="ac_type" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                            @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected($value === '1 PK')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Jumlah Unit <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" min="1" max="999" value="1" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Merk AC <span class="text-[#6B7280] font-normal">(Opsional)</span></label>
                    <input type="text" name="brand" placeholder="Contoh: Daikin, Panasonic, Sharp" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                    <button type="button" @click="showAddAcModal = false" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                        Simpan Unit AC
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT UNIT AC OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showEditAcModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showEditAcModal = false" class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Data Unit AC</h3>
                <button type="button" @click="showEditAcModal = false" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="'/teknisi/order/{{ $order->id }}/ac/' + editAcId" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Nama Ruangan / Posisi AC <span class="text-red-600">*</span></label>
                    <input type="text" name="room_name" x-model="editAcRoom" required placeholder="Contoh: Shaf Depan, Ruang Imam" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Tipe / Kapasitas PK <span class="text-red-600">*</span></label>
                        <select name="ac_type" x-model="editAcType" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                            @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Jumlah Unit <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" x-model="editAcQty" min="1" max="999" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Merk AC <span class="text-[#6B7280] font-normal">(Opsional)</span></label>
                    <input type="text" name="brand" x-model="editAcBrand" placeholder="Contoh: Daikin, Panasonic, Sharp" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                    <button type="button" @click="showEditAcModal = false" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL TAMBAH ITEM LAYANAN OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showAddServiceItemModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showAddServiceItemModal = false" class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
                <h3 class="text-lg font-bold text-[#111827]">Tambah Item Layanan</h3>
                <button type="button" @click="showAddServiceItemModal = false" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('technician.order.service-item.store', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Nama Ruangan / Area <span class="text-[#6B7280] font-normal">(Opsional)</span></label>
                    <input type="text" name="room_name" x-model="addServiceItemRoom" placeholder="Contoh: Ruang Imam, Lantai 1 Makmum" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Kapasitas PK <span class="text-red-600">*</span></label>
                        <select name="ac_type" x-model="addServiceItemType" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                            @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Jumlah Unit <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" x-model.number="addServiceItemQty" min="1" max="50" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Kategori Layanan <span class="text-red-600">*</span></label>
                    <select name="service_category" x-model="addServiceItemCategory" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                        @foreach(\App\Services\AcPricingService::getCategories() as $categoryKey => $categoryMeta)
                            <option value="{{ $categoryKey }}">{{ $categoryMeta['name'] ?? $categoryKey }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] p-3 flex items-center justify-between gap-3">
                    <div class="text-xs text-[#374151]">
                        <span>Tarif Resmi per Unit</span>
                        <span class="block font-bold text-[#111827]" x-text="formatRupiah(getServiceRate(addServiceItemCategory, addServiceItemType))"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-[#374151] block">Estimasi Subtotal</span>
                        <span class="text-sm font-bold text-[#164236]" x-text="formatRupiah(getServiceRate(addServiceItemCategory, addServiceItemType) * Math.max(1, addServiceItemQty || 1))"></span>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                    <button type="button" @click="showAddServiceItemModal = false" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                        Simpan Item Layanan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL SESUAIKAN ITEM LAYANAN OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showEditServiceItemModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
        <div @click.away="showEditServiceItemModal = false" class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
                <h3 class="text-lg font-bold text-[#111827]">Sesuaikan Item Layanan</h3>
                <button type="button" @click="showEditServiceItemModal = false" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="'/teknisi/order/service-item/' + editServiceItemId" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Nama Ruangan / Area <span class="text-[#6B7280] font-normal">(Opsional)</span></label>
                    <input type="text" name="room_name" x-model="editServiceItemRoom" placeholder="Contoh: Ruang Imam, Lantai 1 Makmum" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Kapasitas PK <span class="text-red-600">*</span></label>
                        <select name="ac_type" x-model="editServiceItemType" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                            @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-bold text-[#111827]">Jumlah Unit <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" x-model.number="editServiceItemQty" min="1" max="50" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-bold text-[#111827]">Kategori Layanan <span class="text-red-600">*</span></label>
                    <select name="service_category" x-model="editServiceItemCategory" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                        @foreach(\App\Services\AcPricingService::getCategories() as $categoryKey => $categoryMeta)
                            <option value="{{ $categoryKey }}">{{ $categoryMeta['name'] ?? $categoryKey }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] p-3 flex items-center justify-between gap-3">
                    <div class="text-xs text-[#374151]">
                        <span>Tarif Resmi per Unit</span>
                        <span class="block font-bold text-[#111827]" x-text="formatRupiah(getServiceRate(editServiceItemCategory, editServiceItemType))"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-[#374151] block">Subtotal Baru</span>
                        <span class="text-sm font-bold text-[#164236]" x-text="formatRupiah(getServiceRate(editServiceItemCategory, editServiceItemType) * Math.max(1, editServiceItemQty || 1))"></span>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                    <button type="button" @click="showEditServiceItemModal = false" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- Script Kompresi & Pratinjau Foto di Browser (Client-side HTML5 Canvas) -->
<script>
@php
    $servicePricingMatrix = [];
    foreach (array_keys(\App\Services\AcPricingService::getCategories()) as $category) {
        foreach (array_keys(\App\Models\AcUnit::CAPACITY_OPTIONS) as $pk) {
            $servicePricingMatrix[$category][$pk] = \App\Services\AcPricingService::getRate($category, $pk);
        }
    }
@endphp

function technicianWork() {
    return {
        servicePricingMatrix: @json($servicePricingMatrix),
        showAddServiceItemModal: false,
        addServiceItemRoom: '',
        addServiceItemType: '1 PK',
        addServiceItemCategory: 'Cuci Rutin',
        addServiceItemQty: 1,
        showEditServiceItemModal: false,
        editServiceItemId: null,
        editServiceItemRoom: '',
        editServiceItemType: '1 PK',
        editServiceItemCategory: 'Cuci Rutin',
        editServiceItemQty: 1,
        openAddServiceItem() {
            this.addServiceItemRoom = '';
            this.addServiceItemType = '1 PK';
            this.addServiceItemCategory = 'Cuci Rutin';
            this.addServiceItemQty = 1;
            this.showAddServiceItemModal = true;
        },
        openEditServiceItem(id, room, type, category, qty) {
            const validAcTypes = @json(array_keys(\App\Models\AcUnit::CAPACITY_OPTIONS));
            const rangeDefaults = { '< 1 PK': '0.5 PK', '1 - 5 PK': '1 PK', '> 5 PK': '5 PK' };
            this.editServiceItemId = id;
            this.editServiceItemRoom = room || '';
            this.editServiceItemType = validAcTypes.includes(type) ? type : (rangeDefaults[type] || '1 PK');
            this.editServiceItemCategory = category || 'Cuci Rutin';
            this.editServiceItemQty = Math.max(1, parseInt(qty, 10) || 1);
            this.showEditServiceItemModal = true;
        },
        getServiceRate(category, acType) {
            const catRates = this.servicePricingMatrix[category] || {};
            return Number(catRates[acType] || 0);
        },
        formatRupiah(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },
        showAddAcModal: false,
        showEditAcModal: false,
        editAcId: null,
        editAcRoom: '',
        editAcType: '1 PK',
        editAcBrand: '',
        editAcQty: 1,

        openEditAc(id, room, type, brand, qty) {
            const validAcTypes = @json(array_keys(\App\Models\AcUnit::CAPACITY_OPTIONS));
            this.editAcId = id;
            this.editAcRoom = room;
            this.editAcType = validAcTypes.includes(type) ? type : '1 PK';
            this.editAcBrand = brand;
            this.editAcQty = qty;
            this.showEditAcModal = true;
        },
        photoType: 'sebelum',
        readyToUpload: false,
        isUploading: false,
        compressionStatus: '',
        compressedFile: null,
        previewUrl: '',
        activeLightboxUrl: '',
        lightboxCaption: '',
        showEditPhotoModal: false,
        editPhotoId: null,
        editPhotoType: 'sebelum',
        editPhotoCaption: '',
        showEditSparepartModal: false,
        editSparepartId: null,
        editSparepartName: '',
        editSparepartQty: 1,
        editSparepartPrice: 0,
        paymentProofPreview: '{{ $order->payment_proof ? asset("storage/" . $order->payment_proof) : "" }}',
        paymentMethod: '{{ $order->payment_method ?? "transfer" }}',
        showPaymentProofForm: {{ $order->payment_proof ? 'false' : 'true' }},

        handlePaymentProofChange(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.paymentProofPreview = URL.createObjectURL(file);
        },

        clearPaymentProof() {
            this.paymentProofPreview = '';
            const input = document.getElementById('paymentProofInput');
            if (input) input.value = '';
        },

        openEditSparepart(id, name, qty, price) {
            this.editSparepartId = id;
            this.editSparepartName = name;
            this.editSparepartQty = qty;
            this.editSparepartPrice = price;
            this.showEditSparepartModal = true;
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            this.compressionStatus = 'Mengompres foto di HP...';
            this.readyToUpload = false;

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

                        this.compressedFile = new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });

                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(this.compressedFile);
                        document.getElementById('compressedPhotoInput').files = dataTransfer.files;

                        this.previewUrl = URL.createObjectURL(blob);
                        this.compressionStatus = `Foto siap! Ukuran disusutkan dari ${originalSizeMb} MB menjadi ${compressedSizeKb} KB (Hemat kuota).`;
                        this.readyToUpload = true;
                    }, 'image/jpeg', 0.75);
                };
            };
        },

        clearSelectedPhoto() {
            this.previewUrl = '';
            this.compressionStatus = '';
            this.readyToUpload = false;
            this.compressedFile = null;
            const camInput = document.getElementById('cameraInput');
            if (camInput) camInput.value = '';
            const compInput = document.getElementById('compressedPhotoInput');
            if (compInput) compInput.value = '';
        },

        openLightbox(url, caption) {
            this.activeLightboxUrl = url;
            this.lightboxCaption = caption;
        },

        openEditPhoto(id, type, caption) {
            this.editPhotoId = id;
            this.editPhotoType = type;
            this.editPhotoCaption = caption;
            this.showEditPhotoModal = true;
        },

        handleSubmitPhoto() {
            this.isUploading = true;
        }
    };
}
</script>
@endsection
