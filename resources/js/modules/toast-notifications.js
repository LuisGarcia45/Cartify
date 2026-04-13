export function initToastNotifications() {
    const container = document.getElementById('app-toast-container');

    if (!container || window.appToastSystemInitialized) {
        return;
    }

    window.appToastSystemInitialized = true;

    const palette = {
        success: 'bg-emerald-600',
        error: 'bg-red-600',
        info: 'bg-blue-700',
        warning: 'bg-sky-500 text-slate-950',
    };

    let lastToastKey = null;
    let lastToastAt = 0;
    const initialToasts = JSON.parse(container.dataset.initialToasts || '[]');

    function normalizePayload(payload) {
        if (Array.isArray(payload)) {
            return payload[0] || {};
        }

        return payload || {};
    }

    function showAppToast(payload) {
        const detail = normalizePayload(payload);
        const type = detail.type || 'info';
        const message = detail.message || '';

        if (!message) {
            return;
        }

        const now = Date.now();
        const toastKey = `${type}:${message}`;

        if (lastToastKey === toastKey && now - lastToastAt < 500) {
            return;
        }

        lastToastKey = toastKey;
        lastToastAt = now;

        const toast = document.createElement('div');
        toast.className = `pointer-events-auto rounded-2xl px-4 py-3 text-sm font-medium text-white shadow-xl ${palette[type] || palette.info}`;
        toast.textContent = message;
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';

        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            setTimeout(() => toast.remove(), 250);
        }, 2800);
    }

    window.showAppToast = showAppToast;

    document.addEventListener('livewire:initialized', () => {
        if (!window.Livewire || window.appToastLivewireBound) {
            return;
        }

        window.appToastLivewireBound = true;
        window.Livewire.on('notify', (payload) => showAppToast(payload));
    });

    if (Array.isArray(initialToasts) && initialToasts.length > 0) {
        initialToasts.forEach((toast, index) => {
            setTimeout(() => showAppToast(toast), index * 180);
        });
    }
}
