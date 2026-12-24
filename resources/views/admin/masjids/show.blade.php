@extends('layouts.app', ['title' => 'Detail Masjid - ' . $masjid->name])

@section('content')
<div class="space-y-5">

    <!-- Tombol Kembali -->
    <div>
        <a href="{{ route('admin.masjids.index') }}" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#EBF2EE] text-sm font-bold text-[#164236] inline-flex items-center gap-1.5 transition-colors text-decoration-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <span>Kembali ke Daftar Masjid</span>
        </a>
    </div>

    <!-- Header Profil Masjid -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div class="space-y-1 min-w-0 flex-1">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold uppercase tracking-wider">
                    Profil Masjid &amp; Musholla
                </span>
                <h1 class="text-2xl font-bold text-[#111827]">{{ $masjid->name }}</h1>
                <p class="text-sm sm:text-base text-[#374151] leading-relaxed">{{ $masjid->address }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto shrink-0">
                <button type="button"
                        onclick="openEditMasjidModal({{ $masjid->id }}, '{{ addslashes($masjid->name) }}', '{{ addslashes($masjid->address) }}', '{{ addslashes($masjid->pic_name) }}', '{{ $masjid->pic_phone }}')"
                        class="flex-1 md:flex-none whitespace-nowrap min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                    Edit Profil Masjid
                </button>
                <form method="POST" action="{{ route('admin.masjids.destroy', $masjid->id) }}" class="inline" data-confirm='{ "title": "Hapus Masjid", "message": "Apakah Anda yakin ingin menghapus data masjid {{ addslashes($masjid->name) }} beserta seluruh unit AC-nya? Tindakan ini tidak dapat dibatalkan.", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }'>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full md:w-auto whitespace-nowrap min-h-[44px] px-4 py-2 rounded-xl border border-red-300 bg-white text-red-700 text-sm font-bold hover:bg-red-50 cursor-pointer transition-colors">
                        Hapus Masjid
                    </button>
                </form>
            </div>
        </div>

        <div class="pt-3 border-t border-[#D6D3C9] flex flex-wrap items-center gap-6 text-sm text-[#111827]">
            <span>Pengurus (DKM): <strong>{{ $masjid->pic_name }}</strong></span>
            <span>WhatsApp: <strong class="font-mono">{{ $masjid->pic_phone }}</strong></span>
            <span>Servis Terakhir: <strong>{{ $masjid->last_service_date ? $masjid->last_service_date->translatedFormat('d M Y') : 'Belum pernah' }}</strong></span>
        </div>
    </div>

    <!-- DAFTAR UNIT AC & FORM TAMBAH -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-[#D6D3C9]">
            <h2 class="text-lg font-bold text-[#111827]">
                Daftar Unit AC Terpasang (Total: {{ $masjid->acUnits->sum('quantity') ?: $masjid->acUnits->count() }} Unit)
            </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            @forelse($masjid->acUnits as $unit)
                <div class="p-4 rounded-xl border border-[#E7E5DC] bg-[#FAF9F6] space-y-3 text-sm flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <span class="block font-bold text-base text-[#111827] leading-snug">{{ $unit->room_name }}</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-[#EBF2EE] text-[#164236] font-bold border border-[#164236]/20 text-xs shrink-0">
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

                    <div class="pt-2.5 border-t border-[#E7E5DC] flex items-center justify-end gap-2">
                        <button type="button"
                                onclick="openEditUnitModal({{ $unit->id }}, '{{ addslashes($unit->room_name) }}', '{{ addslashes($unit->ac_type) }}', '{{ addslashes($unit->brand ?? '') }}', {{ $unit->quantity ?? 1 }})"
                                class="min-h-[44px] px-3 py-1.5 rounded-lg border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold transition-colors cursor-pointer text-xs">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('admin.masjids.ac.destroy', $unit->id) }}" class="inline" data-confirm='{ "title": "Hapus Unit AC", "message": "Apakah Anda yakin ingin menghapus unit AC di {{ addslashes($unit->room_name) }}?", "confirmLabel": "Ya, hapus", "cancelLabel": "Batal" }'>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-[44px] px-3 py-1.5 rounded-lg border border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold transition-colors cursor-pointer text-xs">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-3 p-6 text-center text-[#374151] text-sm font-medium bg-[#FAF9F6] rounded-xl border border-dashed border-[#D6D3C9]">
                    Belum ada data unit AC terdaftar untuk masjid ini. Silakan tambahkan pada form di bawah.
                </div>
            @endforelse
        </div>

        <!-- Form Tambah Unit AC Baru -->
        <div class="pt-4 border-t border-[#E7E5DC]">
            <div class="p-4 rounded-xl border border-[#E7E5DC] bg-[#FAF9F6] space-y-3.5">
                <h3 class="text-sm font-bold text-[#111827] uppercase tracking-wider">Tambah Unit AC Baru:</h3>
                <form method="POST" action="{{ route('admin.masjids.ac.store', $masjid->id) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    @csrf
                    <div class="sm:col-span-4 space-y-1.5">
                        <label for="add-unit-room" class="block text-xs sm:text-sm font-bold text-[#111827]">
                            Nama Ruangan / Posisi AC <span class="text-red-600">*</span>
                        </label>
                        <input id="add-unit-room" type="text" name="room_name" required placeholder="Contoh: Shaf Depan, Ruang Imam" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                    </div>
                    <div class="sm:col-span-3 space-y-1.5">
                        <label for="add-unit-type" class="block text-xs sm:text-sm font-bold text-[#111827]">
                            Tipe / Kapasitas PK <span class="text-red-600">*</span>
                        </label>
                        <select id="add-unit-type" name="ac_type" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                            @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old('ac_type', '1 PK') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="add-unit-quantity" class="block text-xs sm:text-sm font-bold text-[#111827]">
                            Jumlah Unit <span class="text-red-600">*</span>
                        </label>
                        <input id="add-unit-quantity" type="number" name="quantity" min="1" max="999" value="1" required placeholder="1" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] font-mono font-bold outline-none focus:border-[#164236] bg-white">
                    </div>
                    <div class="sm:col-span-3 space-y-1.5">
                        <label for="add-unit-brand" class="block text-xs sm:text-sm font-bold text-[#111827]">
                            Merk AC <span class="text-[#6B7280] font-normal">(Opsional)</span>
                        </label>
                        <input id="add-unit-brand" type="text" name="brand" placeholder="Contoh: Daikin, Panasonic, Sharp" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
                    </div>
                    <div class="sm:col-span-12 pt-0.5">
                        <button type="submit" class="btn-cta-sheen min-h-[48px] px-6 py-2.5 bg-[#164236] hover:bg-[#103128] text-white rounded-xl text-sm sm:text-base font-bold cursor-pointer transition-colors w-full sm:w-auto inline-flex items-center justify-center gap-2">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Simpan Unit AC</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- RIWAYAT SERVIS DI MASJID INI -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-5 sm:p-6 shadow-sm space-y-3.5">
        <h2 class="text-lg font-bold text-[#111827]">
            Riwayat Servis AC di Masjid Ini
        </h2>

        <div class="space-y-2.5">
            @forelse($masjid->orders as $order)
                <div class="p-4 rounded-xl border border-[#E7E5DC] bg-[#FAF9F6] flex items-center justify-between gap-3 text-sm">
                    <div>
                        <span class="font-mono font-bold text-[#111827] block">{{ $order->order_number }}</span>
                        <span class="text-[#374151]">{{ $order->ac_count }} Unit AC &bull; {{ $order->dkm_complaint }}</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-3 py-1 rounded-lg font-bold text-xs {{ $order->status === 'selesai' ? 'bg-[#DCFCE7] text-[#15803D] border border-[#86EFAC]' : 'bg-white text-[#111827] border border-[#D6D3C9]' }}">
                            {{ $order->statusLabel() }}
                        </span>
                        <span class="block text-xs text-[#374151] mt-1">{{ $order->created_at->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-[#374151]">Belum ada riwayat servis untuk masjid ini.</p>
            @endforelse
        </div>
    </div>

</div>

<!-- MODAL EDIT PROFIL MASJID -->
<div id="modal-edit-masjid" onclick="if (event.target === this) closeEditMasjidModal()" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-lg w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
            <h3 class="text-lg font-bold text-[#111827]">Perbarui Data Masjid</h3>
            <button type="button" onclick="closeEditMasjidModal()" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-edit-masjid" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label for="edit-masjid-name" class="block text-sm font-bold text-[#111827]">Nama Masjid / Musholla <span class="text-red-600">*</span></label>
                <input type="text" id="edit-masjid-name" name="name" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label for="edit-masjid-address" class="block text-sm font-bold text-[#111827]">Alamat Lengkap <span class="text-red-600">*</span></label>
                <textarea id="edit-masjid-address" name="address" rows="3" required class="w-full px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white resize-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="edit-masjid-pic-name" class="block text-sm font-bold text-[#111827]">Nama Kontak DKM / Marbot <span class="text-red-600">*</span></label>
                    <input type="text" id="edit-masjid-pic-name" name="pic_name" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                </div>

                <div class="space-y-1.5">
                    <label for="edit-masjid-pic-phone" class="block text-sm font-bold text-[#111827]">No. WhatsApp Pengurus <span class="text-red-600">*</span></label>
                    <input type="tel" id="edit-masjid-pic-phone" name="pic_phone" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white font-mono">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                <button type="button" onclick="closeEditMasjidModal()" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                    Batal
                </button>
                <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT UNIT AC -->
<div id="modal-edit-unit" onclick="if (event.target === this) closeEditUnitModal()" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-[#E7E5DC]">
            <h3 class="text-lg font-bold text-[#111827]">Perbarui Data Unit AC</h3>
            <button type="button" onclick="closeEditUnitModal()" aria-label="Tutup modal" class="w-9 h-9 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-edit-unit" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label for="edit-unit-room" class="block text-sm font-bold text-[#111827]">Nama Ruangan / Posisi AC <span class="text-red-600">*</span></label>
                <input type="text" id="edit-unit-room" name="room_name" required placeholder="Contoh: Shaf Depan, Ruang Imam" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="edit-unit-type" class="block text-sm font-bold text-[#111827]">Tipe / Kapasitas PK <span class="text-red-600">*</span></label>
                    <select id="edit-unit-type" name="ac_type" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] outline-none focus:border-[#164236] bg-white">
                        @foreach(\App\Models\AcUnit::CAPACITY_OPTIONS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="edit-unit-quantity" class="block text-sm font-bold text-[#111827]">Jumlah Unit <span class="text-red-600">*</span></label>
                    <input type="number" id="edit-unit-quantity" name="quantity" min="1" max="999" required class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] font-mono font-bold outline-none focus:border-[#164236] bg-white">
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="edit-unit-brand" class="block text-sm font-bold text-[#111827]">Merk AC <span class="text-[#6B7280] font-normal">(Opsional)</span></label>
                <input type="text" id="edit-unit-brand" name="brand" placeholder="Contoh: Daikin, Panasonic, Sharp" class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#E7E5DC]">
                <button type="button" onclick="closeEditUnitModal()" class="w-full sm:w-auto min-h-[46px] px-4 py-2 rounded-xl border border-[#A8A29E] text-[#111827] text-sm font-bold hover:bg-[#F6F5F0] cursor-pointer transition-colors">
                    Batal
                </button>
                <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[46px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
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

    function openEditUnitModal(id, roomName, acType, brand, quantity) {
        document.getElementById('form-edit-unit').action = '/admin/ac/' + id;
        document.getElementById('edit-unit-room').value = roomName;
        const typeSelect = document.getElementById('edit-unit-type');
        const hasOption = Array.from(typeSelect.options).some((option) => option.value === acType);
        typeSelect.value = hasOption ? acType : '1 PK';
        document.getElementById('edit-unit-brand').value = brand;
        document.getElementById('edit-unit-quantity').value = quantity || 1;
        document.getElementById('modal-edit-unit').classList.remove('hidden');
    }

    function closeEditUnitModal() {
        document.getElementById('modal-edit-unit').classList.add('hidden');
    }
</script>
@endsection
