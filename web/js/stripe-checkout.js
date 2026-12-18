(() => {
    'use strict';
    const details = document.getElementById('checkout-details');
    const form = document.getElementById('payment-form');
    const button = document.getElementById('pay-button');
    const status = document.getElementById('payment-status');
    const errorBox = document.getElementById('payment-error');
    let checkout, actions, element, express, defaults, busy = false, dirty = false;
    const error = message => {errorBox.textContent = message; errorBox.hidden = !message;};
    const showSession = session => {
        document.getElementById('checkout-total').textContent = session.total.total.amount;
        button.textContent = 'Pay ' + session.total.total.amount;
        button.disabled = dirty || busy;
    };
    const load = async () => {
        if (busy || !details.reportValidity()) return;
        if (details.wcValidateDelivery && !await details.wcValidateDelivery()) {details.reportValidity(); return;}
        busy = true; dirty = false; button.disabled = true; error('');
        details.querySelectorAll('input,select,button').forEach(field => {field.readOnly = true;});
        status.textContent = 'Loading secure payment…';
        if (element) {element.destroy(); element = null;}
        if (express) {express.destroy(); express = null;}
        document.getElementById('express-checkout-section').hidden = true;
        actions = null;
        try {
            const response = await fetch('/checkout-session.php', {method:'POST',body:new FormData(details),credentials:'same-origin',headers:{Accept:'application/json'}});
            const data = await response.json().catch(() => ({error:'Your checkout session has expired. Refresh the page and try again.'}));
            if (!response.ok) throw new Error(data.error || 'Unable to load secure payment.');
            document.getElementById('admin-test-payment-notice').hidden = !data.adminTestPayment;
            document.getElementById('admin-test-adjustment').hidden = !data.adminTestPayment;
            if (data.adminTestPayment) document.getElementById('admin-test-adjustment-value').textContent = '−£' + data.testAdjustment;
            if (data.redirect) {window.location.assign(data.redirect); return;}
            if (typeof Stripe !== 'function') throw new Error('Secure payment could not load. Please check your connection and try again.');
            defaults = data.defaults;
            checkout = Stripe(data.publishableKey).initCheckoutElementsSdk({clientSecret:data.clientSecret,defaultValues:data.defaults,elementsOptions:{appearance:{variables:{colorPrimary:'#77506d',borderRadius:'6px'}}}});
            const result = await checkout.loadActions();
            if (result.error) throw new Error(result.error.message);
            actions = result.actions;
            checkout.on('change', showSession);
            element = checkout.createPaymentElement({layout:'tabs',fields:{billingDetails:'never'}});
            element.mount('#payment-element');
            express = checkout.createExpressCheckoutElement({paymentMethods:{applePay:'always',googlePay:'always',link:'never'},layout:{maxColumns:2,maxRows:1}});
            express.mount('#express-checkout-element');
            express.on('ready', event => {
                const available=event.availablePaymentMethods;
                document.getElementById('express-checkout-section').hidden = !available || !Object.values(available).some(Boolean);
            });
            express.on('confirm', event => confirmPayment(event));
            element.on('ready', () => {status.textContent = '';window.wcBasketActivity?.('payment_ready','payment_ready');});
            element.on('loaderror', () => {window.wcBasketActivity?.('payment_error','payment_element_failed');error('The payment form could not load. Update your details to try again.'); button.disabled = true;});
            document.getElementById('checkout-shipping').textContent = '£' + data.shipping;
            document.getElementById('checkout-destination').textContent = data.destination;
            // This HTML is rendered and escaped by our own authenticated checkout endpoint.
            if(data.deliveriesHtml)document.getElementById('checkout-deliveries').innerHTML=data.deliveriesHtml;
            details.closest('details').open = false;
            busy = false;
            showSession(actions.getSession());
        } catch (failure) {window.wcBasketActivity?.('payment_error','payment_load_failed');error(failure.message); status.textContent = '';}
        finally {busy = false; details.querySelectorAll('input,select,button').forEach(field => {field.readOnly = false;});}
    };
    details.addEventListener('input', () => {dirty = true; button.disabled = true; status.textContent = 'Update your details to refresh payment.';});
    details.addEventListener('submit', event => {event.preventDefault(); load();});
    const confirmPayment = async walletEvent => {
        if (!actions || busy || dirty) {
            if (walletEvent) walletEvent.paymentFailed({reason:'fail',message:'Update your details before paying.'});
            return;
        }
        window.wcBasketActivity?.('pay_clicked','pay_clicked');
        busy = true; button.disabled = true; error('');
        try {
            const options = {phoneNumber:defaults.phoneNumber,billingAddress:defaults.billingAddress};
            if (walletEvent) options.expressCheckoutConfirmEvent = walletEvent;
            const result = await actions.confirm(options);
            if (result.error) throw new Error(result.error.message);
        } catch (failure) {
            window.wcBasketActivity?.('payment_error','payment_confirmation_failed');
            error(failure.message);
            if (walletEvent) walletEvent.paymentFailed({reason:'fail',message:failure.message});
        } finally {busy = false; showSession(actions.getSession());}
    };
    form.addEventListener('submit', event => {event.preventDefault(); confirmPayment();});
    if (details.dataset.valid === '1') load();
})();
