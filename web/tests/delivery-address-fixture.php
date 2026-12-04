<?php
// Render the actual picker with synthetic data only; no DB, cart or provider calls.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function wc_e($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function wc_json($value):string{return json_encode($value,JSON_THROW_ON_ERROR);}
function wc_current_cart($db):array{return ['id'=>1];}
function wc_items($db,$id):array{return [];}
function wc_delivery_postcodes($db):array{return ['BT1','BT2'];}
function wc_address_label($a):string{return implode(', ',array_filter([$a['address1']??'',$a['address2']??'',$a['address3']??'',$a['town']??'',$a['postcode']??'']));}
$basket=($argv[1]??'')==='basket';$conn=null;
$picker=['postcode_id'=>'delivery-postcode','external_recipient'=>!$basket,'split'=>false];
if($basket)$picker['initial']=['address1'=>'Original Road','address2'=>'Flat 1','address3'=>'','town'=>'Belfast','postcode'=>'BT1 9ZZ','recipient_name'=>'Saved Recipient'];
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/vendor/bootstrap/5.3.9/bootstrap.min.css"></head><body><main class="container p-3"><form id="'.($basket?'basket-edit':'product-cart-form').'"><input name="csrf_token" type="hidden" value="synthetic-token"><label>Method<select name="fulfilment"><option value="delivery">Delivery</option><option value="collection">Collection</option></select></label>';
if(!$basket)echo '<label>Recipient<input name="recipient_name" data-product-recipient required value="Test Recipient"></label>';
require dirname(__DIR__).'/includes/address-picker.php';
echo '<button type="submit">Add to Basket</button></form></main><script src="/js/postcode-format.js"></script><script src="/js/postcode-check.js"></script><script src="/js/address-picker.js"></script></body></html>';
