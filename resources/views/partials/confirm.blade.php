{{--
  Konfirmasi Popup: dialog modal untuk konfirmasi aksi pengguna (hapus, batalkan, dsb).
  - Dikendalikan via Alpine store 'confirm' (lihat resources/js/app.js)
  - Panggil dengan window.showConfirm({ title, message, confirmLabel, cancelLabel, onConfirm, onCancel })
--}}
<div
    x-data="{ }"
    x-if="Alpine.store('confirm')"
>
    <div
        x-show="Alpine.store('confirm').active !== null"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="confirm-backdrop fixed inset-0 z-60 flex items-center justify-center"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-title"
        @click.self="Alpine.store('confirm').hide()"
        @keydown.escape="Alpine.store('confirm').hide()"
    >
        <div class="confirm-modal w-full max-w-xs max-h-[90vh] flex flex-col overflow-hidden">
            <button
                type="button"
                @click="Alpine.store('confirm').hide()"
                class="confirm-close-btn"
                aria-label="Tutup konfirmasi"
            >
                <span aria-hidden="true">&times;</span>
                <span class="sr-only">Tutup konfirmasi</span>
            </button>

            <div class="confirm-header p-5 pb-3 flex items-center gap-3">
                <div class="confirm-icon flex items-center justify-center w-6 h-6 rounded bg-red-50 text-red-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.36.37 2.9.867 4.028l2.75 2.75c.176.176.428.257.732.257h.589c.839 0 1.29-.448 1.485-.74l1.849-2.011c.729-.794 1.468-1.733 2.107-2.512a3.506 3.506 0 0 1 4.726 0c.818.818 1.482 1.841 2.045 2.621l1.849 2.011c.195.292.646.74 1.484.74h.589c.305 0 .556-.081.732-.257l2.75-2.75c.497-1.128 1.733-2.668.867-4.028a2.26 2.26 0 0 0-2.003-2.227c-1.73-.123-2.379.877-2.027 2.217l-.001.012-.012.001-.028.03c-.849.945-1.951 1.39-3.076 1.39h-.59c-1.126 0-2.228-.445-3.077-1.39l-.028-.03c-.229-.256-.368-.49-.408-.577a2.27 2.27 0 0 0-1.6-1.294c-1.07-.769-.297-2.34.376-2.227l2.75 2.75c.176.176.428.257.732.257h.589c.839 0 1.29-.448 1.485-.74l1.849-2.011c.729-.794 1.468-1.733 2.107-2.512a3.506 3.506 0 0 1 4.726 0c.818.818 1.482 1.841 2.045 2.621l1.849 2.011c.195.292.646.74 1.484.74h.589c.305 0 .556-.081.732-.257l2.75-2.75c.497-1.128 1.733-2.668.867-4.028a2.26 2.26 0 0 0-2.003-2.227c-1.73-.123-2.379.877-2.027 2.217l-.001.012-.012.001-.028.03c-.849.945-1.951 1.39-3.076 1.39h-.59c-1.126 0-2.228-.445-3.077-1.39l-.028-.03c-.229-.256-.368-.49-.408-.577a2.27 2.27 0 0 0-1.6-1.294c-1.07-.769-.297-2.34.376-2.227z" />
                    </svg>
                </div>
                <h3 id="confirm-title" class="confirm-title text-lg font-bold text-[#111827]" x-text="Alpine.store('confirm').active.title"></h3>
            </div>

            <div class="confirm-body p-5 pt-0 text-[#4B5563] text-sm leading-relaxed" x-text="Alpine.store('confirm').active.message"></div>

            <div class="confirm-actions p-5 pt-0 border-t border-gray-100 flex justify-end gap-3">
                <button
                    type="button"
                    @click="Alpine.store('confirm').cancel()"
                    class="confirm-btn confirm-btn-cancel px-5 py-1.5 bg-gray-100 text-gray-700 border border-gray-200 rounded-lg hover:bg-gray-200 hover:text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#1E3E34] focus:ring-offset-2 transition-colors"
                >
                    <span x-text="Alpine.store('confirm').active.cancelLabel || 'Batal'"></span>
                </button>
                <button
                    type="button"
                    @click="Alpine.store('confirm').confirm()"
                    class="confirm-btn confirm-btn-confirm px-5 py-1.5 bg-[#1E3E34] text-white rounded-lg hover:bg-[#142B24] focus:outline-none focus:ring-2 focus:ring-[#1E3E34] focus:ring-offset-2 transition-colors"
                >
                    <span x-text="Alpine.store('confirm').active.confirmLabel || 'Ya, hapus'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
