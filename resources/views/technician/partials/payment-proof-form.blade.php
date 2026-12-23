@php
    $isModal = $isModal ?? false;
@endphp

<form method="POST"
      action="{{ route('technician.order.payment_proof', $order->id) }}"
      enctype="multipart/form-data"
      @submit="if (!paymentProofPreview) { $event.preventDefault(); }"
      class="space-y-4">
    @csrf

    <!-- Pilihan Metode Pembayaran -->
    <div class="space-y-2">
        <label class="block text-sm sm:text-base font-bold text-[#111827]">
            Metode Pembayaran yang Digunakan: <span class="text-red-600">*</span>
        </label>
        <div class="grid grid-cols-3 gap-2">
            <label class="min-h-[46px] sm:min-h-[50px] flex items-center justify-center border rounded-xl p-2.5 text-center cursor-pointer text-xs sm:text-sm transition-all"
                   :class="paymentMethod === 'transfer' ? 'border-[#164236] ring-1 ring-[#164236]/20 bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="sr-only">
                <span class="block">Transfer</span>
            </label>
            <label class="min-h-[46px] sm:min-h-[50px] flex items-center justify-center border rounded-xl p-2.5 text-center cursor-pointer text-xs sm:text-sm transition-all"
                   :class="paymentMethod === 'qris' ? 'border-[#164236] ring-1 ring-[#164236]/20 bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="sr-only">
                <span class="block">QRIS</span>
            </label>
            <label class="min-h-[46px] sm:min-h-[50px] flex items-center justify-center border rounded-xl p-2.5 text-center cursor-pointer text-xs sm:text-sm transition-all"
                   :class="paymentMethod === 'cash' ? 'border-[#164236] ring-1 ring-[#164236]/20 bg-[#EBF2EE] text-[#164236] font-bold shadow-xs' : 'border-[#D6D3C9] hover:border-[#A8A29E] text-[#111827] bg-white font-semibold'">
                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">
                <span class="block">Tunai (Cash)</span>
            </label>
        </div>
    </div>

    <!-- Identitas Pembayar (opsional, jika berbeda dari contact person DKM) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#FAF9F6] border border-[#D6D3C9]">
        <div class="space-y-1.5">
            <label for="payer_name" class="block text-sm font-bold text-[#111827]">
                Nama Pembayar <span class="font-normal text-[#374151]">(opsional)</span>
            </label>
            <input type="text"
                   id="payer_name"
                   name="payer_name"
                   value="{{ old('payer_name', $order->payer_name) }}"
                   maxlength="100"
                   placeholder="Nama pengurus/jamaah yang membayar"
                   class="w-full min-h-[44px] px-3 py-2 bg-white border border-[#78716C] rounded-lg text-sm text-[#111827] placeholder-[#374151] focus:outline-none focus:border-[#164236]">
            <p class="text-xs text-[#374151]">Kosongkan jika pembayar sama dengan contact person ({{ $order->masjid->pic_name ?? '-' }}).</p>
        </div>
        <div class="space-y-1.5">
            <label for="payer_relation" class="block text-sm font-bold text-[#111827]">
                Hubungan dengan DKM <span class="font-normal text-[#374151]">(opsional)</span>
            </label>
            <select id="payer_relation"
                    name="payer_relation"
                    class="w-full min-h-[44px] px-3 py-2 bg-white border border-[#78716C] rounded-lg text-sm text-[#111827] focus:outline-none focus:border-[#164236]">
                <option value="">-- Pilih --</option>
                @foreach(['Contact Person (PIC)', 'Bendahara DKM', 'Ketua DKM', 'Sekretaris DKM', 'Marbot / Jamaah', 'Lainnya'] as $relationOption)
                    <option value="{{ $relationOption }}" @selected(old('payer_relation', $order->payer_relation) === $relationOption)>{{ $relationOption }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Unggah Foto Bukti Transfer / Pembayaran -->
    <div class="space-y-2">
        <label class="block text-sm font-bold text-[#111827]">
            Foto Bukti Pembayaran: <span class="text-red-600">*</span>
            <span class="text-[#374151] font-normal text-xs sm:text-sm block sm:inline">(Wajib dilampirkan)</span>
        </label>

        <!-- Preview Foto jika sudah dipilih -->
        <template x-if="paymentProofPreview">
            <div class="p-3 bg-[#FAF9F6] rounded-xl border border-[#D6D3C9] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="openLightbox(paymentProofPreview, hasNewFile ? 'Pratinjau Bukti Baru' : 'Foto Bukti Saat Ini')"
                            aria-label="Perbesar pratinjau foto bukti pembayaran"
                            class="relative group shrink-0 rounded-xl overflow-hidden border border-[#164236]/40 hover:border-[#164236] shadow-xs cursor-pointer transition-all">
                        <img :src="paymentProofPreview" alt="Pratinjau Bukti" class="w-16 h-16 object-cover block group-hover:opacity-90 transition-opacity">
                        <span class="absolute bottom-0 right-0 w-5 h-5 rounded-tl-md bg-[#164236]/85 text-white flex items-center justify-center">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                            </svg>
                        </span>
                    </button>
                    <div class="text-sm min-w-0">
                        <span class="font-bold text-[#111827] block" x-text="hasNewFile ? 'Foto Bukti Baru Terpilih' : 'Foto Bukti Saat Ini'"></span>
                        <span class="text-xs sm:text-sm text-[#374151] block">Akan dikirim ke Admin untuk dicek</span>
                    </div>
                </div>
                <button type="button" @click="clearPaymentProof()" class="min-h-[44px] px-3 py-1.5 rounded-xl border border-red-300 bg-white text-red-700 hover:bg-red-50 text-xs sm:text-sm font-bold cursor-pointer shrink-0">
                    Ganti Foto
                </button>
            </div>
        </template>

        <!-- Input File / Kamera -->
        <div x-show="!paymentProofPreview" class="border-2 border-dashed border-[#164236]/45 rounded-xl p-4 text-center bg-[#EBF2EE]/60 hover:bg-[#EBF2EE] transition-colors">
            <label class="cursor-pointer block space-y-1.5">
                <div class="mx-auto w-10 h-10 rounded-full bg-[#164236] text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                </div>
                <div class="text-sm sm:text-base text-[#164236] font-bold">
                    Pilih dari Galeri atau Ambil Foto Kamera
                </div>
                <span class="text-xs sm:text-sm text-[#374151] block">Struk transfer ATM, screenshot m-banking, atau kuitansi serah terima fisik (Maks. 5 MB)</span>
                <input type="file"
                       id="paymentProofInput"
                       name="payment_proof"
                       accept="image/*"
                       @change="handlePaymentProofChange($event)"
                       class="hidden">
            </label>
        </div>
    </div>

    <p x-show="!paymentProofPreview"
       class="text-xs sm:text-sm font-semibold text-[#925E12] bg-[#FEF7E6] border border-[#C68B2C]/60 rounded-xl px-3.5 py-2.5">
        Lampirkan foto bukti pembayaran terlebih dahulu agar tombol kirim aktif.
    </p>

    @if($isModal)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
            <button type="button"
                    @click="closeEditProofModal()"
                    class="w-full min-h-[48px] py-3 px-4 rounded-xl border-2 border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] font-bold text-sm sm:text-base transition-colors cursor-pointer">
                Batal
            </button>
            <button type="submit"
                    :disabled="!paymentProofPreview"
                    class="btn-cta-sheen w-full min-h-[48px] py-3 px-4 rounded-xl bg-[#164236] hover:bg-[#103128] disabled:bg-[#9CA3AF] disabled:hover:bg-[#9CA3AF] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-sm sm:text-base shadow-xs transition-colors flex items-center justify-center cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    @else
        <button type="submit"
                :disabled="!paymentProofPreview"
                class="btn-cta-sheen w-full min-h-[54px] py-3.5 px-6 bg-[#164236] hover:bg-[#103128] disabled:bg-[#9CA3AF] disabled:hover:bg-[#9CA3AF] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-base rounded-xl shadow-xs transition-colors flex items-center justify-center cursor-pointer">
            Kirim Bukti Pembayaran ke Admin
        </button>
    @endif
</form>
