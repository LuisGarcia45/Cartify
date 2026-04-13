export function initMenuCategoryPage() {
    const root = document.querySelector('[data-menu-category]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';

    const newModal = document.getElementById('newProductModal');
    const editModal = document.getElementById('editProductModal');
    const newForm = document.getElementById('newProductForm');
    const editForm = document.getElementById('editProductForm');
    const updateUrlTemplate = root.dataset.productUpdateUrlTemplate || '';

    function toggleStockField(checkboxId, wrapperId, inputId) {
        const checkbox = document.getElementById(checkboxId);
        const wrapper = document.getElementById(wrapperId);
        const input = document.getElementById(inputId);

        if (!checkbox || !wrapper || !input) {
            return;
        }

        const enabled = checkbox.checked;

        wrapper.classList.toggle('hidden', !enabled);
        input.disabled = !enabled;

        if (!enabled) {
            input.value = '';
        }
    }

    function openNewProductModal() {
        newForm?.reset();
        toggleStockField('newProductTracksStock', 'newProductStockWrapper', 'newProductStockQuantity');
        newModal?.classList.remove('hidden');
    }

    function closeNewProductModal() {
        newModal?.classList.add('hidden');
    }

    function openEditProductModal(button) {
        const id = button.getAttribute('data-product-id');
        const name = button.getAttribute('data-product-name') || '';
        const description = button.getAttribute('data-product-description') || '';
        const price = button.getAttribute('data-product-price') || '';
        const available = button.getAttribute('data-product-available') === '1';
        const tracksStock = button.getAttribute('data-product-tracks-stock') === '1';
        const stockQuantity = button.getAttribute('data-product-stock-quantity') || '';
        const directUrl = button.getAttribute('data-product-update-url') || '';

        document.getElementById('editProductName').value = name;
        document.getElementById('editProductDescription').value = description;
        document.getElementById('editProductPrice').value = price;
        document.getElementById('editProductAvailable').checked = available;
        document.getElementById('editProductTracksStock').checked = tracksStock;
        document.getElementById('editProductStockQuantity').value = stockQuantity;
        toggleStockField('editProductTracksStock', 'editProductStockWrapper', 'editProductStockQuantity');

        if (editForm) {
            editForm.action = directUrl || updateUrlTemplate.replace(':id', String(id || ''));
        }

        editModal?.classList.remove('hidden');
    }

    function closeEditProductModal() {
        editModal?.classList.add('hidden');
    }

    root.addEventListener('change', (event) => {
        const target = event.target;

        if (!(target instanceof HTMLInputElement)) {
            return;
        }

        if (target.id === 'newProductTracksStock') {
            toggleStockField('newProductTracksStock', 'newProductStockWrapper', 'newProductStockQuantity');
        }

        if (target.id === 'editProductTracksStock') {
            toggleStockField('editProductTracksStock', 'editProductStockWrapper', 'editProductStockQuantity');
        }
    });

    root.addEventListener('click', (event) => {
        const target = event.target.closest('[data-action]');

        if (!target) {
            return;
        }

        switch (target.dataset.action) {
            case 'open-new-product-modal':
                openNewProductModal();
                break;
            case 'close-new-product-modal':
                closeNewProductModal();
                break;
            case 'open-edit-product-modal':
                openEditProductModal(target);
                break;
            case 'close-edit-product-modal':
                closeEditProductModal();
                break;
            default:
                break;
        }
    });
}
