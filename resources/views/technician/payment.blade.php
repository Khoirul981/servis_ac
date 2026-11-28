@extends('layouts.app', ['title' => 'Pelaporan Pembayaran - ' . $order->masjid->name])

@section('content')
<div class="max-w-xl mx-auto space-y-5 py-2" x-data="paymentReport()">

    <!-- Tombol Navigasi Atas -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('technician.order.show', $order->id) }}" class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] inline-flex items-center text-sm font-bold text-[#164236] transition-colors text-decoration-none">
            &larr; Lembar Kerja (Arsip)
        </a>
        <a href="{{ route('technician.dashboard') }}" class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] inline-flex items-center text-sm font-bold text-[#374151] text-decoration-none">
            Beranda Tugas
        </a>
    </div>

    <!-- Header Kartu Masjid & Status Terkunci -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4">
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <div>
                <span class="text-sm font-mono font-bold text-[#374151] block">{{ $order->order_number }}</span>
                <h1 class="text-2xl font-bold text-[#111827] mt-0.5 leading-snug">{{ $order->masjid->name }}</h1>
            </div>
            <span class="px-3 py-1.5 rounded-lg text-xs sm:text-sm font-bold shrink-0
                {{ $order->isPaid() ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : ($order->status === 'menunggu_verifikasi' ? 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' : 'bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]') }}">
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
                <span class="block text-xs font-bold uppercase text-[#374151]">Pengerjaan:</span>
                <strong class="text-[#111827]">{{ $order->ac_count }} Unit AC &bull; {{ $order->dkm_complaint }}</strong>
            </div>
        </div>

        <!-- Banner Pekerjaan Fisik Telah Selesai & Terkunci -->
        <div class="p-3.5 bg-[#DCFCE7] rounded-xl border-2 border-[#86EFAC] text-sm flex items-center justify-between gap-2">
            <span class="text-[#15803D] font-bold flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#15803D] shrink-0"></span>
                Pekerjaan fisik selesai &amp; data terkunci.
            </span>
            <span class="px-2.5 py-0.5 rounded bg-[#15803D] text-white font-mono text-xs font-bold shrink-0">TERKUNCI</span>
        </div>
    </div>

    <!-- Rincian Biaya Servis Akhir -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-3">
        <h2 class="text-base font-bold text-[#111827] uppercase tracking-wider">
            Rincian Tagihan Servis
        </h2>

        <div class="bg-[#F6F5F0] rounded-xl p-4 border border-[#D6D3C9] text-sm sm:text-base space-y-2.5">
            @if($order->serviceItems->isNotEmpty())
                <div class="space-y-1.5 pb-2.5 border-b border-[#D6D3C9]">
                    <span class="text-[#374151] font-bold block text-xs uppercase">Rincian Servis AC:</span>
                    @foreach($order->serviceItems as $sItem)
                        <div class="flex justify-between gap-2 text-[#111827]">
                            <span>{{ $sItem->quantity }}x {{ $sItem->ac_type }} - {{ $sItem->service_category }} @if($sItem->room_name)({{ $sItem->room_name }})@endif</span>
                            <strong class="shrink-0">Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="flex justify-between text-[#374151]">
                <span>Biaya Servis Dasar ({{ $order->ac_count }} Unit AC):</span>
                <strong class="text-[#111827]">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</strong>
            </div>
            @if($order->additional_amount > 0)
                <div class="flex justify-between text-[#374151]">
                    <span>Tambahan Suku Cadang / Tindakan:</span>
                    <strong class="text-[#111827]">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</strong>
                </div>
                @if($order->additional_notes)
                    <p class="text-sm text-[#374151] italic pl-3 border-l-2 border-[#A8A29E]">
                        Rincian: {{ $order->additional_notes }}
                    </p>
                @endif
            @endif
            <div class="pt-3 border-t-2 border-[#D6D3C9] flex justify-between items-center font-bold text-base text-[#111827]">
                <span>Total Tagihan Pelunasan:</span>
                <span class="text-xl text-[#164236]">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- BAGIAN STATUS PEMBAYARAN & UPLOAD BUKTI FOTO -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 shadow-sm space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-full {{ $order->isPaid() ? 'bg-[#15803D]' : ($order->status === 'menunggu_verifikasi' ? 'bg-[#0369A1]' : 'bg-[#C68B2C]') }} text-white flex items-center justify-center font-bold text-sm shrink-0">
                @if($order->isPaid())
                    &#10003;
                @else
                    Rp
                @endif
            </span>
            <div>
                <h2 class="text-lg font-bold text-[#111827]">Pelaporan Bukti Pembayaran</h2>
                <span class="text-sm text-[#374151]">Kirim foto bukti transfer/pembayaran dari DKM ke Admin</span>
            </div>
        </div>

        @if($order->isPaid())
            <!-- KASUS 1: SUDAH DIBAYAR & DIVERIFIKASI ADMIN -->
            <div class="p-4 rounded-xl bg-[#DCFCE7] border-2 border-[#86EFAC] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-[#15803D] uppercase tracking-wider">
                        Pembayaran Telah Diverifikasi LUNAS
                    </span>
                    <span class="px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-[#15803D] text-white">
                        {{ $order->paymentMethodLabel() }}
                    </span>
                </div>
                <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                    Pembayaran telah diverifikasi oleh Admin pada <strong>{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</strong>. Kuitansi resmi telah terbit.
                </p>
                <div class="pt-2 border-t border-[#86EFAC]">
                    <a href="{{ route('order.public_receipt', ['order_number' => $order->order_number]) }}" target="_blank"
                       class="min-h-[48px] inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white font-bold text-sm sm:text-base text-decoration-none transition-colors">
                        Buka Kuitansi Resmi &rarr;
                    </a>
                </div>
            </div>

        @elseif($order->status === 'menunggu_verifikasi' || $order->payment_proof)
            <!-- KASUS 2: BUKTI SUDAH DIUNGGAH, MENUNGGU VERIFIKASI ADMIN -->
            <div class="p-4 rounded-xl bg-[#FFEDD5] border-2 border-[#FDBA74] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-[#C2410C] uppercase tracking-wider">
                        Menunggu Verifikasi Admin
                    </span>
                    <span class="px-3 py-1 rounded-lg text-xs sm:text-sm font-bold bg-white text-[#9A3412] border border-[#FDBA74]">
                        {{ $order->paymentMethodLabel() }}
                    </span>
                </div>

                <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                    Foto bukti pembayaran telah berhasil dikirimkan ke meja kerja Admin. Admin sedang memeriksa mutasi rekening dan menerbitkan kuitansi resmi.
                </p>

                @if($order->payment_proof)
                    <div class="pt-2.5 border-t border-[#FDBA74] flex items-center gap-3">
                        <img src="{{ asset('storage/' . $order->payment_proof) }}"
                             alt="Bukti Transfer"
                             @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', 'Bukti Transfer - {{ $order->order_number }}')"
                             class="w-20 h-20 object-cover rounded-xl border-2 border-[#D6D3C9] cursor-pointer shadow-xs hover:opacity-90 transition-opacity">
                        <div class="text-sm">
                            <span class="font-bold text-[#111827] block">Foto Bukti Terlampir</span>
                            <button type="button"
                                    @click="openLightbox('{{ asset('storage/' . $order->payment_proof) }}', 'Bukti Transfer - {{ $order->order_number }}')"
                                    class="text-[#164236] hover:underline font-bold mt-1 inline-block cursor-pointer">
                                Lihat Resolusi Penuh &rarr;
                            </button>
                        </div>
                    </div>
                @endif

                <div class="pt-2 border-t border-[#FDBA74]">
                    <button type="button" @click="showForm = !showForm" class="text-sm font-bold text-[#164236] hover:underline cursor-pointer flex items-center gap-1">
                        <span x-text="showForm ? '- Sembunyikan Form Perubahan' : '+ Ganti / Perbarui Foto Bukti Pembayaran'"></span>
                    </button>
                </div>
            </div>

        @else
            <!-- KASUS 3: STATUS PEKERJAAN_SELESAI (BELUM ADA BUKTI FOTO DARI TEKNISI) -->
            <div class="p-4 rounded-xl bg-[#FEF7E6] border-2 border-[#C68B2C] space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-[#925E12] uppercase tracking-wider">
                        Belum Ada Bukti Pembayaran
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-[#925E12] border border-[#C68B2C] shrink-0">
                        Nunggu Bukti Foto
                    </span>
                </div>
                <p class="text-sm sm:text-base text-[#111827] leading-relaxed">
                    Pekerjaan fisik telah selesai dan data servis telah dikunci. Jika pengurus DKM telah mentransfer atau menyerahkan pembayaran, silakan pilih metode dan unggah bukti pembayaran di bawah ini agar Admin dapat memverifikasi.
                </p>
            </div>
        @endif

        <!-- Formulir Upload Bukti Pembayaran -->
        @if(!$order->isPaid())
            <div x-show="showForm" class="space-y-4 pt-2">
                <form method="POST" action="{{ route('technician.order.payment_proof', $order->id) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <!-- Pilihan Metode Pembayaran -->
                    <div class="space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">
                            Metode Pembayaran yang Digunakan: <span class="text-red-600">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="min-h-[54px] flex items-center justify-center border-2 rounded-xl p-3 text-center cursor-pointer text-sm sm:text-base transition-all"
                                   :class="paymentMethod === 'transfer' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="sr-only">
                                <span class="block">Transfer Bank</span>
                            </label>
                            <label class="min-h-[54px] flex items-center justify-center border-2 rounded-xl p-3 text-center cursor-pointer text-sm sm:text-base transition-all"
                                   :class="paymentMethod === 'qris' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                                <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="sr-only">
                                <span class="block">QRIS</span>
                            </label>
                            <label class="min-h-[54px] flex items-center justify-center border-2 rounded-xl p-3 text-center cursor-pointer text-sm sm:text-base transition-all"
                                   :class="paymentMethod === 'cash' ? 'border-[#164236] bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">
                                <span class="block">Tunai (Cash)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Unggah Foto Bukti Transfer / Pembayaran -->
                    <div class="space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-[#111827]">
                            Foto Bukti Transfer / Pembayaran:
                            <span class="text-[#374151] font-normal text-sm block sm:inline" x-text="paymentMethod === 'transfer' || paymentMethod === 'qris' ? '(Wajib dilampirkan)' : '(Opsional jika tunai)'"></span>
                        </label>

                        <!-- Preview Foto jika sudah dipilih -->
                        <template x-if="paymentProofPreview">
                            <div class="p-3.5 bg-[#F6F5F0] rounded-xl border-2 border-[#D6D3C9] flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <img :src="paymentProofPreview" alt="Pratinjau Bukti" class="w-16 h-16 object-cover rounded-xl border border-[#A8A29E] shadow-xs">
                                    <div class="text-sm">
                                        <span class="font-bold text-[#111827] block">Foto Bukti Terpilih</span>
                                        <span class="text-[#374151] block">Akan dikirim ke Admin untuk dicek</span>
                                    </div>
                                </div>
                                <button type="button" @click="clearPaymentProof()" class="min-h-[42px] px-3.5 py-2 rounded-xl border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 text-sm font-bold cursor-pointer">
                                    Ganti Foto
                                </button>
                            </div>
                        </template>

                        <!-- Input File / Kamera -->
                        <div x-show="!paymentProofPreview" class="border-2 border-dashed border-[#164236] rounded-xl p-5 text-center bg-[#EBF2EE] hover:bg-[#EBF2EE]/80 transition-colors">
                            <label class="cursor-pointer block space-y-2">
                                <div class="mx-auto w-11 h-11 rounded-full bg-[#164236] text-white flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"></path>
                                        <circle cx="12" cy="13" r="4"></circle>
                                    </svg>
                                </div>
                                <div class="text-base text-[#164236] font-bold">
                                    Pilih dari Galeri atau Ambil Foto Kamera
                                </div>
                                <span class="text-sm text-[#374151] block">Struk transfer ATM, screenshot m-banking, atau kuitansi serah terima fisik (Maks. 5 MB)</span>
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
                            class="w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl shadow-xs transition-colors flex items-center justify-center cursor-pointer">
                        Kirim Bukti Pembayaran ke Admin
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- MODAL LIGHTBOX / PRATINJAU BESAR FOTO -->
    <div x-show="activeLightboxUrl" x-cloak class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4" @click.self="activeLightboxUrl = ''">
        <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full overflow-hidden shadow-2xl">
            <div class="p-3.5 bg-[#F6F5F0] border-b border-[#D6D3C9] flex items-center justify-between gap-2">
                <span class="text-sm font-bold text-[#111827] truncate" x-text="lightboxCaption || 'Foto Bukti Pembayaran'"></span>
                <button type="button" @click="activeLightboxUrl = ''" class="text-[#374151] hover:text-[#111827] text-2xl font-bold cursor-pointer">&times;</button>
            </div>
            <div class="p-2 bg-black flex items-center justify-center">
                <img :src="activeLightboxUrl" alt="Foto Penuh" class="max-h-[70vh] object-contain w-auto rounded">
            </div>
        </div>
    </div>

</div>

<script>
function paymentReport() {
    return {
        paymentMethod: '{{ $order->payment_method ?? "transfer" }}',
        paymentProofPreview: '{{ $order->payment_proof ? asset("storage/" . $order->payment_proof) : "" }}',
        showForm: {{ in_array($order->status, ['menunggu_verifikasi', 'selesai']) ? 'false' : 'true' }},
        activeLightboxUrl: '',
        lightboxCaption: '',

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

        openLightbox(url, caption) {
            this.activeLightboxUrl = url;
            this.lightboxCaption = caption;
        }
    };
}
</script>
@endsection
