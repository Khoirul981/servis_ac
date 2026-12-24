@extends('layouts.app', ['title' => 'Master Petugas - Servis AC Masjid'])

@section('content')
<div class="space-y-5">

    <!-- Header & Aksi Atas (Pencarian + Reset + Tombol Tambah Modal) -->
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold uppercase tracking-wider">
                Akun Petugas
            </span>
            <h1 class="text-xl sm:text-2xl font-bold text-[#111827]">Manajemen Akun Petugas</h1>
            <p class="text-sm sm:text-base text-[#374151]">Kelola akun Admin Pengelola dan Teknisi Lapangan.</p>
        </div>

        <div class="w-full lg:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <!-- Pencarian + Reset -->
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="Cari nama, email, atau nomor HP..."
                       class="min-h-[46px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] flex-1 min-w-0 sm:flex-none sm:w-64 bg-white">
                <button type="submit" class="min-h-[46px] px-4 py-2.5 bg-[#111827] hover:bg-black text-white rounded-xl text-sm font-bold cursor-pointer transition-colors">
                    Cari
                </button>
                @if(!empty($search))
                    <a href="{{ route('admin.users.index') }}"
                       class="min-h-[46px] inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm font-bold transition-colors text-decoration-none">
                        Reset
                    </a>
                @endif
            </form>

            <!-- Tombol Tambah Petugas Baru -->
            <button type="button"
                    onclick="openCreateUserModal()"
                    class="btn-cta-sheen min-h-[46px] px-5 py-2.5 bg-[#164236] hover:bg-[#103128] text-white rounded-xl text-sm sm:text-base font-bold cursor-pointer transition-colors inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Petugas Baru</span>
            </button>
        </div>
    </div>

    <!-- Error Validasi Jika Ada -->
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-[#FEE2E2] border-2 border-[#FCA5A5] text-[#B91C1C] text-sm sm:text-base font-semibold space-y-1">
            <p>Gagal menyimpan data petugas:</p>
            <ul class="list-disc list-inside text-sm font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- DAFTAR AKUN PETUGAS (LEBAR PENUH) -->
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <h2 class="text-sm font-bold text-[#374151] uppercase tracking-wider">
                Daftar Petugas Aktif ({{ $users->count() }})
            </h2>
            @if(!empty($search))
                <span class="text-sm text-[#374151]">
                    Hasil pencarian: <strong class="text-[#111827]">"{{ $search }}"</strong>
                </span>
            @endif
        </div>

        <div class="space-y-3">
            @forelse($users as $user)
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
                    <div>
                        <div class="flex items-center gap-2">
                            <strong class="text-base font-bold text-[#111827]">{{ $user->name }}</strong>
                            @if($user->id === auth()->id())
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]">Anda</span>
                            @endif
                        </div>
                        <span class="text-[#374151] font-mono block mt-1 text-sm">{{ $user->email }} &bull; {{ $user->phone ?? '-' }}</span>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-auto flex-wrap">
                        <span class="px-3 py-1 rounded-lg font-bold text-xs {{ $user->isAdmin() ? 'bg-[#EBF2EE] text-[#164236] border border-[#164236]/20' : 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]' }}">
                            {{ $user->isAdmin() ? 'Admin Pengelola' : 'Teknisi Lapangan' }}
                        </span>

                        <button type="button"
                                onclick="openEditUserModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->phone }}', '{{ $user->role }}')"
                                class="min-h-[44px] px-3.5 py-1.5 rounded-xl border-2 border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-bold transition-colors cursor-pointer text-xs sm:text-sm">
                            Edit
                        </button>

                        @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun petugas {{ addslashes($user->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] px-3.5 py-1.5 rounded-xl border-2 border-red-300 bg-white text-red-700 hover:bg-red-50 font-bold transition-colors cursor-pointer text-xs sm:text-sm">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-10 text-center text-[#374151] text-base font-medium">
                    Tidak ada akun petugas yang cocok dengan pencarian Anda.
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- MODAL TAMBAH PETUGAS BARU -->
<div id="modal-create-user" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <h3 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Tambah Petugas Baru</h3>
            <button type="button" onclick="closeCreateUserModal()" aria-label="Tutup modal tambah petugas" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Lengkap <span class="text-red-600">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Rahmat Hidayat" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Alamat Email <span class="text-red-600">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@servisac.com" class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label for="create-user-phone" class="block text-sm sm:text-base font-bold text-[#111827]">Nomor WhatsApp <span class="text-red-600" aria-hidden="true">*</span></label>
                <span id="create-user-phone-hint" class="block text-xs text-[#374151]">
                    Format: Hanya angka, diawali <strong>08</strong> (10–14 digit) atau <strong>628</strong> (maks. 15 digit). Contoh: <code class="font-mono">081234567890</code>
                </span>
                <input type="tel"
                       id="create-user-phone"
                       name="phone"
                       value="{{ old('phone') }}"
                       inputmode="numeric"
                       autocomplete="tel"
                       autocorrect="off"
                       autocapitalize="none"
                       spellcheck="false"
                       minlength="10"
                       maxlength="15"
                       pattern="(08[0-9]{8,12}|628[0-9]{8,12})"
                       aria-describedby="create-user-phone-hint"
                       data-error="create-user-phone-error"
                       required
                       placeholder="081234567890"
                       class="wa-phone-input w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono">
                <p id="create-user-phone-error" class="wa-phone-error text-xs font-semibold text-red-700 mt-1">
                    Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                </p>
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Peran Hak Akses <span class="text-red-600">*</span></label>
                <select name="role" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                    <option value="technician">Teknisi Lapangan</option>
                    <option value="admin">Admin Pengelola</option>
                </select>
            </div>

            <div class="space-y-1.5" x-data="{ showPassword: false }">
                <div class="flex items-center justify-between gap-2">
                    <label for="create-user-password" class="block text-sm sm:text-base font-bold text-[#111827]">
                        Kata Sandi <span class="text-red-600">*</span>
                    </label>
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-pressed="showPassword.toString()"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#164236] hover:text-[#103128] cursor-pointer">
                        <svg x-show="!showPassword" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                        <span x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
                <input :type="showPassword ? 'text' : 'password'"
                       id="create-user-password"
                       name="password"
                       autocomplete="new-password"
                       required
                       placeholder="Minimal 6 karakter"
                       class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                <button type="button" onclick="closeCreateUserModal()" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-cta-sheen w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm sm:text-base font-bold cursor-pointer transition-colors">
                    Simpan Akun Petugas
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PETUGAS -->
<div id="modal-edit-user" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#D6D3C9]">
            <h3 class="text-base sm:text-lg font-bold text-[#111827] leading-snug">Perbarui Akun Petugas</h3>
            <button type="button" onclick="closeEditUserModal()" aria-label="Tutup modal edit petugas" class="w-10 h-10 rounded-xl border border-[#D6D3C9] bg-white hover:bg-[#F6F5F0] text-[#374151] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-edit-user" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Nama Lengkap <span class="text-red-600">*</span></label>
                <input type="text" id="edit-user-name" name="name" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Alamat Email <span class="text-red-600">*</span></label>
                <input type="email" id="edit-user-email" name="email" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
            </div>

            <div class="space-y-1.5">
                <label for="edit-user-phone" class="block text-sm sm:text-base font-bold text-[#111827]">Nomor WhatsApp <span class="text-red-600" aria-hidden="true">*</span></label>
                <span id="edit-user-phone-hint" class="block text-xs text-[#374151]">
                    Format: Hanya angka, diawali <strong>08</strong> (10–14 digit) atau <strong>628</strong> (maks. 15 digit). Contoh: <code class="font-mono">081234567890</code>
                </span>
                <input type="tel"
                       id="edit-user-phone"
                       name="phone"
                       inputmode="numeric"
                       autocomplete="tel"
                       autocorrect="off"
                       autocapitalize="none"
                       spellcheck="false"
                       minlength="10"
                       maxlength="15"
                       pattern="(08[0-9]{8,12}|628[0-9]{8,12})"
                       aria-describedby="edit-user-phone-hint"
                       data-error="edit-user-phone-error"
                       required
                       placeholder="081234567890"
                       class="wa-phone-input w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white font-mono">
                <p id="edit-user-phone-error" class="wa-phone-error text-xs font-semibold text-red-700 mt-1">
                    Nomor WhatsApp harus berupa angka saja, diawali 08 (10–14 digit) atau 628 (11–15 digit).
                </p>
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm sm:text-base font-bold text-[#111827]">Peran Hak Akses <span class="text-red-600">*</span></label>
                <select id="edit-user-role" name="role" required class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                    <option value="technician">Teknisi Lapangan</option>
                    <option value="admin">Admin Pengelola</option>
                </select>
            </div>

            <div class="space-y-1.5" x-data="{ showPassword: false }">
                <div class="flex items-center justify-between gap-2">
                    <label for="edit-user-password" class="block text-sm sm:text-base font-bold text-[#111827]">
                        Ubah Kata Sandi
                    </label>
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-pressed="showPassword.toString()"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#164236] hover:text-[#103128] cursor-pointer">
                        <svg x-show="!showPassword" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                        <span x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
                <input :type="showPassword ? 'text' : 'password'"
                       id="edit-user-password"
                       name="password"
                       autocomplete="new-password"
                       placeholder="Kosongkan jika tidak ingin diubah"
                       class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-sm sm:text-base text-[#111827] outline-none focus:border-[#164236] bg-white">
                <span class="text-xs sm:text-sm text-[#374151] block">Isi hanya jika ingin mereset password akun ini.</span>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-[#D6D3C9]">
                <button type="button" onclick="closeEditUserModal()" class="w-full sm:w-auto min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-[#A8A29E] text-[#111827] text-sm sm:text-base font-bold hover:bg-[#F6F5F0] cursor-pointer">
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
    function openCreateUserModal() {
        document.getElementById('modal-create-user').classList.remove('hidden');
    }

    function closeCreateUserModal() {
        document.getElementById('modal-create-user').classList.add('hidden');
    }

    function openEditUserModal(id, name, email, phone, role) {
        document.getElementById('form-edit-user').action = '/admin/users/' + id;
        document.getElementById('edit-user-name').value = name;
        document.getElementById('edit-user-email').value = email;
        document.getElementById('edit-user-phone').value = phone;
        document.getElementById('edit-user-role').value = role;
        document.getElementById('edit-user-password').value = '';
        document.getElementById('modal-edit-user').classList.remove('hidden');
    }

    function closeEditUserModal() {
        document.getElementById('modal-edit-user').classList.add('hidden');
    }
</script>
@endsection
