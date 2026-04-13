export function initDashboardPage() {
    const root = document.querySelector('[data-dashboard-page]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';
    const publicUrl = document.getElementById('dashboard-public-url');

    root.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action="copy-dashboard-public-url"]');

        if (!button || !publicUrl) {
            return;
        }

        try {
            await navigator.clipboard.writeText(publicUrl.textContent || '');
            const originalText = button.textContent;
            button.textContent = 'Copiado';
            setTimeout(() => {
                button.textContent = originalText;
            }, 2000);
        } catch (error) {
            console.error('No se pudo copiar el enlace público:', error);
        }
    });
}
