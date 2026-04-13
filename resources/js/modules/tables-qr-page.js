export function initTablesQrPage() {
    const root = document.querySelector('[data-table-qr-page]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action="print-qr"]');

        if (!button) {
            return;
        }

        window.print();
    });
}
