<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__).'/private/commerce/receipt-access.php';
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');
$receipt=$_GET['receipt']??null;
if($receipt!==null){
    $public=is_string($receipt)?wc_receipt_reference($receipt):null;
    if(!$public){http_response_code(404);exit('This receipt link is invalid or has expired.');}
    // Link access is read-only and never grants basket, account or session ownership.
    $order=wc_cart_query($conn,"SELECT * FROM wc_orders WHERE public_id=? AND status IN ('paid','partially_refunded','refunded')",[$public])->fetch(PDO::FETCH_ASSOC);
}else{
$public=$_GET['order']??'';
if(!is_string($public)||!preg_match('/^[a-f0-9]{32}$/D',$public)){http_response_code(404);exit('Order not found.');}
$order=wc_cart_query($conn,'SELECT o.* FROM wc_orders o INNER JOIN wc_carts c ON c.id=o.cart_id WHERE o.public_id=? AND (c.token_hash=? OR ?=1)',[$public,hash('sha256',is_string($_COOKIE['wc_basket']??null)?$_COOKIE['wc_basket']:''),isset($_SESSION['wc_owned_orders'][$public])?1:0])->fetch(PDO::FETCH_ASSOC);
}
if(!$order){http_response_code(404);exit('Order not found.');}
if($order['status']==='pending'&&$order['stripe_session_id']){
    try{wc_mark_paid($conn,wc_stripe()->checkout->sessions->retrieve($order['stripe_session_id'])->toArray());$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$order['id']])->fetch(PDO::FETCH_ASSOC);}
    catch(Throwable $error){error_log('Payment confirmation lookup failed: '.$error->getCode());}
}
$GLOBALS['wc_receipt_print']=true;
wc_page_start(in_array($order['status'],['paid','partially_refunded','refunded'],true)?'Thank you for your order':'Payment confirmation');
require __DIR__.'/includes/receipt-summary.php';
wc_page_end();
