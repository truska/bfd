<?php
/** Checkout remains paused until explicitly opened in Settings → Delivery. */
function wc_checkout_paused(PDO $db): bool {
    $value=wc_cart_query($db,"SELECT value_json FROM wc_settings WHERE site_key=? AND name='checkout.paused'",[wc_delivery_config()['site_key']])->fetchColumn();
    return $value===false || json_decode($value,true)!==false;
}
function wc_checkout_pause_message(): string {
    return 'Sorry, we’re temporarily upgrading our payment system. Online ordering will be back shortly. Your basket has been saved.';
}
function wc_checkout_admin_bypass(PDO $db): bool {
    $grant=$_SESSION['wc_checkout_admin_bypass']??null;
    if(!is_array($grant)||($grant['expires']??0)<time())return false;
    // A logout/session rotation, disabled account or password reset revokes access.
    return (bool)wc_cart_query($db,'SELECT 1 FROM wc_admin_users u INNER JOIN wc_admin_sessions s ON s.id=? AND s.expires_at>UTC_TIMESTAMP() WHERE u.id=? AND u.active=1 AND u.session_version=?',[$grant['cms_session'],$grant['admin_id'],$grant['version']])->fetchColumn();
}
function wc_checkout_pause_screen(): never {
    wc_page_start('Checkout');
    echo '<dialog open aria-modal="true" aria-labelledby="checkout-pause-title" class="border-0 rounded shadow p-4" style="position:fixed;inset:0;margin:auto;max-width:520px;width:calc(100% - 2rem);z-index:1055"><h2 id="checkout-pause-title" class="h4">Online Ordering Temporarily Paused</h2><p>'.wc_e(wc_checkout_pause_message()).'</p><a class="btn btn-outline-secondary" href="/cart">Back to Basket</a><form id="admin-checkout-bypass" method="post" action="/wccms/checkout-access.php" class="mt-3" hidden><input type="hidden" name="csrf_token" value=""><button class="btn btn-primary" type="submit">Continue to Checkout (Admin)</button><p class="small text-muted mt-2 mb-0">Admin access for payment testing. Ordering remains paused for customers.</p></form></dialog><div style="position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1050" aria-hidden="true"></div><script src="/js/checkout-maintenance.js?v=1" defer></script>';
    wc_page_end();exit;
}
