@extends('layouts.app', ['title' => 'Lembar Kerja Servis - ' . $order->masjid->name])

@section('content')
<div class="max-w-xl mx-auto space-y-5 py-2" x-data="technicianWork()">

    <!-- Tombol Kembali -->
    <div>
        <a href="{{ route('technician.dashboard') }}" class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] inline-flex items-center text-sm font-bold text-[#164236] transition-colors text-decoration-none">
            &larr; Kembali ke Daftar Tugas
        </a>
    </div>

    <!-- Banner Terkunci jika Pekerjaan Fisik Telah Selesai -->
    @if($order->isWorkCompleted())
        <div class="p-5 rounded-2xl bg-[#DCFCE7] border-2 border-[#86EFAC] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-[#15803D] text-base flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-[#15803D]"></span>
                    Pekerjaan Selesai &amp; Data Terkunci
                </span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#15803D] text-white shrink-0">TERKUNCI</span>
            </div>
            <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                Pekerjaan servis di lokasi masjid telah dikonfirmasi selesai. Data foto dan rincian biaya sudah dikunci dan tidak dapat diubah lagi.
            </p>
            <div class="pt-1">
                <a href="{{ route('technician.order.payment', $order->id) }}"
                   class="min-h-[50px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base transition-colors text-decoration-none">
                    Buka Halaman Pelaporan Bukti Pembayaran &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- KARTU FOKUS UTAMA MASJID -->
    <div class="bg-white rounded-2xl border-2 border-[#164236] p-5 shadow-sm space-y-4">
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <div>
                <span class="text-sm font-mono font-bold text-[#374151] block">{{ $order->order_number }}</span>
                <h1 class="text-2xl font-bold text-[#111827] mt-0.5 leading-snug">{{ $order->masjid->name }}</h1>
            </div>
            <span class="px-3 py-1.5 rounded-lg text-xs sm:text-sm font-bold shrink-0
                {{ $order->status === 'dikerjakan' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]' }}">
                {{ $order->statusLabel() }}
            </span>
        </div>

        <p class="text-sm sm:text-base text-[#374151] leading-relaxed">{{ $order->masjid->address }}</p>

        <div class="p-3.5 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-sm sm:text-base">
            <div>
                <span class="block text-xs font-bold uppercase text-[#374151]">Pengurus:</span>
                <strong class="text-[#111827]">{{ $order->masjid->pic_name }} ({{ $order->masjid->pic_phone }})</strong>
            </div>
            <div>
                <span class="block text-xs font-bold uppercase text-[#374151]">Ringkasan Keluhan:</span>
                <strong class="text-[#111827]">{{ $order->dkm_complaint }} ({{ $order->ac_count }} Unit)</strong>
            </div>
            <div class="sm:col-span-2 pt-1.5 border-t border-[#D6D3C9]/70">
                <span class="block text-xs font-bold uppercase text-[#374151]">Jadwal Kunjungan:</span>
                <strong class="text-[#111827]">
                    @if($order->service_date)
                        {{ $order->service_date->locale('id')->translatedFormat('l, d F Y') }} &bull;
                    @endif
                    {{ $order->service_time ?? 'Fleksibel' }}
                </strong>
            </div>
        </div>

        @if($order->serviceItems->isNotEmpty())
            <div class="space-y-2">
                <span class="text-sm font-bold text-[#111827] uppercase tracking-wider block">
                    Daftar AC yang Diservis ({{ $order->serviceItems->sum('quantity') }} Unit):
                </span>
                <div class="space-y-2">
                    @foreach($order->serviceItems as $sItem)
                        <div class="flex items-center justify-between gap-2 text-sm sm:text-base bg-[#EBF2EE] px-3.5 py-2.5 rounded-xl border border-[#164236]/20">
                            <div>
                                <strong class="text-[#111827]">{{ $sItem->quantity }}x {{ $sItem->ac_type }}</strong>
                                <span class="text-[#374151]">&bull; {{ $sItem->service_category }}</span>
                                @if($sItem->room_name)
                                    <span class="text-[#374151]">({{ $sItem->room_name }})</span>
                                @endif
                            </div>
                            <span class="font-bold text-[#164236] shrink-0">Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Dua Tombol Navigasi Cepat (52px) -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
               class="min-h-[52px] px-3 py-2.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors text-decoration-none">
                <svg class="w-5 h-5 text-[#164236] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"></path>
                    <circle cx="12" cy="11" r="2.5"></circle>
                </svg>
                <span>Buka Google Maps</span>
            </a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
               class="min-h-[52px] px-3 py-2.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors text-decoration-none">
                <svg class="w-5 h-5 text-[#164236] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 16.92v3a2 2 0 01-2.18 2 19.8 19.8 0 01-8.63-3.07 19.5 19.5 0 01-6-6A19.8 19.8 0 012.12 4.18 2 2 0 014.11 2h3a2 2 0 012 1.72c.12.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0122 16.92z"></path>
                </svg>
                <span>Chat WhatsApp DKM</span>
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- DAFTAR AC DI MASJID INI (HANYA UNTUK MASJID YANG DITUGASKAN KE TEKNISI) -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4" x-data="{ openAcSection: false }">
        <div class="flex items-center justify-between gap-2 cursor-pointer" @click="openAcSection = !openAcSection">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-[#EBF2EE] text-[#164236] flex items-center justify-center font-bold text-sm border border-[#164236]/20 shrink-0">
                    AC
                </span>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-[#111827]">Daftar AC di Masjid Ini</h2>
                    <span class="text-sm text-[#374151]">
                        Total: {{ $order->masjid->acUnits->sum('quantity') ?: $order->masjid->acUnits->count() }} Unit Terpasang
                    </span>
                </div>
            </div>
            <button type="button" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-[#164236]/30 bg-[#EBF2EE] text-sm font-bold text-[#164236] cursor-pointer shrink-0">
                <span x-text="openAcSection ? 'Tutup Daftar' : 'Kelola Unit AC &rarr;'"></span>
            </button>
        </div>

        <div x-show="openAcSection" x-cloak class="space-y-4 pt-3 border-t border-[#D6D3C9]">
            @if($order->masjid->acUnits->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    @foreach($order->masjid->acUnits as $unit)
                        <div class="p-4 rounded-xl border border-[#D6D3C9] bg-[#F6F5F0] space-y-2.5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <strong class="text-[#111827] text-base block">{{ $unit->room_name }}</strong>
                                    <span class="px-2.5 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236] font-bold text-xs border border-[#164236]/20 shrink-0">
                                        {{ $unit->quantity ?? 1 }} Unit
                                    </span>
                                </div>
                                <div class="text-[#374151] text-sm mt-1">
                                    <span>Tipe/PK: <strong class="text-[#111827]">{{ $unit->ac_type }}</strong></span>
                                    @if($unit->brand)
                                        <span class="block">Merk: {{ $unit->brand }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#D6D3C9]">
                                <button type="button"
                                        @click="openEditAc({{ $unit->id }}, '{{ addslashes($unit->room_name) }}', '{{ addslashes($unit->ac_type) }}', '{{ addslashes($unit->brand ?? '') }}', {{ $unit->quantity ?? 1 }})"
                                        class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('technician.order.ac.destroy', ['id' => $order->id, 'unit_id' => $unit->id]) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus unit AC di {{ addslashes($unit->room_name) }} ini?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-sm cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-xl bg-[#F6F5F0] border-2 border-dashed border-[#D6D3C9] text-center text-sm text-[#374151]">
                    Belum ada data unit AC yang dicatat untuk masjid ini. Silakan catat unit AC di bawah.
                </div>
            @endif

            <button type="button"
                    @click="showAddAcModal = true"
                    class="w-full min-h-[50px] py-3 px-4 bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-1.5">
                <span>+ Catat / Tambah Unit AC Masjid Ini</span>
            </button>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 1: KEDATANGAN DI LOKASI -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-3.5">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-full {{ $order->status === 'dikerjakan' || $order->isWorkCompleted() ? 'bg-[#15803D] text-white' : 'bg-[#164236] text-white' }} flex items-center justify-center font-bold text-sm shrink-0">
                @if($order->status === 'dikerjakan' || $order->isWorkCompleted())
                    &#10003;
                @else
                    1
                @endif
            </span>
            <h2 class="text-lg font-bold text-[#111827]">1. Kedatangan di Lokasi</h2>
        </div>

        @if($order->status === 'dijadwalkan')
            <p class="text-sm sm:text-base text-[#374151] leading-relaxed">
                Tekan tombol di bawah saat Anda telah tiba di masjid untuk menandai bahwa pekerjaan servis dimulai.
            </p>
            <form method="POST" action="{{ route('technician.order.start', $order->id) }}">
                @csrf
                <button type="submit"
                        class="w-full min-h-[54px] py-3.5 px-5 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl shadow-xs flex items-center justify-center cursor-pointer transition-colors">
                    Saya Sudah Tiba &amp; Mulai Bekerja
                </button>
            </form>
        @else
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-[#DCFCE7] border-2 border-[#86EFAC] text-sm sm:text-base">
                <span class="text-[#15803D] font-bold">
                    Status: Pekerjaan sedang berlangsung di lokasi masjid.
                </span>
                @if($order->status === 'dikerjakan')
                    <form method="POST" action="{{ route('technician.order.revert', $order->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan status tiba dan mengembalikannya ke status dijadwalkan?');" class="inline">
                        @csrf
                        <button type="submit" class="min-h-[42px] px-3.5 py-2 rounded-xl border-2 border-red-300 bg-white hover:bg-red-50 text-red-700 font-bold text-sm transition-colors cursor-pointer whitespace-nowrap self-start sm:self-auto">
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
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-full {{ $order->photos->isNotEmpty() ? 'bg-[#15803D] text-white' : 'bg-[#164236] text-white' }} flex items-center justify-center font-bold text-sm shrink-0">
                    @if($order->photos->isNotEmpty())
                        &#10003;
                    @else
                        2
                    @endif
                </span>
                <div>
                    <h2 class="text-lg font-bold text-[#111827]">2. Foto Bukti Servis</h2>
                    <span class="text-sm text-[#374151]">Wajib minimal 1 foto fisik</span>
                </div>
            </div>
            <span class="text-xs sm:text-sm font-bold px-3 py-1 rounded-lg shrink-0 {{ $order->photos->isNotEmpty() ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]' }}">
                {{ $order->photos->count() }} Foto Diunggah
            </span>
        </div>

        <!-- Pratinjau Galeri Mini -->
        @if($order->photos->isNotEmpty())
            <div class="space-y-2.5 pt-1">
                <span class="text-sm font-bold text-[#111827] block uppercase tracking-wider">
                    Daftar Foto Bukti ({{ $order->photos->count() }}):
                </span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($order->photos as $photo)
                        <div class="rounded-xl border-2 border-[#D6D3C9] overflow-hidden bg-white shadow-xs flex flex-col justify-between">
                            <div class="relative cursor-pointer group bg-[#F6F5F0]" @click="openLightbox('{{ $photo->url }}', '{{ addslashes($photo->caption ?? '') }}')">
                                <img src="{{ $photo->url }}" alt="Bukti Servis" class="w-full h-40 object-cover group-hover:opacity-90 transition-opacity">
                                <span class="absolute top-2 left-2 px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider shadow-sm {{ $photo->photo_type === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : ($photo->photo_type === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]') }}">
                                    {{ $photo->photo_type }}
                                </span>
                                <span class="absolute bottom-2 right-2 px-2.5 py-1 rounded-md bg-black/70 text-white text-xs font-semibold">
                                    Ketuk Perbesar
                                </span>
                            </div>

                            <div class="p-3.5 text-sm space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-[#111827] font-semibold leading-snug">
                                        {{ $photo->caption ?: 'Tanpa keterangan' }}
                                    </p>
                                    <span class="text-xs text-[#374151] whitespace-nowrap">
                                        {{ $photo->created_at->translatedFormat('d M, H:i') }}
                                    </span>
                                </div>

                                @if(!$order->isWorkCompleted())
                                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#D6D3C9]">
                                        <button type="button"
                                                @click="openEditPhoto({{ $photo->id }}, '{{ $photo->photo_type }}', '{{ addslashes($photo->caption ?? '') }}')"
                                                class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-[#A8A29E] hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('technician.order.photo.destroy', $photo->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus foto bukti servis ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-red-300 text-red-700 hover:bg-red-50 font-bold text-sm transition-colors cursor-pointer">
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

        @if(!$order->isWorkCompleted())
            <form method="POST" action="{{ route('technician.order.photo', $order->id) }}" enctype="multipart/form-data" @submit="handleSubmitPhoto" class="space-y-4 pt-3 border-t border-[#D6D3C9]">
                @csrf

                <div>
                    <label class="block text-sm sm:text-base font-bold text-[#111827] mb-2">Kategori Foto:</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="min-h-[48px] flex items-center justify-center border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base transition-all"
                               :class="photoType === 'sebelum' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sebelum" x-model="photoType" class="sr-only">
                            <span>Sebelum</span>
                        </label>
                        <label class="min-h-[48px] flex items-center justify-center border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base transition-all"
                               :class="photoType === 'sesudah' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sesudah" x-model="photoType" class="sr-only">
                            <span>Sesudah</span>
                        </label>
                        <label class="min-h-[48px] flex items-center justify-center border-2 rounded-xl p-2.5 text-center cursor-pointer text-sm sm:text-base transition-all"
                               :class="photoType === 'sparepart' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold' : 'border-[#D6D3C9] text-[#111827] bg-white font-semibold'">
                            <input type="radio" name="photo_type" value="sparepart" x-model="photoType" class="sr-only">
                            <span>Sparepart</span>
                        </label>
                    </div>
                </div>

                <!-- Kotak Upload Garis Putus-Putus -->
                <div class="border-2 border-dashed border-[#164236] rounded-xl p-5 bg-[#EBF2EE] text-center hover:bg-[#EBF2EE]/80 transition-colors">
                    <label for="cameraInput" class="block cursor-pointer space-y-1.5">
                        <div class="mx-auto w-11 h-11 rounded-full bg-[#164236] text-white flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                        </div>
                        <span class="block text-base font-bold text-[#164236]">Ambil Foto Kamera</span>
                        <span class="block text-sm text-[#374151]">Sentuh untuk memanggil kamera atau galeri</span>
                        <input type="file"
                               id="cameraInput"
                               accept="image/*"
                               capture="environment"
                               @change="handleFileSelect"
                               class="sr-only">
                    </label>

                    <input type="file" name="photo" id="compressedPhotoInput" class="hidden">

                    <!-- Pratinjau Gambar yang Baru Dipilih -->
                    <div x-show="previewUrl" class="mt-4 p-3.5 bg-white border-2 border-[#D6D3C9] rounded-xl space-y-2 text-left shadow-xs">
                        <div class="flex items-center justify-between text-sm pb-2 border-b border-[#D6D3C9]">
                            <span class="font-bold text-[#111827]">Pratinjau Foto Terpilih:</span>
                            <button type="button" @click="clearSelectedPhoto" class="text-sm text-red-700 hover:underline font-bold cursor-pointer">
                                Batal / Ganti
                            </button>
                        </div>
                        <div class="flex items-start gap-3">
                            <img :src="previewUrl" alt="Foto Terpilih" class="w-24 h-24 sm:w-28 sm:h-28 object-cover rounded-xl border border-[#D6D3C9] shadow-xs">
                            <div class="space-y-1.5 text-sm flex-1">
                                <span class="inline-block px-2.5 py-0.5 rounded font-bold uppercase text-xs"
                                      :class="photoType === 'sebelum' ? 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]' : (photoType === 'sesudah' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]')"
                                      x-text="'Kategori: ' + photoType"></span>
                                <p class="text-[#374151] text-sm leading-relaxed" x-text="compressionStatus"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Keterangan Singkat -->
                <div>
                    <input type="text"
                           name="caption"
                           placeholder="Keterangan foto (contoh: AC Shaf Depan)"
                           class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                </div>

                <button type="submit"
                        :disabled="!readyToUpload || isUploading"
                        class="w-full min-h-[52px] py-3 px-4 bg-[#164236] hover:bg-[#103128] disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-base rounded-xl transition-colors cursor-pointer">
                    <span x-text="isUploading ? 'Sedang Mengunggah...' : 'Unggah Foto Ini'"></span>
                </button>
            </form>
        @else
            <div class="p-3.5 bg-[#F6F5F0] border border-[#D6D3C9] rounded-xl text-sm text-[#374151] flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#374151] shrink-0"></span>
                <span>Pekerjaan fisik telah selesai dan data foto bukti servis telah dikunci (arsip).</span>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 3: BIAYA TAMBAHAN SPAREPART / SUKU CADANG -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4"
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
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-full {{ $order->additional_amount > 0 ? 'bg-[#15803D] text-white' : 'bg-[#F6F5F0] border-2 border-[#A8A29E] text-[#111827]' }} flex items-center justify-center font-bold text-sm shrink-0">
                    3
                </span>
                <div>
                    <h2 class="text-lg font-bold text-[#111827]">3. Tambahan Suku Cadang</h2>
                    <span class="text-sm text-[#374151]">Opsional, bisa lebih dari satu item</span>
                </div>
            </div>

            @if(!$order->isWorkCompleted())
                <button type="button"
                        @click="showAddForm = !showAddForm"
                        class="min-h-[40px] px-3 py-1.5 rounded-lg border border-[#164236]/30 bg-[#EBF2EE] text-sm font-bold text-[#164236] cursor-pointer shrink-0">
                    <span x-text="showAddForm ? 'Tutup Form' : '+ Tambah'"></span>
                </button>
            @else
                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-[#F6F5F0] text-[#374151] border border-[#D6D3C9]">
                    Terkunci
                </span>
            @endif
        </div>

        <!-- DAFTAR SUKU CADANG YANG TELAH DITAMBAHKAN -->
        @if($order->spareparts->isNotEmpty())
            <div class="space-y-2.5">
                <span class="text-sm font-bold text-[#111827] uppercase tracking-wider block">
                    Daftar Suku Cadang Tercatat ({{ $order->spareparts->count() }}):
                </span>

                <div class="divide-y divide-[#D6D3C9] rounded-xl border-2 border-[#D6D3C9] bg-[#F6F5F0] overflow-hidden text-sm sm:text-base">
                    @foreach($order->spareparts as $item)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <strong class="text-base font-bold text-[#111827] block">{{ $item->item_name }}</strong>
                                <span class="text-[#374151] text-sm">
                                    {{ $item->quantity }} unit &times; Rp {{ number_format($item->price, 0, ',', '.') }} =
                                    <span class="font-bold text-[#111827]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </span>
                            </div>

                            @if(!$order->isWorkCompleted())
                                <div class="flex items-center gap-2 self-end sm:self-auto">
                                    <button type="button"
                                            @click="openEditSparepart({{ $item->id }}, '{{ addslashes($item->item_name) }}', {{ $item->quantity }}, {{ (int)$item->price }})"
                                            class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('technician.order.sparepart.item.destroy', $item->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus suku cadang {{ addslashes($item->item_name) }} ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-sm transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <!-- Baris Total Biaya Tambahan -->
                    <div class="p-4 bg-white flex items-center justify-between font-bold text-sm sm:text-base border-t-2 border-[#D6D3C9]">
                        <span class="text-[#374151]">Total Biaya Tambahan:</span>
                        <span class="text-lg text-[#164236]">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if(!$order->isWorkCompleted())
                    <div class="flex items-center justify-between pt-1 text-sm">
                        <button type="button"
                                @click="showAddForm = true"
                                class="font-bold text-[#164236] hover:underline cursor-pointer">
                            + Tambah Suku Cadang Lainnya
                        </button>
                        <form method="POST" action="{{ route('technician.order.sparepart.destroy', $order->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus seluruh catatan suku cadang tambahan ini?');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-bold text-red-700 hover:underline cursor-pointer">
                                Hapus Semua
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @elseif($order->additional_amount > 0)
            <div class="p-4 rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] text-sm space-y-2">
                <div class="flex justify-between font-bold text-[#111827]">
                    <span>Biaya Tambahan Tercatat:</span>
                    <span class="text-[#164236] text-base">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</span>
                </div>
                <p class="text-[#374151] leading-relaxed">{{ $order->additional_notes }}</p>

                @if(!$order->isWorkCompleted())
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#D6D3C9]">
                        <form method="POST" action="{{ route('technician.order.sparepart.destroy', $order->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan biaya tambahan ini?');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-lg border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-sm transition-colors cursor-pointer">
                                Hapus Biaya
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        @if(!$order->isWorkCompleted())
            <div x-show="showAddForm || {{ $order->spareparts->isEmpty() && $order->additional_amount == 0 ? 'true' : 'false' }}" class="pt-3 border-t border-[#D6D3C9]">
                <h3 class="text-sm font-bold text-[#111827] uppercase tracking-wider mb-3">
                    {{ $order->spareparts->isNotEmpty() ? '+ Tambah Suku Cadang Berikutnya:' : 'Catat Suku Cadang / Tindakan Tambahan:' }}
                </h3>

                <form method="POST" action="{{ route('technician.order.sparepart', $order->id) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-[#111827] mb-1.5">
                            Nama Suku Cadang / Tindakan: <span class="text-red-600">*</span>
                        </label>
                        <input type="text"
                               name="item_name"
                               x-model="newItemName"
                               required
                               placeholder="Contoh: Kapasitor 35uF, Tambah Freon R32 1kg"
                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-bold text-[#111827] mb-1.5">
                                Jumlah (Qty): <span class="text-red-600">*</span>
                            </label>
                            <input type="number"
                                   name="quantity"
                                   x-model="newItemQty"
                                   min="1"
                                   max="999"
                                   required
                                   class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#111827] mb-1.5">
                                Harga Satuan (Rp): <span class="text-red-600">*</span>
                            </label>
                            <input type="number"
                                   name="price"
                                   x-model="newItemPrice"
                                   step="1000"
                                   min="0"
                                   required
                                   placeholder="Contoh: 75000"
                                   class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                        </div>
                    </div>

                    <div class="p-3 bg-[#EBF2EE] rounded-xl border border-[#164236]/25 text-sm sm:text-base flex justify-between items-center text-[#164236]">
                        <span class="font-semibold">Subtotal Item Ini:</span>
                        <span class="font-bold text-base sm:text-lg" x-text="'Rp ' + formatRupiah(newSubtotal)"></span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        @if($order->spareparts->isNotEmpty() || $order->additional_amount > 0)
                            <button type="button" @click="showAddForm = false" class="min-h-[46px] px-4 py-2 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer">
                                Batal
                            </button>
                        @endif
                        <button type="submit"
                                class="min-h-[50px] px-5 py-2.5 bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base rounded-xl transition-colors cursor-pointer">
                            + Simpan Suku Cadang ke Daftar
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="p-3.5 bg-[#F6F5F0] border border-[#D6D3C9] rounded-xl text-sm text-[#374151] flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#374151] shrink-0"></span>
                <span>Data suku cadang telah dikunci bersamaan dengan konfirmasi penyelesaian pekerjaan.</span>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- LANGKAH 4: KONFIRMASI PEKERJAAN SELESAI -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-full {{ $order->isWorkCompleted() ? 'bg-[#15803D]' : 'bg-[#164236]' }} text-white flex items-center justify-center font-bold text-sm shrink-0">
                @if($order->isWorkCompleted())
                    &#10003;
                @else
                    4
                @endif
            </span>
            <div>
                <h2 class="text-lg font-bold text-[#111827]">4. Selesaikan Pekerjaan Fisik</h2>
                <span class="text-sm text-[#374151]">Konfirmasi bahwa pekerjaan servis AC telah rampung</span>
            </div>
        </div>

        <!-- Rincian Biaya Akhir -->
        <div class="bg-[#F6F5F0] rounded-xl p-4 border border-[#D6D3C9] text-sm sm:text-base space-y-2">
            <div class="flex justify-between text-[#374151]">
                <span>Biaya Servis Dasar ({{ $order->ac_count }} Unit):</span>
                <strong class="text-[#111827]">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
            </div>
            @if($order->additional_amount > 0)
                <div class="flex justify-between text-[#374151]">
                    <span>Tambahan Sparepart:</span>
                    <strong class="text-[#111827]">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                </div>
            @endif
            <div class="pt-2.5 border-t-2 border-[#D6D3C9] flex justify-between font-bold text-base text-[#111827]">
                <span>Total Tagihan Servis:</span>
                <span class="text-xl text-[#164236]">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</span>
            </div>
        </div>

        @if(!$order->isWorkCompleted())
            @if($order->photos->isEmpty())
                <div class="p-4 rounded-xl bg-[#FEF7E6] border-2 border-[#C68B2C] text-[#925E12] text-sm sm:text-base font-bold">
                    Peringatan: Tombol selesai terkunci. Anda wajib mengunggah minimal 1 foto fisik di Langkah 2 sebelum menyelesaikan pengerjaan.
                </div>
            @endif

            <form method="POST" action="{{ route('technician.order.complete', $order->id) }}">
                @csrf
                <button type="submit"
                        @if($order->photos->isEmpty() || $order->status !== 'dikerjakan') disabled @endif
                        onclick="return confirm('Apakah Anda yakin seluruh pengerjaan servis AC di lokasi masjid telah selesai dikerjakan?');"
                        class="w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-base rounded-xl shadow-xs transition-colors flex items-center justify-center cursor-pointer">
                    Konfirmasi Pekerjaan Servis Selesai &amp; Kunci Data
                </button>
            </form>
        @else
            <div class="p-4 rounded-xl bg-[#DCFCE7] border-2 border-[#86EFAC] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#15803D] font-bold text-base flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#15803D]"></span>
                        Pekerjaan servis telah selesai di lokasi.
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#15803D] text-white shrink-0">LOKASI SELESAI</span>
                </div>
                <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                    Data lembar kerja ini telah dikunci. Untuk mengirim bukti pembayaran dari DKM ke Admin, silakan buka halaman pelaporan pembayaran.
                </p>
                <a href="{{ route('technician.order.payment', $order->id) }}"
                   class="w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl shadow-xs transition-colors flex items-center justify-center text-decoration-none cursor-pointer">
                    Buka Halaman Pelaporan Bukti Pembayaran &rarr;
                </a>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT KETERANGAN & KATEGORI FOTO -->
    <!-- ========================================================================= -->
    <div x-show="showEditPhotoModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div @click.away="showEditPhotoModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Foto Bukti Servis</h3>
                <button type="button" @click="showEditPhotoModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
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

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showEditPhotoModal = false" class="min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL LIGHTBOX / PRATINJAU BESAR FOTO -->
    <!-- ========================================================================= -->
    <div x-show="activeLightboxUrl" x-cloak class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4" @click.self="activeLightboxUrl = ''">
        <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full overflow-hidden shadow-2xl">
            <div class="p-3.5 bg-[#F6F5F0] border-b border-[#D6D3C9] flex items-center justify-between gap-2">
                <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Foto Bukti Servis'"></span>
                <button type="button" @click="activeLightboxUrl = ''" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>
            <div class="p-2 bg-black flex items-center justify-center">
                <img :src="activeLightboxUrl" alt="Foto Penuh" class="max-h-[70vh] object-contain w-auto rounded">
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT SUKU CADANG / SPAREPART -->
    <!-- ========================================================================= -->
    <div x-show="showEditSparepartModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div @click.away="showEditSparepartModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Suku Cadang</h3>
                <button type="button" @click="showEditSparepartModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <form :action="'/teknisi/order/sparepart/' + editSparepartId" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Suku Cadang / Tindakan: <span class="text-red-600">*</span></label>
                    <input type="text" name="item_name" x-model="editSparepartName" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-2 gap-3">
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

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showEditSparepartModal = false" class="min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL TAMBAH UNIT AC OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showAddAcModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div @click.away="showAddAcModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Catat Unit AC Baru</h3>
                <button type="button" @click="showAddAcModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('technician.order.ac.store', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Ruangan / Penempatan: <span class="text-red-600">*</span></label>
                    <input type="text" name="room_name" required placeholder="Contoh: Shaf Utama Depan, Ruang DKM" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Kapasitas / PK: <span class="text-red-600">*</span></label>
                        <select name="ac_type" required class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                            <option value="0.5 PK">0.5 PK (1/2 PK)</option>
                            <option value="0.75 PK">0.75 PK (3/4 PK)</option>
                            <option value="1 PK" selected>1 PK</option>
                            <option value="1.5 PK">1.5 PK</option>
                            <option value="2 PK">2 PK</option>
                            <option value="2.5 PK">2.5 PK</option>
                            <option value="3 PK">3 PK</option>
                            <option value="5 PK">5 PK (Standing / Cassette)</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Jumlah Unit: <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" min="1" max="999" value="1" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Merk AC (Opsional):</label>
                    <input type="text" name="brand" placeholder="Contoh: Daikin, Panasonic, Sharp" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showAddAcModal = false" class="min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Unit AC
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT UNIT AC OLEH TEKNISI -->
    <!-- ========================================================================= -->
    <div x-show="showEditAcModal" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div @click.away="showEditAcModal = false" class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
                <h3 class="text-lg font-bold text-[#111827]">Perbarui Data Unit AC</h3>
                <button type="button" @click="showEditAcModal = false" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <form :action="'/teknisi/order/{{ $order->id }}/ac/' + editAcId" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Ruangan / Penempatan: <span class="text-red-600">*</span></label>
                    <input type="text" name="room_name" x-model="editAcRoom" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Kapasitas / PK: <span class="text-red-600">*</span></label>
                        <select name="ac_type" x-model="editAcType" required class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                            <option value="0.5 PK">0.5 PK (1/2 PK)</option>
                            <option value="0.75 PK">0.75 PK (3/4 PK)</option>
                            <option value="1 PK">1 PK</option>
                            <option value="1.5 PK">1.5 PK</option>
                            <option value="2 PK">2 PK</option>
                            <option value="2.5 PK">2.5 PK</option>
                            <option value="3 PK">3 PK</option>
                            <option value="5 PK">5 PK (Standing / Cassette)</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">Jumlah Unit: <span class="text-red-600">*</span></label>
                        <input type="number" name="quantity" x-model="editAcQty" min="1" max="999" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono font-bold">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Merk AC (Opsional):</label>
                    <input type="text" name="brand" x-model="editAcBrand" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                    <button type="button" @click="showEditAcModal = false" class="min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- Script Kompresi & Pratinjau Foto di Browser (Client-side HTML5 Canvas) -->
<script>
function technicianWork() {
    return {
        showAddAcModal: false,
        showEditAcModal: false,
        editAcId: null,
        editAcRoom: '',
        editAcType: '1 PK',
        editAcBrand: '',
        editAcQty: 1,

        openEditAc(id, room, type, brand, qty) {
            this.editAcId = id;
            this.editAcRoom = room;
            this.editAcType = type;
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
