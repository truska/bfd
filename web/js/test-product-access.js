document.addEventListener('DOMContentLoaded', async () => {
    const form = document.getElementById('test-product-access');
    if (!form) return;
    try {
        const response = await fetch('/wccms/test-product-access.php', {credentials: 'same-origin', cache: 'no-store'});
        if (!response.ok) return;
        const access = await response.json();
        if (access.admin && typeof access.csrfToken === 'string') {
            form.elements.csrf_token.value = access.csrfToken;
            form.hidden = false;
            form.style.display = 'inline';
        }
    } catch (_) { /* Keep the control hidden when CMS access cannot be verified. */ }
});
