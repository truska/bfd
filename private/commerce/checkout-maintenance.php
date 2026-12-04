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

/** The explicit admin continue action opts into reduced test payments. */
function wc_checkout_test_payment_enabled(PDO $db): bool {
    $value=wc_cart_query($db,"SELECT value_json FROM wc_settings WHERE site_key=? AND name='checkout.admin_pound_test'",[wc_delivery_config()['site_key']])->fetchColumn();
    return $value===false || json_decode($value,true)===true;
}
function wc_checkout_test_payment_active(PDO $db): bool {
    return !empty($_SESSION['wc_checkout_admin_bypass']['pound_test']) && wc_checkout_paused($db) && wc_checkout_test_payment_enabled($db) && wc_checkout_admin_bypass($db);
}
function wc_order_test_payment(array $order): ?array {
    $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    $test=$details['_admin_test_payment']??null;
    return is_array($test)&&($test['amount_pence']??null)===100?$test:null;
}
/** Switching test mode must replace any previously created Stripe session. */
function wc_checkout_pending_matches(array $order,array $details,bool $testPayment): bool {
    $saved=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    unset($saved['_admin_test_payment']);
    return wc_json($saved)===wc_json($details) && (wc_order_test_payment($order)!==null)===$testPayment;
}
/** Preserve catalogue/delivery snapshots; reconcile and refund only the £1 charged. */
function wc_checkout_apply_test_payment(PDO $db,array $order): array {
    if(!wc_checkout_test_payment_active($db))return $order;
    $db->beginTransaction();
    try{
        $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=? FOR UPDATE',[$order['id']])->fetch(PDO::FETCH_ASSOC);
        if($order['status']!=='pending')throw new InvalidArgumentException('This checkout is no longer open.');
        if(wc_order_test_payment($order)){$db->commit();return $order;}
        if($order['stripe_session_id'])throw new InvalidArgumentException('Please return to your basket and restart the admin test checkout.');
        if($order['currency']!=='gbp'||(int)$order['total_pence']<100)throw new InvalidArgumentException('The £1 admin test requires a GBP basket worth at least £1.');
        $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
        $test=['amount_pence'=>100,'original_total_pence'=>(int)$order['total_pence'],'admin_id'=>(int)$_SESSION['wc_checkout_admin_bypass']['admin_id']];
        $details['_admin_test_payment']=$test;
        wc_cart_query($db,'UPDATE wc_orders SET total_pence=100,delivery_json=? WHERE id=?',[wc_json($details),$order['id']]);
        wc_audit($db,$test['admin_id'],'checkout.admin_pound_test','order',$order['public_id'],$test);
        $order['total_pence']=100;$order['delivery_json']=wc_json($details);
        $db->commit();return $order;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
