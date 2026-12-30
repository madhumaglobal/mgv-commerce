import '../../../default/assets/js/storefront.js';

document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navPanel = document.querySelector('[data-nav-panel]');
    navToggle?.addEventListener('click', () => {
        navPanel?.classList.toggle('hidden');
    });
});
