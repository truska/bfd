document.addEventListener('DOMContentLoaded', async () => {
    const dialog = document.querySelector('dialog');
    if (dialog && typeof dialog.showModal === 'function') {
        dialog.removeAttribute('open');
        dialog.showModal();
        dialog.addEventListener('cancel', event => event.preventDefault());
    }
    const form = document.getElementById('admin-checkout-bypass');
    if (!form) return;
    try {
        const response = await fetch('/wccms/checkout-access.php', {credentials: 'same-origin', cache: 'no-store'});
        if (!response.ok) return;
        const access = await response.json();
        if (access.admin && typeof access.csrfToken === 'string') {
            form.elements.csrf_token.value = access.csrfToken;
            form.hidden = false;
        }
    } catch (_) { /* Ordering stays paused if admin status cannot be checked. */ }
});
