export function initMenuIndexPage() {
    const root = document.querySelector('[data-menu-index]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';

    const newModal = document.getElementById('newCategoryModal');
    const editModal = document.getElementById('editCategoryModal');
    const editNameInput = document.getElementById('editCategoryName');
    const editForm = document.getElementById('editCategoryForm');
    const updateUrlTemplate = root.dataset.categoryUpdateUrlTemplate || '';

    function openNewCategoryModal() {
        newModal?.classList.remove('hidden');
    }

    function closeNewCategoryModal() {
        newModal?.classList.add('hidden');
    }

    function openEditCategoryModal(button) {
        const data = JSON.parse(button.getAttribute('data-category') || '{}');

        if (editNameInput) {
            editNameInput.value = data.name || '';
        }

        if (editForm) {
            editForm.action = updateUrlTemplate.replace('__ID__', String(data.id || ''));
        }

        editModal?.classList.remove('hidden');
    }

    function closeEditCategoryModal() {
        editModal?.classList.add('hidden');
    }

    root.addEventListener('click', (event) => {
        const target = event.target.closest('[data-action]');

        if (!target) {
            return;
        }

        switch (target.dataset.action) {
            case 'open-new-category-modal':
                openNewCategoryModal();
                break;
            case 'close-new-category-modal':
                closeNewCategoryModal();
                break;
            case 'open-edit-category-modal':
                openEditCategoryModal(target);
                break;
            case 'close-edit-category-modal':
                closeEditCategoryModal();
                break;
            default:
                break;
        }
    });
}
