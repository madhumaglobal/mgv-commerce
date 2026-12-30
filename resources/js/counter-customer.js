const LOOKUP_DELAY = 200;
const MIN_MOBILE_DIGITS = 8;

export function initCounterCustomer() {
    document.querySelectorAll('form[data-customer-lookup-url]').forEach(init);
}

function init(form) {
    const phone = form.querySelector('[data-counter-phone]');
    const name = form.querySelector('[data-counter-name]');
    const email = form.querySelector('[data-counter-email]');
    const status = form.querySelector('[data-counter-customer-status]');
    const lookupUrl = form.dataset.customerLookupUrl;

    if (! phone || ! lookupUrl) {
        return;
    }

    let timer = null;
    let request = null;
    let lastKey = null;

    const digits = (value) => String(value || '').replace(/\D+/g, '');

    const showStatus = (message) => {
        if (! status) {
            return;
        }

        status.textContent = message || '';
        status.classList.toggle('hidden', ! message);
    };

    const fillIfEmpty = (field, value) => {
        if (! field || field.value.trim() !== '' || ! value) {
            return;
        }

        field.value = value;
    };

    const lookup = async () => {
        const key = digits(phone.value);

        if (key.length < MIN_MOBILE_DIGITS) {
            lastKey = null;
            showStatus('');
            return;
        }

        if (key === lastKey) {
            return;
        }

        request?.abort();
        request = new AbortController();

        try {
            const response = await fetch(`${lookupUrl}?phone=${encodeURIComponent(phone.value)}`, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });

            if (! response.ok) {
                showStatus('');
                return;
            }

            const payload = await response.json();
            lastKey = key;

            if (! payload.data) {
                showStatus('No customer found for this mobile. Saving the sale will create one.');
                return;
            }

            if (name) {
                name.value = payload.data.name || name.value;
            }

            if (email) {
                email.value = payload.data.email || '';
            }

            if (payload.data.phone) {
                phone.value = payload.data.phone;
            }

            showStatus('Existing customer loaded.');
        } catch (error) {
            if (error.name !== 'AbortError') {
                showStatus('');
            }
        }
    };

    phone.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(lookup, LOOKUP_DELAY);
    });

    phone.addEventListener('blur', lookup);

    if (digits(phone.value).length >= MIN_MOBILE_DIGITS) {
        lookup();
    }
}
