/**
 * Item list for counter sales, orders, and purchases: search or scan to add products, edit quantities and prices, see totals.
 *
 * Markup: a form with `data-line-items` and `data-search-url`, plus `data-quote-url` when the server works out
 * the totals. Rows are cloned from `[data-line-template]`; `[data-line-field]` inputs are submitted as
 * `items[n][field]` and `[data-line-text]` elements are filled from the product.
 */

const SEARCH_DELAY = 200;

export function initLineItems() {
    document.querySelectorAll('form[data-line-items]').forEach(init);
}

function init(form) {
    const search = form.querySelector('[data-line-search]');
    const results = form.querySelector('[data-line-results]');
    const rows = form.querySelector('[data-line-rows]');
    const template = form.querySelector('[data-line-template]');
    const empty = form.querySelector('[data-line-empty]');
    const error = form.querySelector('[data-line-error]');
    const submit = form.querySelector('[type="submit"]');
    const initial = JSON.parse(form.querySelector('[data-line-initial]')?.textContent || '[]');
    const symbol = form.dataset.currencySymbol || '';

    let options = [];
    let optionsTerm = null;
    let active = 0;
    let searchTimer = null;
    let searchRequest = null;
    let quoteTimer = null;
    let quoteRequest = null;
    let nextIndex = 0;

    const money = (value) => `${symbol}${Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    const field = (row, name) => row.querySelector(`[data-line-field="${name}"]`);
    const text = (row, name) => row.querySelector(`[data-line-text="${name}"]`);
    const allRows = () => [...rows.querySelectorAll('[data-line-row]')];
    const setTotal = (name, value) => form.querySelectorAll(`[data-total="${name}"]`).forEach((el) => { el.textContent = money(value); });

    const showError = (message) => {
        if (error) {
            error.textContent = message || '';
            error.classList.toggle('hidden', ! message);
        }
    };

    const closeResults = () => {
        options = [];
        results.replaceChildren();
        results.classList.add('hidden');
        search.setAttribute('aria-expanded', 'false');
        search.removeAttribute('aria-activedescendant');
    };

    const highlight = (index) => {
        active = index;
        [...results.children].forEach((item, position) => {
            item.classList.toggle('is-active', position === index);
            item.setAttribute('aria-selected', String(position === index));
        });
        const item = results.children[index];

        if (item?.id) {
            search.setAttribute('aria-activedescendant', item.id);
            item.scrollIntoView({ block: 'nearest' });
        }
    };

    const renderResults = (message = null) => {
        results.replaceChildren(...(message ? [message] : options).map((option, index) => {
            const item = document.createElement('li');

            if (message) {
                item.className = 'admin-select-empty';
                item.textContent = message;

                return item;
            }

            const name = document.createElement('div');
            const detail = document.createElement('div');

            name.textContent = option.name;
            detail.className = 'text-xs font-normal text-mgv-muted';
            detail.textContent = [option.sku, `${money(option.cost ?? option.price)}${option.unit ? ` / ${option.unit}` : ''}`, option.stock === null ? null : `${option.stock}${option.unit ? ` ${option.unit}` : ''} in stock`]
                .filter(Boolean)
                .join(' · ');

            item.id = `line-result-${index}`;
            item.className = 'admin-select-option';
            item.setAttribute('role', 'option');
            item.append(name, detail);
            item.addEventListener('mousedown', (event) => {
                event.preventDefault();
                choose(option);
            });

            return item;
        }));
        results.classList.remove('hidden');
        search.setAttribute('aria-expanded', 'true');

        if (! message) {
            highlight(0);
        }
    };

    const find = async (term) => {
        searchRequest?.abort();
        searchRequest = new AbortController();

        const response = await fetch(`${form.dataset.searchUrl}?q=${encodeURIComponent(term)}`, {
            headers: { Accept: 'application/json' },
            signal: searchRequest.signal,
        });

        if (! response.ok) {
            throw new Error('Search failed.');
        }

        return (await response.json()).data;
    };

    const runSearch = async (addExactMatch = false) => {
        const term = search.value.trim();
        clearTimeout(searchTimer);

        if (! term) {
            closeResults();

            return;
        }

        try {
            const found = await find(term);
            const exact = found.find((option) => [option.sku, option.barcode].some((code) => code?.toLowerCase() === term.toLowerCase()));

            if (addExactMatch && (exact || found.length === 1)) {
                choose(exact || found[0]);

                return;
            }

            options = found;
            optionsTerm = term;
            renderResults(found.length ? null : 'No matching products.');
        } catch (exception) {
            if (exception.name !== 'AbortError') {
                options = [];
                renderResults('Could not search. Check your connection and try again.');
            }
        }
    };

    const updateRow = (row) => {
        const quantity = Number(field(row, 'quantity').value) || 0;
        const price = Number((field(row, 'unit_price') || field(row, 'unit_cost'))?.value ?? row.dataset.price) || 0;

        text(row, 'total').textContent = money(quantity * price);

        return quantity * price;
    };

    const quote = async () => {
        quoteRequest?.abort();
        quoteRequest = new AbortController();

        try {
            const response = await fetch(form.dataset.quoteUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    items: allRows().map((row) => ({
                        variant_id: field(row, 'variant_id').value,
                        quantity: field(row, 'quantity').value,
                        ...(field(row, 'unit_price') ? { unit_price: field(row, 'unit_price').value.trim() } : {}),
                    })),
                    discount_total: form.elements.discount_total?.value || null,
                }),
                signal: quoteRequest.signal,
            });
            const payload = await response.json();

            if (! response.ok) {
                showError(payload.message);

                return;
            }

            Object.entries(payload.data).forEach(([name, value]) => setTotal(name, value));
            showError(null);
            submit.disabled = false;
        } catch (exception) {
            if (exception.name !== 'AbortError') {
                showError('Could not work out the total. Check your connection and try again.');
            }
        }
    };

    const refresh = () => {
        const current = allRows();
        const sum = current.reduce((total, row) => total + updateRow(row), 0);

        empty?.classList.toggle('hidden', current.length > 0);
        clearTimeout(quoteTimer);
        quoteRequest?.abort();

        if (! form.dataset.quoteUrl || current.length === 0) {
            ['subtotal', 'grand_total'].forEach((name) => setTotal(name, sum));
            ['discount_total', 'tax_total'].forEach((name) => setTotal(name, 0));
            showError(null);
            submit.disabled = current.length === 0;

            return;
        }

        submit.disabled = true;

        const missingPrice = current.some((row) => {
            const unitPrice = field(row, 'unit_price');

            return unitPrice && ! /^\d{1,12}(\.\d{1,2})?$/.test(unitPrice.value.trim());
        });

        if (missingPrice) {
            showError('Enter a price per unit with up to 2 decimal places.');

            return;
        }

        quoteTimer = setTimeout(quote, SEARCH_DELAY);
    };

    const addRow = (option) => {
        const row = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;

        row.dataset.price = option.price;
        row.querySelectorAll('[data-line-field]').forEach((input) => {
            const name = input.dataset.lineField;

            input.name = `items[${index}][${name}]`;
            input.setAttribute('aria-label', `${input.getAttribute('aria-label') || name} for ${option.name}`);
        });
        row.querySelectorAll('[data-line-text]').forEach((element) => {
            const name = element.dataset.lineText;

            element.textContent = {
                price: `${money(option.price)}${option.unit ? ` / ${option.unit}` : ''}`,
                stock: option.stock === null ? 'Stock not tracked' : `${option.stock}${option.unit ? ` ${option.unit}` : ''} in stock`,
                quantity_label: option.unit ? `Qty (${option.unit})` : 'Quantity',
                price_label: option.unit ? `Price / ${option.unit}` : 'Price each',
            }[name] ?? option[name] ?? '';
        });

        field(row, 'variant_id').value = option.variant_id;
        const quantity = field(row, 'quantity');
        const weight = option.sold_by === 'weight';
        quantity.step = weight ? '0.001' : '1';
        quantity.min = weight ? '0.001' : '1';
        quantity.value = option.quantity ?? 1;
        if (option.unit) {
            quantity.setAttribute('aria-label', `Quantity in ${option.unit} for ${option.name}`);
        }

        const unitPrice = field(row, 'unit_price');

        if (unitPrice) {
            const value = option.unit_price ?? option.price;
            unitPrice.value = value === '' ? '' : Number(value).toFixed(2);

            if (option.unit) {
                unitPrice.setAttribute('aria-label', `Price per ${option.unit} for ${option.name}`);
            }
        }

        if (field(row, 'unit_cost')) {
            const unitCost = option.unit_cost ?? option.cost ?? '';
            field(row, 'unit_cost').value = unitCost === '' ? '' : Number(unitCost).toFixed(2);
        }

        rows.append(row);
    };

    const choose = (option) => {
        const existing = allRows().find((row) => field(row, 'variant_id').value === option.variant_id);

        if (existing) {
            const quantity = field(existing, 'quantity');
            const step = quantity.step === '0.001' ? 0.001 : 1;
            quantity.value = String((Number(quantity.value) || 0) + step);
        } else {
            addRow(option);
        }

        search.value = '';
        closeResults();
        search.focus();
        refresh();
    };

    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(runSearch, SEARCH_DELAY);
    });

    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();

            if (options.length && optionsTerm === search.value.trim()) {
                choose(options[active]);
            } else {
                runSearch(true);
            }
        } else if (event.key === 'ArrowDown' && options.length) {
            event.preventDefault();
            highlight((active + 1) % options.length);
        } else if (event.key === 'ArrowUp' && options.length) {
            event.preventDefault();
            highlight((active - 1 + options.length) % options.length);
        } else if (event.key === 'Escape') {
            closeResults();
        }
    });

    search.addEventListener('blur', closeResults);

    rows.addEventListener('input', refresh);
    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-line-remove]');

        if (button) {
            button.closest('[data-line-row]').remove();
            refresh();
            search.focus();
        }
    });

    form.elements.discount_total?.addEventListener('input', refresh);

    initial.forEach(addRow);
    refresh();
}
