const LOOKUP_DELAY = 200;
const MIN_MOBILE_DIGITS = 8;

export function initPurchaseSupplier() {
    document.querySelectorAll('form[data-supplier-lookup-url]').forEach(init);
}

function init(form) {
    const phone = form.querySelector('[data-supplier-phone]');
    const status = form.querySelector('[data-supplier-status]');
    const fields = [...form.querySelectorAll('[data-supplier-field]')];
    const name = form.querySelector('[data-supplier-field="name"]');
    const saved = form.querySelector('[data-supplier-saved]');

    let timer = null;
    let request = null;
    let lastKey = null;
    let loaded = false;

    const digits = (value) => String(value || '').replace(/\D+/g, '');
    const identity = (value) => {
        const numbers = digits(value);

        return numbers.length > 10 ? numbers.slice(-10) : numbers;
    };

    const showStatus = (message, problem = false) => {
        status.textContent = message || '';
        status.classList.toggle('hidden', ! message);
        status.classList.toggle('text-mgv-danger', problem);
        status.classList.toggle('text-mgv-muted', ! problem);
        phone.setCustomValidity(problem ? message : '');
    };

    const unload = () => {
        if (loaded) {
            fields.forEach((field) => {
                field.value = '';
                field.readOnly = false;
            });
            loaded = false;
        }
    };

    const reset = () => {
        request?.abort();
        lastKey = null;
        unload();
        name.required = false;
        showStatus('');
    };

    const lookup = async () => {
        window.clearTimeout(timer);
        const key = identity(phone.value);

        if (key.length < MIN_MOBILE_DIGITS) {
            reset();

            return;
        }

        if (key === lastKey) {
            return;
        }

        reset();
        lastKey = key;
        request = new AbortController();

        try {
            const response = await fetch(`${form.dataset.supplierLookupUrl}?phone=${encodeURIComponent(phone.value)}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (! response.ok) {
                lastKey = null;

                return;
            }

            const { data } = await response.json();

            if (lastKey !== key) {
                return;
            }

            if (! data) {
                name.required = true;
                showStatus('New supplier. Enter the details below and saving the purchase will add this supplier.');

                return;
            }

            fields.forEach((field) => {
                field.value = data[field.dataset.supplierField] || '';
                field.readOnly = true;
            });
            loaded = true;

            if (data.is_active) {
                showStatus('Existing supplier loaded.');
            } else {
                showStatus(`${data.name} is inactive. Activate this supplier on the Suppliers page or use another one.`, true);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                lastKey = null;
            }
        }
    };

    const syncSaved = () => {
        const chosen = Boolean(saved?.value);
        [phone, ...fields].forEach((field) => { field.disabled = chosen; });
    };

    phone.addEventListener('input', () => {
        window.clearTimeout(timer);

        if (identity(phone.value) !== lastKey) {
            reset();
        }

        timer = window.setTimeout(lookup, LOOKUP_DELAY);
    });

    phone.addEventListener('blur', lookup);
    saved?.addEventListener('change', syncSaved);

    syncSaved();
    lookup();
}
