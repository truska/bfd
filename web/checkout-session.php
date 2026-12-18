<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
header('Content-Type: application/json');header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');echo wc_json(['error'=>'Please use the checkout form.']);exit;}
wc_csrf_check();
$activityCart=wc_activity_owned_cart($conn);
if(wc_checkout_paused($conn)&&!wc_checkout_admin_bypass($conn)){if($activityCart)wc_activity_record($conn,(int)$activityCart['id'],'checkout_paused');http_response_code(503);echo wc_json(['error'=>wc_checkout_pause_message()]);exit;}
try{
    $publishable=wc_config()['stripe_publishable_key']??'';
    if(!is_string($publishable)||!str_starts_with($publishable,'pk_test_'))throw new RuntimeException('Missing Stripe test publishable key.');
    $cart=wc_current_cart($conn);$items=wc_items($conn,(int)$cart['id']);
    if(!$items)throw new InvalidArgumentException('Your basket is empty.');
    foreach(['name','email','phone'] as $activityField){try{wc_activity_record($conn,(int)$cart['id'],'contact_completed',['field'=>$activityField],'server',null,[$activityField=>wc_activity_contact($activityField,$_POST[$activityField]??'')]);}catch(InvalidArgumentException $ignored){}}
    $details=wc_checkout_details($conn,$_POST,$items);
    $pending=wc_cart_query($conn,"SELECT * FROM wc_orders WHERE cart_id=? AND cart_version=? AND status='pending'",[$cart['id'],$cart['version']])->fetch(PDO::FETCH_ASSOC);
    if($pending){
        $replace=!wc_checkout_pending_matches($pending,$details,wc_checkout_test_payment_active($conn));
        $replaceReason=$replace?wc_checkout_replacement_reason($pending,$details,wc_checkout_test_payment_active($conn)):'session_replaced';
        if($pending['stripe_session_id']){
            $existing=wc_stripe()->checkout->sessions->retrieve($pending['stripe_session_id']);
            if($existing->payment_status==='paid'){wc_mark_paid($conn,$existing->toArray());echo wc_json(['redirect'=>wc_url('/purchase.php?order='.$pending['public_id'])]);exit;}
            if(!$replace&&$existing->status==='expired')$replaceReason='session_expired';
            $replace=$replace||$existing->status!=='open'||$existing->ui_mode!=='elements';
        }
        if($replace){wc_cancel_pending($conn,(int)$cart['id'],$replaceReason);$cart=wc_current_cart($conn);}
    }
    $order=wc_prepare_order($conn,$cart,$details);
    $order=wc_checkout_apply_test_payment($conn,$order);
    $_SESSION['wc_owned_orders'][$order['public_id']]=time();
    $_SESSION['wc_checkout_values']=$details;
    $result=wc_start_payment($conn,$order);
    wc_activity_record($conn,(int)$cart['id'],'payment_started',['order_id'=>$order['id']]);
    $test=wc_order_test_payment($order);
    $result['adminTestPayment']=$test!==null;
    $result['testAdjustment']=$test?wc_cart_decimal($test['original_total_pence']-100):null;
    $result['publishableKey']=$publishable;
    $result['defaults']=['phoneNumber'=>$details['phone'],'billingAddress'=>wc_checkout_billing($details)];
    $result['shipping']=wc_cart_decimal((int)$order['shipping_pence']);
    $result['destination']=$details['method']==='delivery'?'Delivery to '.$details['postcode']:'Collection';
    if(isset($details['deliveries'])){$count=count(array_filter($details['deliveries'],static fn($group)=>$group['method']==='delivery'));$result['destination']=$count.' Deliver'.($count===1?'y':'ies').' · £'.wc_cart_decimal((int)$order['shipping_pence']);ob_start();wc_render_delivery_groups($details['deliveries']);$result['deliveriesHtml']=ob_get_clean();}
    echo wc_json($result);
}catch(InvalidArgumentException $error){if($activityCart)wc_activity_record($conn,(int)$activityCart['id'],'checkout_invalid',['code'=>wc_activity_validation_code($error)]);http_response_code(422);echo wc_json(['error'=>$error->getMessage()]);}
catch(Throwable $error){if($activityCart)wc_activity_record($conn,(int)$activityCart['id'],'server_error',['code'=>'checkout_session_failed']);error_log('Elements checkout failed ('.get_class($error).', '.$error->getCode().').');http_response_code(503);echo wc_json(['error'=>'Secure payment is temporarily unavailable. Please try again. Your basket is saved.']);}
