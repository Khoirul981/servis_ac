import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Toast notification store (registered before Alpine.start so directives can read it)
Alpine.store('toast', {
    toasts: [],
    maxToasts: 5,

    show(message, type = 'info', duration = 5000) {
        if (this.toasts.length >= this.maxToasts) {
            this.remove(this.toasts[0].id);
        }

        const id = 'toast-' + Date.now() + '-' + Math.floor(Math.random() * 1000);

        this.toasts.push({
            id,
            message,
            type,
            startedAt: Date.now(),
            duration,
        });

        setTimeout(() => this.remove(id), duration);
    },

    remove(id) {
        this.toasts = this.toasts.filter((t) => t.id !== id);
    },

    clear() {
        this.toasts = [];
    },
});

// Global helper usable from inline JS / other scripts
window.showToast = (message, type = 'info', duration = 5000) => {
    Alpine.store('toast').show(message, type, duration);
};

// Confirmation popup store (registered before Alpine.start so directives can read it)
Alpine.store('confirm', {
    active: null,

    show({ title, message, confirmLabel = 'Ya, hapus', cancelLabel = 'Batal', onConfirm, onCancel } = {}) {
        this.active = {
            id: 'confirm-' + Date.now(),
            title,
            message,
            confirmLabel,
            cancelLabel,
            onConfirm,
            onCancel,
        };
    },

    hide() {
        this.active = null;
    },

    confirm() {
        if (this.active && this.active.onConfirm) {
            this.active.onConfirm();
        }
        this.hide();
    },

    cancel() {
        if (this.active && this.active.onCancel) {
            this.active.onCancel();
        }
        this.hide();
    },
});

// Global helper usable from inline JS / other scripts
window.showConfirm = (options) => {
    Alpine.store('confirm').show(options);
};

Alpine.start();

// Konfirmasi submit formulir (ganti native confirm()).
// Form yang butuh konfirmasi diberi atribut data-confirm dengan JSON options.
window.confirmForm = (form, options = {}) => {
    const defaults = {
        title: options.title || 'Konfirmasi Aksi',
        message: options.message || 'Apakah Anda yakin ingin melanjutkan aksi ini?',
        confirmLabel: options.confirmLabel || 'Ya, lanjutkan',
        cancelLabel: options.cancelLabel || 'Batal',
    };

    window.showConfirm({
        ...defaults,
        ...options,
        onConfirm: () => {
            form.submit();
        },
    });
};

// Inisialisasi listener konfirmasi formulir global (dipanggil setelah Alpine.start)
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form) return;

    event.preventDefault();

    let options = {};
    try {
        options = JSON.parse(form.getAttribute('data-confirm') || '{}');
    } catch (e) {
        options = { message: form.getAttribute('data-confirm') };
    }

    window.confirmForm(form, options);
}, true);

// Toast kesalahan untuk permintaan AJAX/fetch yang gagal
window.showFetchError = (responseOrMessage, fallback = 'Terjadi kesalahan saat memproses permintaan.') => {
    let message = fallback;
    if (typeof responseOrMessage === 'string') {
        message = responseOrMessage;
    } else if (responseOrMessage && responseOrMessage.status) {
        message = fallback;
        if (responseOrMessage.status === 403) message = 'Anda tidak diizinkan melakukan aksi ini.';
        if (responseOrMessage.status === 404) message = 'Data yang Anda cari tidak ditemukan.';
        if (responseOrMessage.status === 422) message = 'Data yang diisi tidak valid. Mohon periksa kembali.';
        if (responseOrMessage.status >= 500) message = 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
    }
    window.showToast(message, 'error', 7000);
};
