export function initErrorOverlay() {
    const overlay = document.getElementById('app-error-overlay');

    if (!overlay || window.appErrorOverlayInitialized) {
        return;
    }

    window.appErrorOverlayInitialized = true;

    const messageEl = document.getElementById('app-error-overlay-message');
    const dismissBtn = document.getElementById('app-error-overlay-dismiss');

    function show(message) {
        if (messageEl && message) {
            messageEl.textContent = message;
        }

        overlay.classList.remove('pointer-events-none');
        overlay.style.opacity = '1';
        document.body.style.overflow = 'hidden';
        dismissBtn?.focus();
    }

    function hide() {
        overlay.style.opacity = '0';
        overlay.classList.add('pointer-events-none');
        document.body.style.overflow = '';
    }

    dismissBtn?.addEventListener('click', hide);

    overlay.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            hide();
        }
    });

    window.showErrorOverlay = show;
    window.hideErrorOverlay = hide;

    // --- Livewire 3 request failures ---
    document.addEventListener('livewire:initialized', () => {
        if (!window.Livewire || window.appErrorOverlayLivewireBound) {
            return;
        }

        window.appErrorOverlayLivewireBound = true;

        window.Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status >= 500) {
                    preventDefault();
                    show();
                }
            });
        });
    });

    // --- Axios interceptor for non-Livewire AJAX errors ---
    if (window.axios) {
        window.axios.interceptors.response.use(
            (response) => response,
            (error) => {
                const status = error?.response?.status;

                if (status >= 500) {
                    show();
                }

                return Promise.reject(error);
            }
        );
    }
}
