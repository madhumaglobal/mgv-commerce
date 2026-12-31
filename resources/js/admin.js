import { initAppearance } from './appearance';
import { initStorefrontMenu } from './storefront-menu';
import { initCounterCustomer } from './counter-customer';
import { initLineItems } from './line-items';
import { initPurchaseSupplier } from './purchase-supplier';
import { enhanceSelects } from './searchable-select';

document.addEventListener('DOMContentLoaded', () => {
    enhanceSelects();
    initLineItems();
    initCounterCustomer();
    initPurchaseSupplier();
    initSoldByPricing();
    initAppearance();
    initStorefrontMenu();

    document.querySelectorAll('select[data-fills]').forEach((select) => {
        select.addEventListener('change', () => {
            const target = document.getElementById(select.dataset.fills);
            const value = select.selectedOptions[0]?.dataset.fillValue;

            if (target && value) {
                target.value = value;
            }
        });
    });

    document.querySelectorAll('[data-sortable]').forEach((list) => {
        const refresh = () => {
            const items = [...list.querySelectorAll('[data-sortable-item]')];

            items.forEach((item, index) => {
                item.querySelector('[data-sortable-move="up"]')?.toggleAttribute('disabled', index === 0);
                item.querySelector('[data-sortable-move="down"]')?.toggleAttribute('disabled', index === items.length - 1);
            });
        };

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-sortable-move]');
            const item = button?.closest('[data-sortable-item]');

            if (! item) {
                return;
            }

            if (button.dataset.sortableMove === 'up') {
                item.previousElementSibling?.before(item);
            } else {
                item.nextElementSibling?.after(item);
            }

            refresh();
            button.focus();
        });

        refresh();
    });

    const body = document.body;
    const sidebar = document.querySelector('[data-admin-sidebar]');
    const overlay = document.querySelector('[data-admin-overlay]');
    const openers = document.querySelectorAll('[data-admin-sidebar-open]');
    const closers = document.querySelectorAll('[data-admin-sidebar-close]');

    const openSidebar = () => {
        sidebar?.classList.remove('-translate-x-full');
        overlay?.classList.remove('hidden');
        body.classList.add('overflow-hidden');
    };

    const closeSidebar = () => {
        sidebar?.classList.add('-translate-x-full');
        overlay?.classList.add('hidden');
        body.classList.remove('overflow-hidden');
    };

    openers.forEach((el) => el.addEventListener('click', openSidebar));
    closers.forEach((el) => el.addEventListener('click', closeSidebar));
    overlay?.addEventListener('click', closeSidebar);

    const collapseStorageKey = 'mgv.admin.sidebar.collapsed';
    const collapseButtons = document.querySelectorAll('[data-admin-sidebar-collapse], [data-admin-sidebar-expand]');
    const desktopNav = window.matchMedia('(min-width: 1024px)');
    const sidebarTooltip = document.querySelector('[data-admin-sidebar-tooltip]');
    let sidebarTooltipTarget = null;

    const isCollapsed = () => document.documentElement.classList.contains('admin-sidebar-collapsed');

    const hideSidebarTooltip = () => {
        sidebarTooltipTarget = null;
        sidebarTooltip?.classList.add('hidden');
    };

    const showSidebarTooltip = (target) => {
        if (! sidebarTooltip || ! isCollapsed() || ! desktopNav.matches) {
            hideSidebarTooltip();
            return;
        }

        const label = target.getAttribute('data-admin-sidebar-label');

        if (! label) {
            hideSidebarTooltip();
            return;
        }

        sidebarTooltipTarget = target;
        sidebarTooltip.textContent = label;
        sidebarTooltip.classList.remove('hidden');

        const positionTooltip = () => {
            if (sidebarTooltipTarget !== target) {
                return;
            }

            const rect = target.getBoundingClientRect();
            const tooltipRect = sidebarTooltip.getBoundingClientRect();
            const top = Math.min(
                Math.max(rect.top + (rect.height / 2) - (tooltipRect.height / 2), 8),
                window.innerHeight - tooltipRect.height - 8,
            );
            const left = Math.min(rect.right + 10, window.innerWidth - tooltipRect.width - 8);

            sidebarTooltip.style.top = `${top}px`;
            sidebarTooltip.style.left = `${left}px`;
        };

        positionTooltip();
        requestAnimationFrame(positionTooltip);
    };

    const bindSidebarTooltip = (target) => {
        target.addEventListener('mouseenter', () => showSidebarTooltip(target));
        target.addEventListener('mouseleave', hideSidebarTooltip);
        target.addEventListener('focus', () => showSidebarTooltip(target));
        target.addEventListener('blur', hideSidebarTooltip);
    };

    document.querySelectorAll('[data-admin-sidebar-label]').forEach(bindSidebarTooltip);
    sidebar?.querySelector('nav')?.addEventListener('scroll', hideSidebarTooltip, { passive: true });
    window.addEventListener('scroll', hideSidebarTooltip, { passive: true });

    const syncCollapseControls = () => {
        const collapsed = isCollapsed();

        document.querySelectorAll('[data-admin-sidebar-collapse]').forEach((button) => {
            const label = collapsed ? 'Maximize navigation' : 'Minimize navigation';
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            button.setAttribute('aria-label', label);
            button.setAttribute('data-admin-sidebar-label', label);
        });

        if (! collapsed) {
            hideSidebarTooltip();
        } else if (sidebarTooltipTarget) {
            showSidebarTooltip(sidebarTooltipTarget);
        }
    };

    const setCollapsed = (collapsed) => {
        const next = collapsed && desktopNav.matches;
        document.documentElement.classList.toggle('admin-sidebar-collapsed', next);

        try {
            localStorage.setItem(collapseStorageKey, collapsed ? '1' : '0');
        } catch (error) {}

        syncCollapseControls();
    };

    collapseButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setCollapsed(button.hasAttribute('data-admin-sidebar-expand') ? false : ! isCollapsed());
        });
    });

    desktopNav.addEventListener('change', () => {
        let collapsed = false;

        try {
            collapsed = localStorage.getItem(collapseStorageKey) === '1';
        } catch (error) {}

        document.documentElement.classList.toggle('admin-sidebar-collapsed', collapsed && desktopNav.matches);
        syncCollapseControls();
    });

    syncCollapseControls();

    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        const trigger = root.querySelector('[data-dropdown-trigger]');
        const menu = root.querySelector('[data-dropdown-menu]');

        if (! trigger || ! menu) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = ! menu.classList.contains('hidden');
            document.querySelectorAll('[data-dropdown-menu]').forEach((item) => item.classList.add('hidden'));
            menu.classList.toggle('hidden', open);
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((item) => item.classList.add('hidden'));
    });

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const id = trigger.getAttribute('data-modal-open');
            document.querySelector(`[data-modal="${id}"]`)?.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            trigger.closest('[data-modal]')?.classList.add('hidden');
        });
    });

    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (! button) {
                return;
            }
            button.disabled = true;
            button.dataset.originalText = button.innerHTML;
            button.innerHTML = button.dataset.loadingText || 'Saving…';
        });
    });

    const chartRoot = document.querySelector('[data-sales-chart]');
    const canvas = document.getElementById('mgv-sales-chart');

    if (chartRoot && canvas) {
        const labels = JSON.parse(chartRoot.getAttribute('data-labels') || '[]');
        const values = JSON.parse(chartRoot.getAttribute('data-values') || '[]').map(Number);
        drawSalesChart(canvas, labels, values);
    }
});

