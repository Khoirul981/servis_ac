@extends('layouts.app', ['title' => 'Masuk Petugas - Herlink'])

@section('content')
<div class="max-w-md mx-auto pt-2 sm:pt-6">
    <!-- Tombol Kembali ke Formulir Pemesanan (Jelas di Atas) -->
    <div class="mb-4">
        <a href="{{ route('home') }}"
           class="min-h-[46px] px-4 py-2.5 rounded-xl border-2 border-[#164236] bg-white hover:bg-[#EBF2EE] text-sm sm:text-base font-bold text-[#164236] inline-flex items-center gap-2 shadow-xs transition-colors text-decoration-none">
            &larr; Kembali ke Formulir Pemesanan
        </a>
    </div>

    <div class="bg-white rounded-2xl border-2 border-[#D6D3C9] p-6 sm:p-8 shadow-sm">
        
        <!-- Header -->
        <div class="text-center mb-6 space-y-2.5">
            <div class="w-20 h-20 mx-auto rounded-full bg-white p-1 border-2 border-[#D6D3C9] shadow-xs overflow-hidden">
                <img src="{{ asset('images/posyantek.png') }}" alt="Logo Forum Posyantek Kota Bekasi" class="w-full h-full object-contain rounded-full">
            </div>
            <span class="inline-block bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C] text-xs font-bold px-3 py-1 rounded-full">
                Akses Petugas
            </span>
            <h1 class="text-2xl font-bold text-[#111827]">Masuk ke Sistem</h1>
            <p class="text-base text-[#374151]">Khusus Admin Pengelola dan Teknisi Lapangan</p>
        </div>

        <!-- Form Login -->
        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <!-- Input Login (Email atau HP) -->
            <div class="space-y-1.5">
                <label for="login" class="block text-base font-bold text-[#111827]">
                    Alamat Email atau Nomor WhatsApp
                </label>
                <input type="text" 
                       name="login" 
                       id="login" 
                       value="{{ old('login') }}" 
                       required 
                       autofocus
                       placeholder="Contoh: admin@servisac.com atau 081234567890" 
                       class="w-full min-h-[50px] px-4 py-3 bg-white border-2 {{ $errors->has('login') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
                @error('login')
                    <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <!-- Input Password -->
            <div class="space-y-1.5" x-data="{ show: false }">
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-base font-bold text-[#111827]">
                        Kata Sandi
                    </label>
                    <button type="button" 
                            @click="show = !show" 
                            tabindex="-1"
                            class="text-sm font-semibold text-[#164236] hover:underline cursor-pointer">
                        <span x-text="show ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
                <input :type="show ? 'text' : 'password'" 
                       name="password" 
                       id="password" 
                       required 
                       placeholder="Masukkan kata sandi akun" 
                       class="w-full min-h-[50px] px-4 py-3 bg-white border-2 {{ $errors->has('password') ? 'border-red-500 bg-red-50' : 'border-[#A8A29E]' }} rounded-xl text-[#111827] text-base placeholder-[#6B7280] focus:outline-none focus:border-[#164236] focus:ring-2 focus:ring-[#164236]/20">
                @error('password')
                    <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <!-- Ingat Saya -->
            <div class="flex items-center justify-between py-1">
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="w-5 h-5 rounded accent-[#164236] border-[#A8A29E]">
                    <span class="text-base font-normal text-[#374151]">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <!-- Tombol Submit -->
            <button type="submit" 
                    class="w-full min-h-[54px] py-3 px-6 bg-[#164236] hover:bg-[#103128] text-white font-bold text-base rounded-xl transition-colors focus:ring-2 focus:ring-[#164236] focus:ring-offset-2 flex items-center justify-center cursor-pointer">
                Masuk Sekarang
            </button>
        </form>

        <!-- Akun Demo Cepat (Quick Fill) untuk Pengujian -->
        <div class="mt-6 pt-5 border-t border-[#D6D3C9]" x-data>
            <p class="text-xs font-bold text-[#374151] uppercase tracking-wider mb-3 text-center">Akun Uji Coba Cepat (Klik untuk Isi):</p>
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" 
                        @click="document.getElementById('login').value = 'admin@servisac.com'; document.getElementById('password').value = 'password123';"
                        class="min-h-[54px] p-3 rounded-xl border-2 border-[#D6D3C9] bg-[#F6F5F0] hover:bg-[#EBF2EE] hover:border-[#164236] text-left transition-colors cursor-pointer">
                    <span class="block text-sm font-bold text-[#111827]">Admin</span>
                    <span class="block text-xs text-[#374151] truncate">admin@servisac.com</span>
                </button>
                <button type="button" 
                        @click="document.getElementById('login').value = 'budi@servisac.com'; document.getElementById('password').value = 'password123';"
                        class="min-h-[54px] p-3 rounded-xl border-2 border-[#D6D3C9] bg-[#F6F5F0] hover:bg-[#EBF2EE] hover:border-[#164236] text-left transition-colors cursor-pointer">
                    <span class="block text-sm font-bold text-[#111827]">Teknisi Budi</span>
                    <span class="block text-xs text-[#374151] truncate">budi@servisac.com</span>
                </button>
            </div>
        </div>

    </div>
</div>
@endsection
