<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/mail/bootstrap.php';
$order=['public_id'=>str_repeat('a',32),'paid_at'=>'2026-12-02 12:30:00','customer_name'=>'Test Cardholder','email'=>'customer@example.invalid','phone'=>'01234567890','subtotal_pence'=>10000,'shipping_pence'=>998,'total_pence'=>10998];
$details=['billing_country'=>'GB','billing_address1'=>'1 Billing Road','billing_town'=>'Belfast','billing_postcode'=>'BT1 1AA','deliveries'=>[]];$items=[];
foreach([1,2] as $n){$details['deliveries'][]=['key'=>'group'.$n,'method'=>'delivery','date'=>'2026-12-0'.($n+2),'address'=>['address1'=>$n.' Recipient Road','town'=>'Belfast','postcode'=>'BT1 1AA'],'recipients'=>['Recipient '.$n],'instructions'=>'Shared notes '.$n,'shipping_pence'=>499];$items[]=['product_name'=>'Flowers '.$n,'quantity'=>1,'unit_pence'=>5000,'attributes_json'=>json_encode([['name'=>'Theme','value'=>'Seasonal','message'=>'Card <message> '.$n],['name'=>'TeddyBear','value'=>'Yes','message'=>'']]),'delivery_json'=>json_encode(['key'=>'group'.$n,'recipient_name'=>'Recipient '.$n,'line_instructions'=>'Instructions '.$n])];}
$extra=$items[0];$extra['product_name']='Second Product';$items[]=$extra;
$order['delivery_json']=json_encode($details);$body=wc_mail_receipt_body($order,$items,'https://example.invalid/purchase.php?receipt=test');
foreach(['Cardholder’s Details','Payment Summary','Delivery 1','Delivery 2','Flowers 1','Flowers 2','Shared notes 1','Shared notes 2','Instructions 1','Instructions 2','Teddy Bear','2nd Dec 2026','View Your Receipt'] as $needle)if(!str_contains($body['html'],$needle))throw new RuntimeException('Missing '.$needle);
if(substr_count($body['html'],'border-top:1px solid #d8cfd5')!==1)throw new RuntimeException('Product divider missing or crossed deliveries');
if(substr_count($body['html'],'text-align:right')!==2)throw new RuntimeException('Carriage costs not aligned right');
if(str_contains($body['html'],'Card <message>')||!str_contains($body['html'],'Card &lt;message&gt;'))throw new RuntimeException('Escaping failed');
if(substr_count($body['html'],'Flowers 1 × 1')!==1||substr_count($body['html'],'Flowers 2 × 1')!==1)throw new RuntimeException('Product duplicated across groups');
if(!str_contains($body['text'],'Instructions 2')||!str_contains($body['text'],'Card <message> 1'))throw new RuntimeException('Text alternative lost details');
file_put_contents('/tmp/bfd-receipt-email-preview.html',wc_mail_layout('Payment Receipt',$body['html'],'Belfast Flower Delivery'));
echo "PASS receipt email columns, delivery grouping, messages, instructions, escaping and plain text.\n";
