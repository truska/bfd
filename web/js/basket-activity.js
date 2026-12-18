(() => {
    'use strict';
    if (window.wcBasketActivity) return;
    const forms = [...document.querySelectorAll('[data-checkout-details],#product-cart-form')];
    if (!forms.length) return;
    const token = forms[0].querySelector('[name="csrf_token"]')?.value;
    if (!token) return;
    const eventKey = () => [...crypto.getRandomValues(new Uint8Array(16))].map(n => n.toString(16).padStart(2, '0')).join('');
    const send = async (event, extra = {}, key = eventKey()) => {
        const body = new URLSearchParams({csrf_token: token, event, event_key: key, ...extra});
        try {
            const response = await fetch('/basket-activity.php', {method: 'POST', body, credentials: 'same-origin', keepalive: true});
            return response.ok;
        } catch (_) { return false; }
    };
    window.wcBasketActivity = (event, code) => {void send(event, {code});};
    const pending = new Map(), saved = new Map(), queues = new Map();
    const enqueue = entry => {
        const queue = (queues.get(entry.field) || Promise.resolve()).then(async () => {
            if (pending.get(entry.field) !== entry) return;
            if (await send('contact_completed', {field: entry.field, value: entry.value}, entry.key)) {
                saved.set(entry.field, entry.value);
                if (pending.get(entry.field) === entry) pending.delete(entry.field);
            } else if (entry.attempts++ < 2) {
                setTimeout(() => {if (pending.get(entry.field) === entry) enqueue(entry);}, 2000);
            }
        });
        queues.set(entry.field, queue);
    };
    const capture = field => {
        if (!['name', 'email', 'phone'].includes(field.name) || !field.closest('[data-checkout-details]')) return;
        const value = field.value.trim();
        if (value && !field.checkValidity()) return;
        if (saved.get(field.name) === value || pending.get(field.name)?.value === value) return;
        const entry = {field: field.name, value, key: eventKey(), attempts: 0};
        pending.set(field.name, entry);
        // Serialize per field so a slow older request cannot overwrite a correction.
        enqueue(entry);
    };
    for (const form of forms) {
        if (form.matches('[data-checkout-details]')) {
            for (const name of ['name', 'email', 'phone']) {
                const field = form.querySelector(`input[name="${name}"]`);
                if (!field) continue;
                // blur/change capture typing and browser autofill without waiting for Save.
                field.addEventListener('change', () => capture(field));
                field.addEventListener('blur', () => capture(field));
                if (field.value.trim()) capture(field);
            }
            form.addEventListener('submit', () => ['name', 'email', 'phone'].forEach(name => {
                const field = form.querySelector(`input[name="${name}"]`); if (field) capture(field);
            }));
        }
        let lastInvalid = 0;
        form.addEventListener('invalid', () => {
            if (Date.now() - lastInvalid < 3000) return;
            lastInvalid = Date.now(); void send('validation_failed', {code: 'invalid_field'});
        }, true);
        if (form.id === 'product-cart-form') {
            form.addEventListener('click', e => {
                const button = e.target.closest('button');
                if (button && (button.type === 'submit')) void send('buy_attempt', {product_id: form.elements.product_id.value});
            }, true);
        }
    }
    // Only fixed categories: no message, stack, URL, element value or Stripe data.
    let errors = 0;
    window.addEventListener('error', e => {if (e instanceof ErrorEvent && errors++ < 5) void send('browser_error', {code: 'script_error'});});
    window.addEventListener('unhandledrejection', () => {if (errors++ < 5) void send('browser_error', {code: 'promise_error'});});
    window.addEventListener('online', () => {for (const entry of pending.values()) enqueue(entry);});
    document.addEventListener('visibilitychange', () => {
        const field = document.activeElement;
        if (document.visibilityState === 'hidden' && field instanceof HTMLInputElement) capture(field);
    });
})();
