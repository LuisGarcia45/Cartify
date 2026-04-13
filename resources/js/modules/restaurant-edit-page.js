export function initRestaurantEditPage() {
    const root = document.querySelector('[data-restaurant-edit]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';

    const slugInput = document.getElementById('slug');
    const slugPreview = document.getElementById('slug-preview');
    const publicMenuUrl = document.getElementById('public-menu-url');

    slugInput?.addEventListener('input', () => {
        if (slugPreview) {
            slugPreview.textContent = slugInput.value || '…';
        }
    });

    root.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action="copy-public-menu-url"]');

        if (!button || !publicMenuUrl) {
            return;
        }

        try {
            await navigator.clipboard.writeText(publicMenuUrl.textContent || '');
            const originalText = button.textContent;
            button.textContent = 'Copiado';
            setTimeout(() => {
                button.textContent = originalText;
            }, 2000);
        } catch (error) {
            console.error('No se pudo copiar la URL pública:', error);
        }
    });
}
