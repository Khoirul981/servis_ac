@extends('layouts.app', ['title' => 'Master Data Masjid - Servis AC Masjid'])

@section('content')
<div class="space-y-5">

    <!-- Header & Aksi Atas -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold uppercase tracking-wider">
                Data Masjid &amp; Unit AC
            </span>
            <h1 class="text-xl sm:text-2xl font-bold text-[#111827]">Master Data Masjid &amp; Musholla</h1>
            <p class="text-sm sm:text-base text-[#374151]">Daftar seluruh rumah ibadah yang telah terdaftar dalam sistem perawatan AC.</p>
        </div>

        <div class="w-full lg:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <!-- Pencarian -->
            <form method="GET" action="{{ route('admin.masjids.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama atau alamat masjid..."
                       class="min-h-[46px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] flex-1 min-w-0 sm:flex-none sm:w-64 bg-white">
                <button type="submit" class="min-h-[46px] px-4 py-2.5 bg-[#111827] hover:bg-black text-white rounded-xl text-sm font-bold cursor-pointer transition-colors">
                    Cari
                </button>
                @if(!empty($search))
                    <a href="{{ route('admin.masjids.index') }}"
                       class="min-h-[46px] inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm font-bold transition-colors text-decoration-none">
                        Reset
                    </a>
                @endif
            </form>

            <!-- Tombol Tambah Masjid Baru -->
            <button type="button"
                    onclick="openCreateMasjidModal()"
                    class="btn-cta-sheen min-h-[46px] px-5 py-2.5 bg-[#164236] hover:bg-[#103128] text-white rounded-xl text-sm sm:text-base font-bold cursor-pointer transition-colors inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Masjid Baru</span>
            </button>
        </div>
    </div>

    <!-- Tampilan Card Mobile Daftar Masjid -->
    <div class="md:hidden space-y-3.5">
        @forelse($masjids as $masjid)
            <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-4 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <strong class="text-base font-bold text-[#111827] leading-snug">{{ $masjid->name }}</strong>
                    <span class="inline-flex items-center justify-center px-3 py-1 rounded-lg bg-[#EBF2EE] text-[#164236] font-bold border border-[#164236]/20 whitespace-nowrap text-xs shrink-0">
                        {{ $masjid->total_ac_units ?? $masjid->ac_units_count ?? 0 }} Unit
                    </span>
                </div>

                <p class="text-sm text-[#374151] leading-snug">{{ $masjid->address }}</p>

                <div class="bg-[#F6F5F0] rounded-xl p-3 border border-[#D6D3C9] grid grid-cols-2 gap-2.5 text-sm">
                    <div>
                        <span class="text-xs font-bold text-[#374151] uppercase block">Pengurus (DKM)</span>
                        <span class="font-bold text-[#111827] block">{{ $masjid->pic_name }}</span>
                        <span class="text-xs text-[#374151] font-mono">{{ $masjid->pic_phone }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-[#374151] uppercase block">Servis Terakhir</span>
                        <span class="font-semibold text-[#111827] block">
                            {{ $masjid->last_service_date ? $masjid->last_service_date->translatedFormat('d M Y') : 'Belum pernah' }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#D6D3C9]">
                    <a href="{{ route('admin.masjids.show', $masjid->id) }}"
                       class="min-h-[44px] flex-1 inline-flex items-center justify-center px-3.5 py-2 rounded-xl border-2 border-[#164236] bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] font-bold text-sm transition-colors text-decoration-none whitespace-nowrap">
                        Kelola Unit AC
                    </a>
                    <button type="button"
                            onclick="openEditMasjidModal({{ $masjid->id }}, '{{ addslashes($masjid->name) }}', '{{ addslashes($masjid->address) }}', '{{ addslashes($masjid->pic_name) }}', '{{ $masjid->pic_phone }}')"
                            class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-sm transition-colors cursor-pointer whitespace-nowrap">
                        Edit
                    </button>
                    <form method="POST" action="{{ route('admin.masjids.destroy', $masjid->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data masjid {{ addslashes($masjid->name) }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-sm transition-colors cursor-pointer whitespace-nowrap">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-8 text-center text-[#374151] text-base font-medium shadow-sm">
                Tidak ada data masjid ditemukan.
            </div>
        @endforelse
    </div>

    <!-- Tabel Daftar Masjid (Desktop) -->
    <div class="hidden md:block bg-white rounded-2xl border-2 border-[#D6D3C9] overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F6F5F0] border-b-2 border-[#D6D3C9] uppercase text-[#111827] font-bold text-xs tracking-wider whitespace-nowrap">
                    <tr>
                        <th class="py-4 px-4">Nama Masjid &amp; Alamat</th>
                        <th class="py-4 px-4 whitespace-nowrap">Pengurus (DKM / Marbot)</th>
                        <th class="py-4 px-4 text-center whitespace-nowrap">Unit AC</th>
                        <th class="py-4 px-4 text-center whitespace-nowrap">Servis Terakhir</th>
                        <th class="py-4 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#D6D3C9]">
                    @forelse($masjids as $masjid)
                        <tr class="hover:bg-[#F6F5F0]/70 transition-colors">
                            <td class="py-4 px-4">
                                <strong class="text-base font-bold text-[#111827] block">{{ $masjid->name }}</strong>
                                <span class="text-[#374151] text-sm">{{ $masjid->address }}</span>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="font-bold text-[#111827] block">{{ $masjid->pic_name }}</span>
                                <span class="text-[#374151] font-mono text-sm">{{ $masjid->pic_phone }}</span>
                            </td>
                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center px-3 py-1 rounded-lg bg-[#EBF2EE] text-[#164236] font-bold border border-[#164236]/20 whitespace-nowrap text-xs sm:text-sm">
                                    {{ $masjid->total_ac_units ?? $masjid->ac_units_count ?? 0 }} Unit
                                </span>
                            </td>
                            <td class="py-4 px-4 text-center text-[#374151] font-medium whitespace-nowrap">
                                {{ $masjid->last_service_date ? $masjid->last_service_date->translatedFormat('d M Y') : 'Belum pernah' }}
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.masjids.show', $masjid->id) }}"
                                       class="min-h-[44px] inline-flex items-center px-3.5 py-1.5 rounded-xl border-2 border-[#164236] bg-[#EBF2EE] hover:bg-[#164236] hover:text-white text-[#164236] font-bold text-xs sm:text-sm transition-colors text-decoration-none whitespace-nowrap">
                                        Kelola Unit AC
                                    </a>
                                    <button type="button"
                                            onclick="openEditMasjidModal({{ $masjid->id }}, '{{ addslashes($masjid->name) }}', '{{ addslashes($masjid->address) }}', '{{ addslashes($masjid->pic_name) }}', '{{ $masjid->pic_phone }}')"
                                            class="min-h-[44px] px-3.5 py-1.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold text-xs sm:text-sm transition-colors cursor-pointer whitespace-nowrap">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.masjids.destroy', $masjid->id) }}" class="inline" data-confirm='{ "title": "Hapus Masjid", "message": "Apakah Anda yakin ingin menghapus data masjid {{ addslashes($masjid->name) }}? Tindakan ini tidak dapat dibatalkan.", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }'>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="min-h-[44px] px-3.5 py-1.5 rounded-xl border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold text-xs sm:text-sm transition-colors cursor-pointer whitespace-nowrap">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-[#374151] text-base font-medium">Tidak ada data masjid ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $masjids->links() }}
    </div>

</div>

<!-- MODAL TAMBAH MASJID BARU -->
<div id="modal-create-masjid" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <h3 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Tambah Masjid / Musholla Baru</h3>
            <button type="button" onclick="closeCreateMasjidModal()" aria-label="Tutup modal tambah masjid" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.masjids.store') }}" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Masjid / Musholla <span class="text-red-600">*</span></label>
                <input type="text" name="name" required placeholder="Contoh: Masjid Jamie Al-Barkah" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Alamat Lengkap <span class="text-red-600">*</span></label>
                <textarea name="address" rows="3" required placeholder="Jalan, RT/RW, Kelurahan, Kecamatan..." class="w-full px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white resize-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Kontak DKM / Marbot <span class="text-red-600">*</span></label>
                    <input type="text" name="pic_name" required placeholder="Nama pengurus" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="space-y-1.5">
                    <label for="create-masjid-pic-phone" class="block text-sm sm:text-base font-bold text-[#111827]">No. WhatsApp Pengurus <span class="text-red-600" aria-hidden="true">*</span></label>
                    <span id="create-masjid-pic-phone-hint" class="block text-xs text-[#374151]">
                        Format: Hanya angka, 08 (10–14 digit) atau 628 (maks. 15 digit).
                    </span>
                    <input type="tel"
                           id="create-masjid-pic-phone"
                           name="pic_phone"
                           inputmode="numeric"
                           autocomplete="tel"
                           autocorrect="off"
                           autocapitalize="none"
                           spellcheck="false"
                           minlength="10"
                           maxlength="15"
                           pattern="(08[0-9]{8,12}|628[0-9]{8,12})"
                           aria-describedby="create-masjid-pic-phone-hint"
                           data-error="create-masjid-pic-phone-error"
                           required
                           placeholder="081234567890"
                           class="wa-phone-input w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono">
                    <p id="create-masjid-pic-phone-error" class="wa-phone-error text-xs font-semibold text-red-700 mt-1">
                        Harus angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                    </p>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                <button type="button" onclick="closeCreateMasjidModal()" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                    Simpan Data Masjid
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT MASJID -->
<div id="modal-edit-masjid" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-lg w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <h3 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Perbarui Data Masjid</h3>
            <button type="button" onclick="closeEditMasjidModal()" aria-label="Tutup modal edit masjid" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-edit-masjid" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Masjid / Musholla <span class="text-red-600">*</span></label>
                <input type="text" id="edit-masjid-name" name="name" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Alamat Lengkap <span class="text-red-600">*</span></label>
                <textarea id="edit-masjid-address" name="address" rows="3" required class="w-full px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white resize-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Kontak DKM / Marbot <span class="text-red-600">*</span></label>
                    <input type="text" id="edit-masjid-pic-name" name="pic_name" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="space-y-1.5">
                    <label for="edit-masjid-pic-phone" class="block text-sm sm:text-base font-bold text-[#111827]">No. WhatsApp Pengurus <span class="text-red-600" aria-hidden="true">*</span></label>
                    <span id="edit-masjid-pic-phone-hint" class="block text-xs text-[#374151]">
                        Format: Hanya angka, 08 (10–14 digit) atau 628 (maks. 15 digit).
                    </span>
                    <input type="tel"
                           id="edit-masjid-pic-phone"
                           name="pic_phone"
                           inputmode="numeric"
                           autocomplete="tel"
                           autocorrect="off"
                           autocapitalize="none"
                           spellcheck="false"
                           minlength="10"
                           maxlength="15"
                           pattern="(08[0-9]{8,12}|628[0-9]{8,12})"
                           aria-describedby="edit-masjid-pic-phone-hint"
                           data-error="edit-masjid-pic-phone-error"
                           required
                           placeholder="081234567890"
                           class="wa-phone-input w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono">
                    <p id="edit-masjid-pic-phone-error" class="wa-phone-error text-xs font-semibold text-red-700 mt-1">
                        Harus angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                    </p>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                <button type="button" onclick="closeEditMasjidModal()" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateMasjidModal() {
        document.getElementById('modal-create-masjid').classList.remove('hidden');
    }

    function closeCreateMasjidModal() {
        document.getElementById('modal-create-masjid').classList.add('hidden');
    }

    function openEditMasjidModal(id, name, address, picName, picPhone) {
        document.getElementById('form-edit-masjid').action = '/admin/masjids/' + id;
        document.getElementById('edit-masjid-name').value = name;
        document.getElementById('edit-masjid-address').value = address;
        document.getElementById('edit-masjid-pic-name').value = picName;
        document.getElementById('edit-masjid-pic-phone').value = picPhone;
        document.getElementById('modal-edit-masjid').classList.remove('hidden');
    }

    function closeEditMasjidModal() {
        document.getElementById('modal-edit-masjid').classList.add('hidden');
    }
</script>
@endsection
