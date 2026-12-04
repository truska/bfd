<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/commerce/checkout-history-view.php';
function historyCheck(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function historyReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new LogicException('Invalid checkout-history operation accepted');}
foreach(['wc_carts','wc_orders','wc_order_items','wc_order_checkout_history','wc_sales_orders','wc_payments','wc_mail_outbox','wc_audit_log','wc_webhook_events','wc_login_attempts'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
historyCheck(wc_order_reference_prefix('David Cunningham')==='CU'&&wc_order_reference_prefix("Mary O'Neill")==='ON'&&wc_order_reference_prefix('Jean Éclair')==='EC','Surname prefix incorrect');
$makeCart=function(int $id,int $version=1)use($conn){wc_cart_query($conn,"INSERT INTO wc_carts (id,token_hash,currency,version,expires_at) VALUES (?,?,'gbp',?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",[$id,hash('sha256','cart-'.$id),$version]);};
$makeOrder=function(int $cart,int $version,string $name='David Cunningham',string $status='pending',string $billing='First Road')use($conn):array{
 $details=['name'=>$name,'email'=>'test@example.invalid','phone'=>'00000000000','method'=>'collection','billing_address1'=>$billing,'billing_address2'=>'','billing_town'=>'Belfast','billing_postcode'=>'BT1 1AA','billing_country'=>'GB'];
 $public=bin2hex(random_bytes(16));wc_cart_query($conn,"INSERT INTO wc_orders (public_id,cart_id,cart_version,status,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence) VALUES (?,?,?,?,'gbp','test@example.invalid',?,'00000000000',?,1000,0,1000)",[$public,$cart,$version,$status,$name,wc_json($details)]);$id=(int)$conn->lastInsertId();
 wc_cart_query($conn,'UPDATE wc_orders SET stripe_session_id=? WHERE id=?',['cs_test_history_'.$id,$id]);return wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
};
$register=function(array $order)use($conn):string{$conn->beginTransaction();$reference=wc_register_sales_order($conn,$order);$conn->commit();return $reference;};
$event=function(string $type,array $object,string $key,int $created=0)use($conn):void{wc_process_event($conn,['id'=>'evt_history_'.$key,'type'=>$type,'livemode'=>false,'created'=>$created?:time(),'data'=>['object'=>$object]]);};
wc_stripe();$transport=new class($conn) implements \Stripe\HttpClient\ClientInterface{
 public bool $failExpiry=false;public array $paid=[];public array $created=[];public function __construct(private PDO $db){}
 public function request($method,$url,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
  if(str_ends_with($url,'/customers'))return [json_encode(['id'=>'cus_test_history','object'=>'customer']),200,[]];
  if(str_ends_with($url,'/checkout/sessions')){$this->created=$params;return [json_encode(['id'=>'cs_test_new_history','object'=>'checkout.session','client_secret'=>'test-secret','livemode'=>false,'status'=>'open','ui_mode'=>'elements']),200,[]];}
  if(preg_match('~/checkout/sessions/(cs_test_history_\d+)(/expire)?$~',$url,$m)){
   if(!empty($m[2])){historyCheck($this->db->inTransaction(),'Expiry reason not protected by transaction');if($this->failExpiry)throw new RuntimeException('Synthetic expiry failure');}
   return [json_encode($this->paid[$m[1]]??['id'=>$m[1],'object'=>'checkout.session','status'=>!empty($m[2])?'expired':'open','payment_status'=>'unpaid','ui_mode'=>'elements','livemode'=>false]),200,[]];
  }throw new RuntimeException('Unexpected Stripe test request');
 }
};\Stripe\ApiRequestor::setHttpClient($transport);
$makeCart(1,2);$a=$makeOrder(1,2);$reference=$register($a);historyCheck((bool)preg_match('/^CU\d{6,}$/D',$reference),'Sales reference is not short CU + sequence');
$details=json_decode($a['delivery_json'],true);$details['billing_address1']='Second Road';historyCheck(wc_checkout_replacement_reason($a,$details,false)==='billing_changed','Billing replacement reason wrong');
wc_cancel_pending($conn,1,'billing_changed');$history=wc_checkout_histories($conn,[$a['id']])[$a['id']];historyCheck($history['cancellation_kind']==='superseded'&&$history['reason_code']==='billing_changed','Billing change labelled customer cancellation');
$event('checkout.session.expired',['id'=>$a['stripe_session_id']],'a-expired');historyCheck(wc_checkout_histories($conn,[$a['id']])[$a['id']]['reason_code']==='billing_changed','Delayed expiry overwrote explicit reason');
historyCheck((int)wc_cart_query($conn,'SELECT version FROM wc_carts WHERE id=1')->fetchColumn()===3,'Expiry bumped cart version twice');
$b=$makeOrder(1,3,'David Smith','pending','Second Road');$conn->beginTransaction();wc_checkout_link_successor($conn,(int)$b['id']);$conn->commit();
historyCheck(wc_order_reference(wc_with_order_reference($conn,$b))===$reference&&wc_checkout_histories($conn,[$a['id']])[$a['id']]['successor_order_id']===$b['id'],'Replacement changed sales reference or lost predecessor link');
$failure=['id'=>'pi_history_b','amount'=>1000,'currency'=>'gbp','metadata'=>['wc_order'=>$b['public_id']],'last_payment_error'=>['code'=>'card_declined','decline_code'=>'insufficient_funds','message'=>'RAW_CARD_DETAIL_MUST_NOT_BE_SAVED']];
$event('payment_intent.payment_failed',$failure,'b-declined');$event('payment_intent.payment_failed',$failure,'b-declined');
historyCheck(wc_cart_query($conn,'SELECT status FROM wc_orders WHERE id=?',[$b['id']])->fetchColumn()==='pending'&&(int)$conn->query('SELECT COUNT(*) FROM wc_orders')->fetchColumn()===2,'Decline cancelled or duplicated order');
$h=wc_checkout_histories($conn,[$b['id']])[$b['id']];historyCheck($h['last_failure_code']==='card_declined'&&$h['last_decline_code']==='insufficient_funds'&&!str_contains(wc_json($h),'RAW_CARD'),'Failure codes not recorded safely');
$event('payment_intent.payment_failed',array_replace($failure,['last_payment_error'=>['code'=>'old_error']]),'b-old',time()-3600);historyCheck(wc_checkout_histories($conn,[$b['id']])[$b['id']]['last_failure_code']==='card_declined','Older failure overwrote latest');
$paid=['id'=>$b['stripe_session_id'],'livemode'=>false,'payment_status'=>'paid','amount_total'=>1000,'currency'=>'gbp','payment_intent'=>'pi_history_b','metadata'=>['wc_order'=>$b['public_id']]];wc_mark_paid($conn,$paid);$event('checkout.session.expired',['id'=>$b['stripe_session_id']],'b-late-expiry');
historyCheck(wc_cart_query($conn,'SELECT status FROM wc_orders WHERE id=?',[$b['id']])->fetchColumn()==='paid','Stale expiry cancelled paid order');
$mail=json_decode($conn->query("SELECT payload_json FROM wc_mail_outbox WHERE category='receipt'")->fetchColumn(),true);historyCheck($mail['subject']==='Payment Receipt — '.$reference&&str_contains($mail['text'],'Order: '.$reference),'Receipt does not use stable sales reference');
$visible=wc_cart_query($conn,'SELECT o.id FROM wc_orders o WHERE o.cart_id=1 AND '.wc_checkout_representative_sql())->fetchAll(PDO::FETCH_COLUMN);historyCheck(array_map('intval',$visible)===[(int)$b['id']],'Default list does not show one paid representative');
historyCheck((int)wc_cart_query($conn,'SELECT COUNT(*) FROM wc_orders o WHERE o.cart_id=1')->fetchColumn()===2,'Attempts were deleted instead of hidden');
$makeCart(2);$nextPurchase=$makeOrder(2,1,'David Cunningham');$nextRef=$register($nextPurchase);historyCheck($nextRef!==$reference&&str_starts_with($nextRef,'CU'),'Next purchase reused order number');
// Independent expiry and payment-failure reasons remain visible when no replacement exists.
$makeCart(3);$expired=$makeOrder(3,1);$register($expired);$event('checkout.session.expired',['id'=>$expired['stripe_session_id']],'expired');historyCheck(wc_checkout_histories($conn,[$expired['id']])[$expired['id']]['reason_code']==='session_expired','Natural expiry mislabelled');
$makeCart(4);$async=$makeOrder(4,1);$register($async);$event('checkout.session.async_payment_failed',['id'=>$async['stripe_session_id']],'async-failed');historyCheck(wc_checkout_histories($conn,[$async['id']])[$async['id']]['reason_code']==='payment_failed','Terminal payment failure not distinct');
$makeCart(5);$customer=$makeOrder(5,1);$register($customer);wc_cancel_pending($conn,5,'customer_cancelled');historyCheck(wc_checkout_status_label(['status'=>'cancelled'],wc_checkout_histories($conn,[$customer['id']])[$customer['id']])==='Customer Cancelled','Explicit customer cancellation not distinct');
$makeCart(6);$rollback=$makeOrder(6,1);$register($rollback);$transport->failExpiry=true;
try{wc_cancel_pending($conn,6,'basket_updated');throw new LogicException('Expiry failure ignored');}catch(RuntimeException $e){}
historyCheck(!wc_checkout_histories($conn,[$rollback['id']])&&wc_cart_query($conn,'SELECT status FROM wc_orders WHERE id=?',[$rollback['id']])->fetchColumn()==='pending','Failed expiry left cancellation/history committed');$transport->failExpiry=false;
wc_cancel_pending($conn,6,'basket_updated');historyCheck(wc_checkout_histories($conn,[$rollback['id']])[$rollback['id']]['reason_code']==='basket_updated','Basket update reason lost');
// Reconcile the verified historical pattern without rewriting either original ID/payment.
$makeCart(7,3);$legacy=$makeOrder(7,2,'Buyer Cunningham','cancelled','First Road');$replacement=$makeOrder(7,3,'Buyer Cunningham','paid','Second Road');$legacyRef=$register($replacement);
$before=(int)$conn->query('SELECT COUNT(*) FROM wc_audit_log')->fetchColumn();$preview=wc_checkout_reconcile($conn,$legacy['public_id'],$replacement['public_id'],'billing_changed');historyCheck(!$preview['applied']&&!wc_checkout_histories($conn,[$legacy['id']]),'Preview wrote historical data');
$result=wc_checkout_reconcile($conn,$legacy['public_id'],$replacement['public_id'],'billing_changed',true);historyCheck($result['applied']&&wc_checkout_histories($conn,[$legacy['id']])[$legacy['id']]['successor_order_id']===$replacement['id'],'Historical link not applied');
wc_checkout_reconcile($conn,$legacy['public_id'],$replacement['public_id'],'billing_changed',true);historyCheck((int)$conn->query('SELECT COUNT(*) FROM wc_audit_log')->fetchColumn()===$before+1,'Reconciliation is not idempotent');
historyReject(fn()=>wc_checkout_reconcile($conn,$legacy['public_id'],$b['public_id'],'billing_changed',true));
$attempts=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE cart_id=1 ORDER BY cart_version')->fetchAll(PDO::FETCH_ASSOC);ob_start();wc_render_checkout_history(wc_with_order_reference($conn,$b),$attempts,wc_checkout_histories($conn,array_column($attempts,'id')));$html=ob_get_clean();historyCheck(str_contains($html,$reference)&&str_contains($html,'Replaced after billing details changed')&&str_contains($html,'insufficient funds')&&!str_contains($html,'RAW_CARD'),'History view lost explanation/failure/stable number');
// Short, guessable references must never replace receipt bearer tokens or internal IDs.
historyCheck(wc_receipt_reference($reference)===null&&$a['public_id']!==$b['public_id'],'Sales number became a public access token or internal IDs changed');
$sessionless=$makeOrder(2,2,'David Smith');$conn->beginTransaction();wc_checkout_link_successor($conn,(int)$sessionless['id']);$conn->commit();wc_cart_query($conn,'UPDATE wc_orders SET stripe_session_id=NULL WHERE id=?',[$sessionless['id']]);$sessionless=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$sessionless['id']])->fetch(PDO::FETCH_ASSOC);wc_start_payment($conn,$sessionless);
historyCheck($transport->created['payment_intent_data']['description']==='BFD Order No.'.$nextRef&&$transport->created['metadata']['wc_order']===$sessionless['public_id']&&$transport->created['metadata']['wc_order_reference']===$nextRef,'Stripe did not separate business and internal attempt references');
echo "PASS stable surname/sequence references, successor links, exact reasons, stale events, retriable card declines, paid protection, one-row listing, receipt/Stripe references, historical reconciliation and transaction rollback (temporary tables, mocked Stripe).\n";
