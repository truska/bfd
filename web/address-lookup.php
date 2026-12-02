<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');echo wc_json(['error'=>'Please use the address lookup form.']);exit;}
wc_csrf_check();
try{
    $postcode=$_POST['postcode']??'';$page=filter_var($_POST['page']??0,FILTER_VALIDATE_INT);
    if(!is_string($postcode)||strlen($postcode)>20||$page===false)throw new InvalidArgumentException('Please enter a complete postcode.');
    echo wc_json(wc_ideal_choices($conn,$postcode,$page,null,($_POST['purpose']??'')==='billing'));
}catch(InvalidArgumentException $error){http_response_code(422);echo wc_json(['error'=>$error->getMessage()]);}
catch(Throwable $error){error_log('Address lookup unavailable ('.get_class($error).').');http_response_code(503);echo wc_json(['error'=>'Address lookup is temporarily unavailable. Please enter the address manually.']);}
