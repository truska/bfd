<?php
// Connection-local temporary tables and mocked Stripe; never creates real payments or emails.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function poundCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function poundReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Unauthorized test checkout accepted');}
foreach(['wc_settings','wc_admin_users','wc_admin_sessions','wc_carts','wc_orders','wc_order_checkout_history','wc_sales_orders','wc_order_items','wc_payments','wc_audit_log','wc_login_attempts','wc_mail_outbox','wc_refunds'] as $table){
    $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
    $schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
    $schema=preg_replace('/,\n\)/',"\n)",$schema);
    $conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
$details=['method'=>'collection','name'=>'Admin Test','billing_country'=>'GB','billing_address1'=>'1 Test Street','billing_town'=>'Belfast','billing_postcode'=>'BT1 1AA'];
wc_cart_query($conn,"INSERT INTO wc_carts (token_hash,currency,expires_at) VALUES (?,'gbp',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",[hash('sha256','test')]);$cartId=(int)$conn->lastInsertId();
wc_cart_query($conn,"INSERT INTO wc_orders (public_id,cart_id,cart_version,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence) VALUES (?,?,1,'gbp','pound-test@example.invalid','Admin Test','00000000000',?,5000,499,5499)",[bin2hex(random_bytes(16)),$cartId,wc_json($details)]);$id=(int)$conn->lastInsertId();
wc_cart_query($conn,"INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json) VALUES (?,1,'Test Flowers',2,2500,'','2026-12-20','[]')",[$id]);
$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
poundCheck(wc_checkout_pending_matches($order,$details,false)&&!wc_checkout_pending_matches($order,$details,true),'Full-price session reused for £1 test');
$_POST['admin_pound_test']='1';$_POST['total_pence']='100';
poundCheck((int)wc_checkout_apply_test_payment($conn,$order)['total_pence']===5499,'Guest changed payment amount');
wc_cart_query($conn,"INSERT INTO wc_admin_users (email,role_code,active,session_version) VALUES ('pound-admin@example.invalid','owner',1,1)");$admin=(int)$conn->lastInsertId();
wc_cart_query($conn,"INSERT INTO wc_admin_sessions (id,data,expires_at) VALUES ('pound-test-session','',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR))");
$grant=['admin_id'=>$admin,'version'=>1,'cms_session'=>'pound-test-session','expires'=>time()+900];
$_SESSION['wc_checkout_admin_bypass']=$grant;
poundCheck(!wc_checkout_test_payment_active($conn),'Admin who did not opt in received £1');
$grant['pound_test']=true;$_SESSION['wc_checkout_admin_bypass']=$grant;
poundCheck(wc_checkout_test_payment_active($conn),'Admin continue grant not accepted');
$site=wc_delivery_config()['site_key'];
foreach(['checkout.paused','checkout.admin_pound_test'] as $setting){
 wc_cart_query($conn,'INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,?,?)',[$site,$setting,'false']);
 poundCheck(!wc_checkout_test_payment_active($conn),'Disabled setting allowed £1: '.$setting);
 wc_cart_query($conn,'UPDATE wc_settings SET value_json=? WHERE name=?',['true',$setting]);
}
$_SESSION['wc_checkout_admin_bypass']['expires']=time()-1;poundCheck(!wc_checkout_test_payment_active($conn),'Expired grant allowed £1');$_SESSION['wc_checkout_admin_bypass']=$grant;
$order=wc_checkout_apply_test_payment($conn,$order);$test=wc_order_test_payment($order);
poundCheck(wc_checkout_pending_matches($order,$details,true)&&!wc_checkout_pending_matches($order,$details,false),'£1 session reused after disabling test mode');
poundCheck((int)$order['total_pence']===100&&$test['original_total_pence']===5499,'Incorrect test total/snapshot');
poundCheck((int)$order['subtotal_pence']===5000&&(int)$order['shipping_pence']===499,'Original prices lost');
poundCheck(wc_checkout_apply_test_payment($conn,$order)['delivery_json']===$order['delivery_json'],'Retry changed snapshot');
wc_stripe();$transport=new class implements \Stripe\HttpClient\ClientInterface {
 public array $created=[];
 public array $customer=[];
 public array $customerKeys=[];
 public function request($method,$url,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
  if(str_ends_with($url,'/customers')){
   $this->customer=$params;$this->customerKeys=array_values(array_filter($headers,static fn($header)=>stripos($header,'Idempotency-Key:')===0));
   return [json_encode(['id'=>'cus_test_pound','object'=>'customer','name'=>$params['name'],'email'=>$params['email']]),200,[]];
  }
  $this->created=$params;
  return [json_encode(['id'=>'cs_test_pound','object'=>'checkout.session','livemode'=>false,'client_secret'=>'test-secret','ui_mode'=>'elements','status'=>'open']),200,[]];
 }
};\Stripe\ApiRequestor::setHttpClient($transport);
wc_start_payment($conn,$order);$params=$transport->created;
poundCheck($params['payment_intent_data']['description']==='ADMIN £1 TEST - BFD Order No.'.$order['public_id'],'Incorrect £1 admin payment description');
poundCheck($params['customer']==='cus_test_pound'&&!isset($params['customer_email'])&&$transport->customer['name']===$order['customer_name']&&$transport->customer['email']===$order['email'],'Customer name/email/link mismatch');
poundCheck($transport->customer['metadata']===$params['metadata']&&$transport->customerKeys===['Idempotency-Key: wc-customer-v1-'.$order['public_id']],'Customer metadata/idempotency mismatch');
poundCheck($params['payment_intent_data']['receipt_email']===$order['email'],'Admin test receipt email changed');
poundCheck($params['metadata']===['wc_order'=>$order['public_id'],'wc_order_reference'=>wc_order_reference(wc_with_order_reference($conn,$order)),'admin_payment_test'=>'pound','original_total_pence'=>'5499']&&$params['payment_intent_data']['metadata']===$params['metadata'],'Admin test metadata changed');
poundCheck(count($params['line_items'])===1&&$params['line_items'][0]['price_data']['unit_amount']===100&&$params['line_items'][0]['quantity']===1,'Stripe charge differs from £1');
poundCheck($params['metadata']['admin_payment_test']==='pound'&&$params['payment_intent_data']['metadata']['original_total_pence']==='5499','Stripe test metadata missing');
poundCheck((int)$conn->query('SELECT amount_pence FROM wc_payments')->fetchColumn()===100,'Payment snapshot incorrect');
$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
wc_cart_query($conn,"UPDATE wc_settings SET value_json='false' WHERE name='checkout.admin_pound_test'");
poundReject(fn()=>wc_start_payment($conn,$order));
// Existing paid £1 tests must still reconcile after testing is switched off.
$paid=['id'=>'cs_test_pound','livemode'=>false,'payment_status'=>'paid','amount_total'=>100,'currency'=>'gbp','payment_intent'=>'pi_pound_test','metadata'=>['wc_order'=>$order['public_id'],'wc_order_reference'=>wc_order_reference(wc_with_order_reference($conn,$order))]];
wc_mark_paid($conn,$paid);wc_mark_paid($conn,$paid);
poundCheck($conn->query('SELECT status FROM wc_orders')->fetchColumn()==='paid','£1 payment did not reconcile');
poundCheck((int)$conn->query('SELECT COUNT(*) FROM wc_mail_outbox')->fetchColumn()===1,'Receipt duplicated');
$mail=json_decode($conn->query('SELECT payload_json FROM wc_mail_outbox')->fetchColumn(),true);
poundCheck(str_contains($mail['text'],'Total Paid: £1.00')&&str_contains($mail['text'],'Admin Test Adjustment: £-53.99')&&str_contains($mail['html'],'not a customer order'),'Receipt missing £1 test adjustment/notice');
$refund=['id'=>'re_pound_test','payment_intent'=>'pi_pound_test','amount'=>101,'currency'=>'gbp','status'=>'succeeded','metadata'=>[]];
try{wc_sync_refund($conn,$refund);throw new LogicException('Over-refund accepted');}catch(RuntimeException $e){}
$refund['amount']=100;wc_sync_refund($conn,$refund);
poundCheck($conn->query('SELECT status FROM wc_orders')->fetchColumn()==='refunded','£1 full refund not reconciled');
wc_cart_query($conn,"UPDATE wc_settings SET value_json='true'");wc_cart_query($conn,'DELETE FROM wc_admin_sessions');
poundCheck(!wc_checkout_test_payment_active($conn),'Logged-out admin allowed £1');
echo "PASS £1 admin-only opt-in, settings/expiry/logout restrictions, price preservation, Stripe amount/metadata, idempotent paid reconciliation, receipt and £1 refund limit (temporary tables and mocked Stripe).\n";
