<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);define('WC_DELIVERY_TEST_MODE',false);
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function addressCheck(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function addressReject(callable $call):void{try{$call();}catch(InvalidArgumentException $error){return;}throw new RuntimeException('Invalid address accepted.');}
$postcode=$conn->query("SELECT postcode FROM postcode WHERE showonweb='Yes' ORDER BY sort LIMIT 1")->fetchColumn().' 1AA';$postcode=wc_cart_postcode($conn,$postcode);
$input=['name'=>'Buyer','email'=>'buyer@example.invalid','phone'=>'+12025550100','method'=>'delivery','separate_delivery'=>'0','billing_address1'=>'Buyer Street','billing_address2'=>'','billing_town'=>'Belfast','billing_state'=>'','billing_postcode'=>$postcode,'billing_country'=>'GB','address1'=>'Forged ignored address','town'=>'Wrong town','postcode'=>'SW1A 1AA'];
$details=wc_checkout_details($conn,$input,[]);addressCheck($details['address1']==='Buyer Street'&&$details['town']==='Belfast'&&$details['postcode']===$postcode,'Billing is not the default delivery address');
$overseas=array_replace($input,['billing_country'=>'US','billing_town'=>'New York','billing_state'=>'NY','billing_postcode'=>'10001']);
addressReject(fn()=>wc_checkout_details($conn,$overseas,[]));
$separate=array_replace($overseas,['separate_delivery'=>'1','address1'=>'Recipient Street','town'=>'Belfast','postcode'=>$postcode,'recipient_name'=>'Recipient']);
$details=wc_checkout_details($conn,$separate,[['postcode'=>'BT99 9ZZ']]);addressCheck($details['billing_country']==='US'&&$details['postcode']===$postcode&&$details['recipient_name']==='Recipient','Overseas buyer/local recipient rejected or mixed');
addressCheck(wc_checkout_billing($details)['address']['postal_code']==='10001','Stripe billing uses recipient postcode');
addressReject(fn()=>wc_checkout_details($conn,array_replace($separate,['postcode'=>'SW1A 1AA']),[]));
addressReject(fn()=>wc_checkout_details($conn,array_replace($separate,['postcode'=>'not a postcode']),[]));
addressReject(fn()=>wc_checkout_details($conn,array_replace($separate,['billing_country'=>'ZZ']),[]));
addressReject(fn()=>wc_checkout_details($conn,array_replace($separate,['billing_address1'=>'']),[]));
addressReject(fn()=>wc_checkout_details($conn,array_replace($separate,['separate_delivery'=>[]]),[]));
$collection=wc_checkout_details($conn,array_replace($overseas,['method'=>'collection','postcode'=>'invalid']),[]);addressCheck($collection['postcode']===''&&$collection['address1']===''&&$collection['billing_country']==='US','Collection requires a delivery address or lost billing');
$noPostal=wc_checkout_details($conn,array_replace($separate,['billing_country'=>'AE','billing_town'=>'Dubai','billing_postcode'=>'']),[]);addressCheck($noPostal['billing_postcode']==='','Country without postcodes is unsupported');
addressCheck(wc_checkout_details($conn,$details,[])===$details,'Normalized details do not survive repeat validation');
echo "PASS worldwide billing, billing-as-delivery default, separate local recipient, collection, non-postcode countries, invalid input and Stripe address separation\n";
