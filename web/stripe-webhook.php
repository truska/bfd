<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
$config=wc_config();
if(!str_starts_with($config['stripe_webhook_secret'],'whsec_')){http_response_code(503);exit('Webhook not configured.');}
require_once dirname(__DIR__).'/private/commerce/vendor/stripe-php/init.php';
$length=(int)($_SERVER['CONTENT_LENGTH']??0);if($length>1048576){http_response_code(413);exit;}
try{
    $payload=file_get_contents('php://input',false,null,0,1048577);
    if(strlen($payload)>1048576){http_response_code(413);exit;}
    $event=\Stripe\Webhook::constructEvent($payload,$_SERVER['HTTP_STRIPE_SIGNATURE']??'',$config['stripe_webhook_secret']);
    wc_process_event($conn,$event->toArray());http_response_code(200);echo 'Received';
}catch(\Stripe\Exception\SignatureVerificationException|UnexpectedValueException $error){http_response_code(400);echo 'Invalid signature';}
catch(Throwable $error){error_log('Stripe event processing failed ('.get_class($error).', '.$error->getCode().').');http_response_code(500);echo 'Please retry';}
