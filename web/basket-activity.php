<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
header('Content-Type: application/json');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
if((int)($_SERVER['CONTENT_LENGTH']??0)>4096){http_response_code(413);exit;}
wc_csrf_check();
$cart=wc_activity_owned_cart($conn);
if(!$cart){http_response_code(403);exit;}
try {
    if(!wc_activity_capture($conn,$cart,$_POST)){http_response_code(503);echo wc_json(['saved'=>false]);exit;}
    echo wc_json(['saved'=>true]);
}catch(InvalidArgumentException $e){http_response_code(422);echo wc_json(['saved'=>false]);}
catch(OverflowException $e){http_response_code(429);echo wc_json(['saved'=>false]);}
catch(Throwable $e){error_log('Basket activity endpoint unavailable ('.get_class($e).').');http_response_code(503);echo wc_json(['saved'=>false]);}
