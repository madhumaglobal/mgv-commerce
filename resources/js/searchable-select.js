/**
 * Turns native <select> elements into searchable dropdowns.
 *
 * The native select stays in the form as the source of truth, so submission, validation,
 * and no-JavaScript usage are unchanged. Opt out with `data-native`.
 *
 * Option attributes: `data-search` adds extra search terms.
 */

const WRAPPER_CLASS = /^(?:[a-z]+:)*(?:w|min-w|max-w|m[trblxy]?|col|flex|grow|shrink|self|order)(?:-|$)/;
const DROPPED_CLASS = /^(?:[a-z]+:)*(?:min-h|h)-/;
const VIEWPORT_GAP = 8;

let sequence = 0;
let closeActive = null;

const normalize = (text) => text
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[_/]/g, ' ');

const capitalizeLabel = (text) => {
    const value = text.trim();

    if (/^[a-z][-/]/.test(value)) {
        return value;
    }

    const match = value.match(/^([^\p{L}]*)(\p{Ll})(.*)$/u);

    return match ? `${match[1]}${match[2].toUpperCase()}${match[3]}` : value;
};

export function enhanceSelects(root = document) {
    root.querySelectorAll('select:not([data-native]):not([data-enhanced])').forEach(enhance);
}

function enhance(select) {
    const id = `searchable-select-${++sequence}`;
    const label = select.labels?.[0]
        ?? (select.previousElementSibling?.matches('label') ? select.previousElementSibling : null);
    const name = label?.textContent.trim() || select.getAttribute('aria-label') || select.options[0]?.text.trim() || 'Options';

    const wrapper = document.createElement('div');
    const trigger = document.createElement('button');
    const panel = document.createElement('div');
    const search = document.createElement('input');
    const list = document.createElement('ul');
    const empty = document.createElement('p');

    const classes = [...select.classList];
    wrapper.className = ['admin-select', ...classes.filter((item) => WRAPPER_CLASS.test(item))].join(' ');
    trigger.className = [
        ...classes.filter((item) => ! WRAPPER_CLASS.test(item) && ! DROPPED_CLASS.test(item)),
        'admin-select-trigger',
    ].join(' ');

    trigger.type = 'button';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    panel.className = 'admin-select-panel';

    search.type = 'text';
    search.className = 'admin-input';
    search.placeholder = 'Search…';
    search.autocomplete = 'off';
    search.spellcheck = false;
    search.setAttribute('role', 'combobox');
    search.setAttribute('aria-label', `Search ${name}`);
    search.setAttribute('aria-autocomplete', 'list');
    search.setAttribute('aria-expanded', 'true');
    search.setAttribute('aria-controls', `${id}-list`);

    list.id = `${id}-list`;
    list.className = 'admin-select-list';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', name);
    list.setAttribute('aria-multiselectable', String(select.multiple));

    empty.className = 'admin-select-empty';
    empty.textContent = 'No matches found';
    empty.setAttribute('role', 'status');

    panel.append(search, list, empty);

    select.before(wrapper);
    wrapper.append(select, trigger);
    select.dataset.enhanced = '';
    select.classList.add('admin-select-native');
    select.tabIndex = -1;

    let items = [];
    let active = null;
    let isOpen = false;

    const syncTrigger = () => {
        const selected = [...select.selectedOptions].map((option) => option.text.trim());
        let text = selected[0] ?? '';

        if (select.multiple) {
            text = selected.length > 2 ? `${selected.length} selected` : selected.join(', ');
        }

        trigger.textContent = text || 'Select…';
        trigger.title = selected.join(', ');
        trigger.disabled = select.disabled;
        trigger.classList.toggle('is-placeholder', select.multiple ? selected.length === 0 : ! select.value);
        trigger.setAttribute('aria-label', `${name}: ${text || 'none selected'}`);
    };

    const syncSelection = () => {
        items.forEach(({ element, option }) => element.setAttribute('aria-selected', String(option.selected)));
    };

    const setActive = (item) => {
        active?.element.classList.remove('is-active');
        active = item ?? null;

        if (! active) {
            search.removeAttribute('aria-activedescendant');
            return;
        }

        active.element.classList.add('is-active');
        active.element.scrollIntoView({ block: 'nearest' });
        search.setAttribute('aria-activedescendant', active.element.id);
    };

    const visibleItems = () => items.filter(({ element }) => ! element.hidden);

    const filter = () => {
        const terms = normalize(search.value).split(/\s+/).filter(Boolean);

        items.forEach(({ element, haystack }) => {
            element.hidden = ! terms.every((term) => haystack.includes(term));
        });

        const visible = visibleItems();
        empty.hidden = visible.length > 0;
        setActive(terms.length === 0 ? (visible.find(({ option }) => option.selected) ?? visible[0]) : visible[0]);
    };

    const buildItems = () => {
        items = [...select.options].filter((option) => ! option.disabled && ! option.hidden).map((option, index) => {
            const element = document.createElement('li');
            element.id = `${id}-option-${index}`;
            element.className = 'admin-select-option';
            element.textContent = option.text.trim();
            element.setAttribute('role', 'option');

            const item = { element, option, haystack: normalize(`${option.text} ${option.dataset.search ?? ''}`) };
            element.addEventListener('click', () => choose(item));

            return item;
        });

        list.replaceChildren(...items.map(({ element }) => element));
        syncSelection();
    };

    const position = () => {
        const rect = trigger.getBoundingClientRect();
        const width = Math.min(Math.max(rect.width, 224), window.innerWidth - VIEWPORT_GAP * 2);
        const below = window.innerHeight - rect.bottom - VIEWPORT_GAP * 2;
        const above = rect.top - VIEWPORT_GAP * 2;
        const opensUp = below < 240 && above > below;

        panel.style.width = `${width}px`;
        panel.style.left = `${Math.max(VIEWPORT_GAP, Math.min(rect.left, window.innerWidth - width - VIEWPORT_GAP))}px`;
        panel.style.maxHeight = `${Math.min(opensUp ? above : below, 352)}px`;
        panel.style.top = opensUp ? 'auto' : `${rect.bottom + 4}px`;
        panel.style.bottom = opensUp ? `${window.innerHeight - rect.top + 4}px` : 'auto';
    };

    const onOutsidePress = (event) => {
        if (! panel.contains(event.target) && ! wrapper.contains(event.target)) {
            close(false);
        }
    };

    const onScroll = (event) => {
        if (! panel.contains(event.target)) {
            position();
        }
    };

    const open = (query = '') => {
        if (isOpen || select.disabled) {
            return;
        }

        closeActive?.();
        closeActive = () => close(false);
        isOpen = true;

        buildItems();
        search.value = query;
        document.body.append(panel);
        position();
        filter();
        trigger.setAttribute('aria-expanded', 'true');
        search.focus({ preventScroll: true });

        document.addEventListener('pointerdown', onOutsidePress, true);
        window.addEventListener('scroll', onScroll, true);
        window.addEventListener('resize', position);
    };

    const close = (restoreFocus = true) => {
        if (! isOpen) {
            return;
        }

        isOpen = false;
        closeActive = null;
        panel.remove();
        trigger.setAttribute('aria-expanded', 'false');

        document.removeEventListener('pointerdown', onOutsidePress, true);
        window.removeEventListener('scroll', onScroll, true);
        window.removeEventListener('resize', position);

        if (restoreFocus) {
            trigger.focus({ preventScroll: true });
        }
    };

    const choose = (item) => {
        if (select.multiple) {
            item.option.selected = ! item.option.selected;
        } else {
            select.value = item.option.value;
        }

        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));

        if (select.multiple) {
            setActive(item);
            search.focus({ preventScroll: true });
        } else {
            close();
        }
    };

    const move = (step) => {
        const visible = visibleItems();

        if (visible.length > 0) {
            setActive(visible[(visible.indexOf(active) + step + visible.length) % visible.length]);
        }
    };

    trigger.addEventListener('click', () => (isOpen ? close() : open()));
    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            open();
        } else if (event.key.length === 1 && event.key !== ' ' && ! event.ctrlKey && ! event.metaKey && ! event.altKey) {
            event.preventDefault();
            open(event.key);
        }
    });

    search.addEventListener('input', filter);
    search.addEventListener('keydown', (event) => {
        if (event.isComposing) {
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            move(event.key === 'ArrowDown' ? 1 : -1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            if (active) {
                choose(active);
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab') {
            close();
        }
    });

    label?.addEventListener('click', (event) => {
        if (! wrapper.contains(event.target)) {
            event.preventDefault();
            trigger.focus();
        }
    });

    select.addEventListener('change', () => {
        syncTrigger();
        syncSelection();
    });
    select.form?.addEventListener('reset', () => setTimeout(syncTrigger));
    window.addEventListener('pageshow', syncTrigger);

    [...select.options].forEach((option) => {
        option.text = capitalizeLabel(option.text);
    });

    syncTrigger();
}
