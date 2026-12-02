<?php
require_once dirname(__DIR__,2).'/private/dbcon.php';
require_once dirname(__DIR__,2).'/private/cart.php';
$json=str_contains($_SERVER['HTTP_ACCEPT']??'','application/json');
header('Content-Type: '.($json?'application/json':'text/plain').'; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');echo $json?json_encode(['valid'=>false,'message'=>'Please submit a postcode.']):'sorry';exit;}
try{
    $input=$_POST['postcode']??'';
    if(!is_string($input)||strlen($input)>20)throw new InvalidArgumentException('Please enter a complete delivery postcode.');
    $postcode=wc_cart_postcode($conn,$input);
    echo $json?json_encode(['valid'=>true,'postcode'=>$postcode,'message'=>'Delivery is available to this postcode.']):'ok';
}catch(InvalidArgumentException $error){
    if($json)http_response_code(422);
    echo $json?json_encode(['valid'=>false,'message'=>$error->getMessage()]):'sorry';
}
