export function initAppearance() {
    const root = document.querySelector('[data-appearance]');

    if (! root) {
        return;
    }

    const form = root.querySelector('[data-appearance-form]');
    const frame = root.querySelector('[data-preview-frame]');
    const stage = root.querySelector('[data-preview-stage]');
    const status = root.querySelector('[data-preview-status]');
    const presets = JSON.parse(root.dataset.presets || '{}');
    let device = 'desktop';
    let palette = 'light';
    let timer = null;
    let pending = null;
    let scroll = 0;

    const fit = () => {
        const width = device === 'mobile' ? 390 : 1280;
        const scale = Math.min(1, stage.clientWidth / width);

        frame.style.width = `${width}px`;
        frame.style.height = `${stage.clientHeight / scale}px`;
        frame.style.transform = `scale(${scale})`;
        frame.style.left = `${(stage.clientWidth - width * scale) / 2}px`;
    };

    const refresh = async () => {
        const body = new FormData(form);
        body.delete('_method');

        if (palette === 'dark' && root.querySelector('[data-appearance-panel="style"]').dataset.active !== 'false') {
            body.set('preview_mode', 'dark');
        }

        pending?.abort();
        pending = new AbortController();
        status.textContent = 'Updating…';

        try {
            const response = await fetch(root.dataset.previewUrl, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
                signal: pending.signal,
            });

            if (! response.ok) {
                throw new Error(String(response.status));
            }

            scroll = frame.contentWindow?.scrollY ?? 0;
            frame.srcdoc = await response.text();
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = 'Preview could not be updated.';
            }
        }
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, 350);
    };

    frame.addEventListener('load', () => {
        const doc = frame.contentDocument;
        frame.contentWindow?.scrollTo(0, scroll);
        doc?.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                event.preventDefault();
            }
        });
        doc?.addEventListener('submit', (event) => event.preventDefault());
    });

    root.querySelectorAll('[data-appearance-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            root.querySelectorAll('[data-appearance-tab]').forEach((other) => other.setAttribute('aria-selected', String(other === tab)));
            root.querySelectorAll('[data-appearance-panel]').forEach((panel) => {
                const active = panel.dataset.appearancePanel === tab.dataset.appearanceTab;
                panel.dataset.active = String(active);
                panel.classList.toggle('hidden', ! active);
                if (panel.classList.contains('flex-col')) {
                    panel.classList.toggle('flex', active);
                }
            });
            schedule();
        });
    });

    root.querySelectorAll('[data-palette-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            palette = tab.dataset.paletteTab;
            root.querySelectorAll('[data-palette-tab]').forEach((other) => other.setAttribute('aria-pressed', String(other === tab)));
            root.querySelectorAll('[data-palette]').forEach((group) => group.classList.toggle('hidden', group.dataset.palette !== palette));
            schedule();
        });
    });

    root.querySelectorAll('[data-color-field]').forEach((field) => {
        const picker = field.querySelector('[data-color-picker]');
        const input = field.querySelector('[data-color-input]');

        picker.addEventListener('input', () => {
            input.value = picker.value.toUpperCase();
        });
        input.addEventListener('input', () => {
            if (/^#[0-9a-f]{6}$/i.test(input.value)) {
                picker.value = input.value;
            }
        });
    });

    root.querySelectorAll('[data-appearance-preset]').forEach((button) => {
        button.addEventListener('click', () => {
            const preset = presets[button.dataset.appearancePreset];

            ['light', 'dark'].forEach((mode) => {
                Object.entries(preset[mode]).forEach(([key, color]) => {
                    const input = form.elements[`colors[${mode}][${key}]`];
                    input.value = color;
                    input.closest('[data-color-field]').querySelector('[data-color-picker]').value = color;
                });
            });

            schedule();
        });
    });

    root.querySelectorAll('[data-preview-device]').forEach((button) => {
        button.addEventListener('click', () => {
            device = button.dataset.previewDevice;
            root.querySelectorAll('[data-preview-device]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            fit();
        });
    });

    form.addEventListener('invalid', (event) => {
        const panel = event.target.closest('[data-appearance-panel]');
        const group = event.target.closest('[data-palette]');
        root.querySelector(`[data-appearance-tab="${panel?.dataset.appearancePanel}"]`)?.click();
        if (group) {
            root.querySelector(`[data-palette-tab="${group.dataset.palette}"]`)?.click();
        }
    }, true);

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    new ResizeObserver(fit).observe(stage);
    fit();
    refresh();
}
