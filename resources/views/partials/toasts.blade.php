{{--
  Toastbox: notifikasi toast untuk feedback pengguna.
  - Render flash session (success/error/warning/info) sebagai toast saat muat halaman.
  - Render toast kesalahan validasi ketika $errors ada (tangkap semua gagal formulir).
  - Tersedia secara global via window.showToast(message, type, duration)
    untuk notifikasi interaktif (contoh: setelah aksi AJAX/fetch).
--}}
<div
    x-data="{ labels: { success: 'Berhasil', error: 'Gagal', warning: 'Peringatan', info: 'Info' } }"
    x-init="
        @foreach (['success', 'error', 'warning', 'info'] as $type)
            @if (session($type))
                window.showToast?.({{ json_encode(session($type), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}, '{{ $type }}', 5000);
            @endif
        @endforeach
        @if ($errors->any())
            window.showToast?.('Mohon periksa kembali isian formulir. Ada {{ $errors->count() }} kesalahan yang perlu diperbaiki.', 'error', 7000);
        @endif
    "
>
    <div class="toasts-container" aria-live="polite" aria-atomic="true" role="alert"
         x-if="Alpine.store('toast')">
        <template x-for="toast in Alpine.store('toast').toasts" :key="toast.id">
            <div
                x-show="true"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-x-[100%] translate-y-[-4px]"
                x-transition:enter-end="opacity-100 translate-x-0 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-[120%]"
                :data-type="toast.type"
                class="toast"
            >
                <div class="toast-icon flex items-center justify-center">
                    <svg x-show="toast.type === 'success'" class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg x-show="toast.type === 'error'" class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg x-show="toast.type === 'warning'" class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <svg x-show="toast.type === 'info'" class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="toast-body">
                    <p class="toast-title" x-text="labels[toast.type] || 'Info'"></p>
                    <p class="toast-message" x-text="toast.message"></p>
                </div>
                <button type="button" @click="Alpine.store('toast').remove(toast.id)" class="toast-close" aria-label="Tutup notifikasi">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </template>
    </div>
</div>
