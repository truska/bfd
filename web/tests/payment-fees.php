<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$schema=$conn->query('SHOW CREATE TABLE wc_payments')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($l)=>!preg_match('/^\s*CONSTRAINT/',$l)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
wc_cart_query($conn,"INSERT INTO wc_payments (order_id,stripe_session_id,stripe_payment_intent,amount_pence,currency,status) VALUES (1,'cs_fee_test','pi_fee_test',10000,'gbp','paid')");
$p=$conn->query('SELECT * FROM wc_payments')->fetch(PDO::FETCH_ASSOC);
wc_store_payment_fee($conn,$p,['id'=>'txn_test','amount'=>10000,'currency'=>'gbp','fee'=>170]);
$fee=$conn->query('SELECT stripe_fee_pence FROM wc_payments')->fetchColumn();if((int)$fee!==170)throw new RuntimeException('Fee not stored');
foreach([0=>9830,2000=>7830,10000=>-170] as $refund=>$expected){$net=(int)wc_cart_query($conn,'SELECT CAST(amount_pence AS SIGNED)-?-stripe_fee_pence FROM wc_payments',[$refund])->fetchColumn();if($net!==$expected)throw new RuntimeException('Net incorrect');}
try{wc_store_payment_fee($conn,$p,['id'=>'txn_bad','amount'=>10000,'currency'=>'usd','fee'=>170]);throw new LogicException('Currency mismatch accepted');}catch(RuntimeException $expected){}
echo "PASS Stripe fee storage, net after partial/full refunds and currency mismatch rejection; temporary table, no API calls.\n";
