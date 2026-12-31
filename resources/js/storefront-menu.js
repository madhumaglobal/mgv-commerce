export function initStorefrontMenu() {
    const form = document.querySelector('[data-storefront-menu]');

    if (! form) {
        return;
    }

    const type = form.querySelector('[data-menu-add-type]');

    const sync = () => {
        form.querySelectorAll('[data-menu-add-target]').forEach((field) => {
            field.classList.toggle('hidden', field.dataset.menuAddTarget !== type.value);
        });
    };

    type?.addEventListener('change', sync);
    sync();

    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-sortable-item]').forEach((item, index) => {
            item.querySelectorAll('[data-menu-field]').forEach((field) => {
                field.name = `items[${index}][${field.dataset.menuField}]`;
            });
        });
    });
}