function initSoldByPricing() {
    const select = document.querySelector('select[name="sold_by"]');
    const unitSelect = document.querySelector('select[name="weight_unit"]');
    const unitField = document.querySelector('[data-weight-unit]');

    if (! select) {
        return;
    }

    const apply = () => {
        const weight = select.value === 'weight';
        const selectedUnit = unitSelect?.selectedOptions[0]?.dataset.symbol || unitSelect?.value || 'kg';
        const unit = selectedUnit.charAt(0).toUpperCase() + selectedUnit.slice(1);

        unitField?.classList.toggle('hidden', ! weight);
        document.querySelectorAll('[data-piece-price]').forEach((field) => {
            field.classList.toggle('hidden', weight);
        });
        document.querySelectorAll('[data-weight-price-note]').forEach((note) => {
            note.classList.toggle('hidden', ! weight);
        });
        document.querySelectorAll('[data-price-field]').forEach((field) => {
            const label = field.querySelector('label');

            if (label) {
                label.textContent = weight
                    ? (field.dataset.weightLabel || '').replaceAll('{unit}', unit)
                    : field.dataset.pieceLabel;
            }
        });
    };

    select.addEventListener('change', apply);
    unitSelect?.addEventListener('change', apply);
    apply();
}

function drawSalesChart(canvas, labels, values) {
    const ctx = canvas.getContext('2d');
    const dpr = window.devicePixelRatio || 1;
    const width = canvas.clientWidth || 640;
    const height = canvas.height || 220;

    canvas.width = width * dpr;
    canvas.height = height * dpr;
    ctx.scale(dpr, dpr);

    const padding = { top: 16, right: 12, bottom: 36, left: 40 };
    const chartW = width - padding.left - padding.right;
    const chartH = height - padding.top - padding.bottom;
    const max = Math.max(...values, 1);

    ctx.clearRect(0, 0, width, height);
    ctx.strokeStyle = '#e2e8f0';
    ctx.lineWidth = 1;

    for (let i = 0; i <= 4; i++) {
        const y = padding.top + (chartH / 4) * i;
        ctx.beginPath();
        ctx.moveTo(padding.left, y);
        ctx.lineTo(padding.left + chartW, y);
        ctx.stroke();
    }

    const barGap = 4;
    const barWidth = Math.max((chartW / values.length) - barGap, 2);

    values.forEach((value, index) => {
        const x = padding.left + index * (barWidth + barGap);
        const barHeight = (value / max) * chartH;
        const y = padding.top + chartH - barHeight;

        ctx.fillStyle = value > 0 ? '#0f766e' : '#cbd5e1';
        ctx.fillRect(x, y, barWidth, Math.max(barHeight, 1));

        if (index % 2 === 0 || values.length <= 8) {
            ctx.fillStyle = '#64748b';
            ctx.font = '10px Instrument Sans, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(labels[index] || '', x + barWidth / 2, height - 12);
        }
    });
}
