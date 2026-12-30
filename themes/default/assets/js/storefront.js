const capitalizeLabel = (text) => {
    const value = text.trim();

    if (/^[a-z][-/]/.test(value)) {
        return value;
    }

    const match = value.match(/^([^\p{L}]*)(\p{Ll})(.*)$/u);

    return match ? `${match[1]}${match[2].toUpperCase()}${match[3]}` : value;
};

const isDesktop = () => window.matchMedia('(min-width: 64rem)').matches;

function initNavigation() {
    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog || event.target.closest('[data-drawer-close]')) {
                dialog.close();
            }
        });
    });

    document.querySelectorAll('[data-drawer-open]').forEach((opener) => {
        const drawer = document.getElementById(opener.dataset.drawerOpen);
        opener.addEventListener('click', () => {
            drawer.showModal();
            opener.setAttribute('aria-expanded', 'true');
        });
        drawer.addEventListener('close', () => {
            opener.setAttribute('aria-expanded', 'false');
            opener.focus();
        });
    });

    document.querySelectorAll('[data-disclosure]').forEach((button) => {
        const panel = document.getElementById(button.dataset.disclosure);
        const set = (open) => {
            panel.hidden = ! open;
            button.setAttribute('aria-expanded', String(open));
        };
        button.addEventListener('click', () => {
            set(panel.hidden);
            if (! panel.hidden) {
                panel.querySelector('[data-autofocus]')?.focus();
            }
        });
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                set(false);
                button.focus();
            }
        });
    });

    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');
        const set = (open) => {
            dropdown.toggleAttribute('data-open', open);
            dropdown.toggleAttribute('data-closed', ! open);
            toggle.setAttribute('aria-expanded', String(open));
        };
        toggle.addEventListener('click', () => set(! dropdown.hasAttribute('data-open')));
        dropdown.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                set(false);
                toggle.focus();
            }
        });
        dropdown.addEventListener('focusout', (event) => {
            if (! dropdown.contains(event.relatedTarget)) {
                dropdown.removeAttribute('data-closed');
                dropdown.removeAttribute('data-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        dropdown.addEventListener('mouseenter', () => dropdown.removeAttribute('data-closed'));
        document.addEventListener('click', (event) => {
            if (! dropdown.contains(event.target)) {
                dropdown.removeAttribute('data-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.querySelector('[data-color-toggle]')?.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem('mgv-color-mode', dark ? 'dark' : 'light');
        } catch {
            // Storage can be unavailable in private browsing.
        }
    });

    if (document.documentElement.dataset.colorMode === 'device') {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
            document.documentElement.classList.toggle('dark', event.matches);
        });
    }

    const top = document.querySelector('[data-back-to-top]');
    if (top) {
        const update = () => { top.hidden = window.scrollY < 600; };
        window.addEventListener('scroll', update, { passive: true });
        top.addEventListener('click', () => window.scrollTo({ top: 0 }));
        update();
    }
}

function initFilters() {
    document.querySelectorAll('[data-auto-submit]').forEach((field) => {
        field.addEventListener('change', () => field.form?.requestSubmit());
    });

    const panel = document.querySelector('[data-filters-panel]');
    if (! panel) {
        return;
    }

    const backdrop = document.querySelector('[data-filters-backdrop]');
    const opener = document.querySelector('[data-filters-open]');
    const close = panel.querySelector('[data-filters-close]');
    const form = panel.querySelector('[data-filters-form]');

    const set = (open) => {
        panel.toggleAttribute('data-open', open);
        backdrop.hidden = ! open;
        opener.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('overflow-hidden', open);
        (open ? close : opener).focus();
    };

    opener.addEventListener('click', () => set(true));
    close.addEventListener('click', () => set(false));
    backdrop.addEventListener('click', () => set(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.hasAttribute('data-open')) {
            set(false);
        }
    });

    form.addEventListener('change', (event) => {
        if (isDesktop() && ['radio', 'checkbox', 'select-one'].includes(event.target.type)) {
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', () => {
        [...form.elements].forEach((field) => {
            if (field.name && field.value === '') {
                field.disabled = true;
            }
        });
    });
    window.addEventListener('pageshow', () => {
        [...form.elements].forEach((field) => { field.disabled = false; });
    });

}

function initProduct() {
    const gallery = document.querySelector('[data-product-gallery]');
    const main = gallery?.querySelector('[data-gallery-main]');
    gallery?.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            main.src = thumb.dataset.src;
            main.alt = thumb.dataset.alt;
            gallery.querySelectorAll('[data-gallery-thumb]').forEach((other) => other.setAttribute('aria-pressed', String(other === thumb)));
        });
    });

    const lightbox = document.querySelector('[data-lightbox]');
    gallery?.querySelector('[data-gallery-zoom]')?.addEventListener('click', () => {
        const image = lightbox.querySelector('[data-lightbox-image]');
        image.src = main.src;
        image.alt = main.alt;
        lightbox.showModal();
    });

    const selector = document.querySelector('[data-variant-selector]');
    selector?.querySelectorAll('[data-variant-option]').forEach((button) => {
        button.addEventListener('click', () => {
            const available = button.dataset.available === '1';
            selector.querySelectorAll('[data-variant-option]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            document.querySelectorAll('[data-variant-price]').forEach((price) => { price.textContent = button.dataset.price; });

            const compare = document.querySelector('[data-variant-compare]');
            if (compare) {
                compare.textContent = button.dataset.compare;
                compare.hidden = ! button.dataset.compare;
            }

            const stock = document.querySelector('[data-variant-stock]');
            stock.textContent = button.dataset.stockLabel;
            stock.dataset.available = button.dataset.available;

            document.querySelector('[data-variant-sku]').textContent = button.dataset.sku;

            const input = document.querySelector('[data-add-to-cart] input[data-variant-id]');
            if (input) {
                input.value = button.dataset.variantId;
            }
            document.querySelectorAll('[data-add-to-cart], [data-sticky-cart]').forEach((element) => { element.hidden = ! available; });
        });
    });

    document.querySelectorAll('[data-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input');
        stepper.querySelectorAll('[data-step]').forEach((button) => {
            button.addEventListener('click', () => {
                const min = Number(input.min || 0);
                const max = Number(input.max || 999);
                const next = Number(input.value || 0) + Number(button.dataset.step);
                input.value = String(Math.round(Math.min(max, Math.max(min, next)) * 1000) / 1000);
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });

    document.querySelectorAll('[data-tabs]').forEach((group) => {
        const tabs = [...group.querySelectorAll('[role="tab"]')];
        const select = (tab) => {
            tabs.forEach((other) => {
                const active = other === tab;
                other.setAttribute('aria-selected', String(active));
                other.tabIndex = active ? 0 : -1;
                document.getElementById(other.getAttribute('aria-controls')).hidden = ! active;
            });
        };
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => select(tab));
            tab.addEventListener('keydown', (event) => {
                const offset = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (offset) {
                    const next = tabs[(index + offset + tabs.length) % tabs.length];
                    select(next);
                    next.focus();
                }
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('select option').forEach((option) => {
        option.textContent = capitalizeLabel(option.textContent);
    });

    document.querySelectorAll('[data-hides]').forEach((toggle) => {
        const target = document.getElementById(toggle.dataset.hides);
        const update = () => { target.hidden = toggle.checked; };
        toggle.addEventListener('change', update);
        update();
    });

    initNavigation();
    initFilters();
    initProduct();
});
