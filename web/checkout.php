<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
$activityCart=wc_activity_owned_cart($conn);
if($activityCart){wc_activity_record($conn,(int)$activityCart['id'],'checkout_started');}
$checkoutBlocked=wc_checkout_paused($conn) && !(isset($_GET['admin_continue']) && wc_checkout_admin_bypass($conn));
if($checkoutBlocked && ($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){if($activityCart)wc_activity_record($conn,(int)$activityCart['id'],'checkout_paused');wc_checkout_pause_screen();}
$cart=wc_current_cart($conn);$items=wc_items($conn,(int)$cart['id']);if(!$items)wc_redirect('/cart');
if(wc_multi_delivery()){try{wc_delivery_groups($conn,$items);}catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');wc_redirect('/cart');}}
$values=$_SESSION['wc_checkout_values']??[];
$valid=false;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check();
    foreach(['name','email','phone'] as $activityField){try{wc_activity_record($conn,(int)$cart['id'],'contact_completed',['field'=>$activityField],'server',null,[$activityField=>wc_activity_contact($activityField,$_POST[$activityField]??'')]);}catch(InvalidArgumentException $ignored){}}
    try { $values=wc_checkout_details($conn,$_POST,$items); $_SESSION['wc_checkout_values']=$values; wc_redirect('/checkout.php'.(isset($_GET['admin_continue'])&&wc_checkout_admin_bypass($conn)?'?admin_continue=1':'')); }
    catch(InvalidArgumentException $error){wc_activity_record($conn,(int)$cart['id'],'checkout_invalid',['code'=>wc_activity_validation_code($error)]); $values=array_intersect_key($_POST,array_flip(['billing_delivery_key','name','email','phone','method','recipient_name','address1','address2','town','postcode','separate_delivery','billing_address1','billing_address2','billing_town','billing_state','billing_postcode','billing_country'])); $values=array_filter($values,'is_string');if(is_array($_POST['delivery_instructions']??null))$values['delivery_instructions']=array_filter($_POST['delivery_instructions'],'is_string'); wc_flash($error->getMessage(),'danger'); }
}
if($checkoutBlocked)wc_checkout_pause_screen();
try { $values=wc_checkout_details($conn,$values,$items); $valid=true; } catch(InvalidArgumentException $error) {}
wc_page_start('Secure Checkout');
$adminTestPayment=wc_checkout_test_payment_active($conn);
?>
<div id="admin-test-payment-notice" class="alert alert-warning" role="status" <?=$adminTestPayment?'':'hidden'?>>Admin payment test — only <strong>£1.00</strong> will be charged, including delivery. Original basket prices are shown below. This is not a customer order.</div>
<div class="row g-4"><div class="col-lg-7">
<details class="card mb-4" <?=$valid?'':'open'?>><summary class="card-header p-3">Billing and Delivery Details<?=$valid?' — Edit':''?></summary><form id="checkout-details" class="card-body p-4" data-checkout-details data-grouped="<?=wc_multi_delivery()?'1':'0'?>" data-valid="<?=$valid?'1':'0'?>"><?php wc_form_token(); include __DIR__.'/includes/checkout-details.php'; ?><button class="btn btn-primary" type="submit">Update Details</button></form></details>
<section class="card"><div class="card-body p-4"><h2 class="h4">Payment</h2><p class="small text-muted">Pay securely here. Your card details go directly to Stripe.</p><p id="payment-status" role="status"><?=$valid?'Loading secure payment…':'Enter your billing and delivery details above to load payment.'?></p><div id="payment-error" class="alert alert-danger" role="alert" hidden></div><div id="express-checkout-section" hidden><div id="express-checkout-element"></div><p class="text-center small text-muted my-3">Or Pay by Card</p></div><form id="payment-form"><div id="payment-element"></div><button id="pay-button" class="btn btn-primary w-100 mt-4" type="submit" disabled>Pay Securely</button></form><noscript>Please enable JavaScript to use secure payment.</noscript></div></section>
</div><aside class="col-lg-5"><div class="card summary"><div class="card-body p-4"><h2 class="h4">Your Order</h2>
<?php foreach($items as $item): ?><p><?=wc_e($item['product_name'])?> × <?=(int)$item['quantity']?> <span class="float-end">£<?=wc_cart_decimal((int)$item['unit_pence']*(int)$item['quantity'])?></span></p><?php endforeach; ?>
<div id="checkout-deliveries"><?php if(wc_multi_delivery())wc_render_delivery_groups($valid&&isset($values['deliveries'])?$values['deliveries']:wc_delivery_groups($conn,$items)); ?></div><hr><p>Items <span class="float-end">£<?=wc_cart_decimal(wc_cart_subtotal($items))?></span></p><p>Delivery <span class="float-end" id="checkout-shipping">—</span></p><p id="admin-test-adjustment" <?=$adminTestPayment?'':'hidden'?>>Admin Test Adjustment <span class="float-end" id="admin-test-adjustment-value">—</span></p><p class="h4">Total to Pay <span class="float-end" id="checkout-total">—</span></p><p id="checkout-destination" class="small text-muted"></p><a href="/cart">Edit Your Basket</a></div></div></aside></div>
<script src="https://js.stripe.com/endive/stripe.js"></script><script src="/js/postcode-check.js?v=5"></script><script src="/js/billing-address.js?v=2"></script><script src="/js/checkout-details.js?v=4"></script><script src="/js/stripe-checkout.js?v=9"></script>
<?php wc_page_end(); ?>
