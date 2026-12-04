<?php
// CLI integration tests. All wc_* writes are isolated in connection-local temporary tables.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
define('WC_DELIVERY_TEST_MODE',false);
ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function verify(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
function invalid(callable $call): void {try{$call();}catch(InvalidArgumentException $error){return;}throw new RuntimeException('Invalid input accepted');}
$tables=['wc_mail_outbox','wc_carts','wc_cart_items','wc_orders','wc_order_checkout_history','wc_sales_orders','wc_order_items','wc_payments','wc_admin_users','wc_refunds','wc_audit_log','wc_webhook_events','wc_login_attempts'];
foreach($tables as $table){
    $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
    $schema=implode("\n",array_filter(explode("\n",$schema),static fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
    $schema=preg_replace('/,\n\)/',"\n)",$schema);
    $schema=preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1);$conn->exec($schema);
}
$productId=(int)$conn->query("SELECT id FROM products WHERE showonweb='Yes' AND instock='Yes' ORDER BY id LIMIT 1")->fetchColumn();
$product=wc_cart_product($conn,$productId);$groups=wc_cart_options($conn,$product);$options=[];$messages=[];$expected=wc_cart_base_price($conn,$product);
foreach($groups as $id=>$group){$choice=end($group['choices']);if(in_array($group['attr_type'],['A','C'],true)){$options[$id]=(int)$choice['id'];$expected+=wc_cart_money((string)$choice['price']);}if($group['showtextbox']==='Yes')$messages[$id]="O'Brien £ <script>test</script>\nWith love";}
$postcode=$conn->query("SELECT postcode FROM postcode WHERE showonweb='Yes' ORDER BY sort LIMIT 1")->fetchColumn().' 1AA';
$today=new DateTimeImmutable('today',new DateTimeZone('Europe/London'));$date='';
for($i=1;$i<30;$i++){try{$date=wc_cart_date($conn,$today->modify('+'.$i.' days')->format('d-m-Y'));break;}catch(InvalidArgumentException $e){}}
$input=['quantity'=>2,'postcode'=>$postcode,'delivery_date'=>$date,'options'=>$options,'messages'=>$messages,'pprice'=>'0.01'];
$collection=wc_cart_quote($conn,$productId,array_replace($input,['fulfilment'=>'collection','postcode'=>'']));
verify($collection['postcode']===''&&$collection['fulfilment']==='collection','Collection incorrectly needs a delivery postcode');
verify(wc_shipping($conn,[],'collection')===0,'Collection rate incorrect');
$cart=wc_current_cart($conn);$tokenA=$_COOKIE['wc_basket'];$line=wc_store_add($conn,$cart,$productId,$input);
$item=wc_items($conn,(int)$cart['id'])[0];verify((int)$item['unit_pence']===$expected,'Posted price affected calculation');verify((int)$item['quantity']===2,'Quantity lost');
$attributes=json_decode($item['attributes_json'],true);verify(!$messages||in_array(reset($messages),array_column($attributes,'message'),true),'Card message changed');
$second=$input;$second['messages']=array_map(static fn($message)=>'Second card',$messages);$line2=wc_store_add($conn,$cart,$productId,$second);verify($line!==$line2,'Separate items merged');
unset($_COOKIE['wc_basket']);$cartB=wc_current_cart($conn);$tokenB=$_COOKIE['wc_basket'];verify($tokenA!==$tokenB&&wc_items($conn,(int)$cartB['id'])===[],'Guest baskets mixed');
invalid(fn()=>wc_store_add($conn,$cartB,$productId,$input,$line));invalid(fn()=>wc_store_remove($conn,$cartB,$line));
foreach([['quantity'=>0],['quantity'=>-2],['postcode'=>"' OR 1=1 --"],['delivery_date'=>'31-02-2027'],['options'=>[999999=>1]]] as $bad)invalid(fn()=>wc_store_add($conn,$cart,$productId,array_replace($input,$bad)));
$changed=$input;$changed['quantity']=3;wc_store_add($conn,$cart,$productId,$changed,$line);verify((int)wc_items($conn,(int)$cart['id'])[0]['quantity']===3,'Cart update failed');
$details=['name'=>'Test buyer','email'=>'commerce-test@example.invalid','phone'=>'00000000000','method'=>'delivery','separate_delivery'=>'1','billing_address1'=>'Buyer address','billing_address2'=>'','billing_town'=>'New York','billing_state'=>'NY','billing_postcode'=>'10001','billing_country'=>'US','address1'=>'Test address','address2'=>'','town'=>'Belfast','postcode'=>$postcode];
$otherOutward=wc_cart_query($conn,"SELECT postcode FROM postcode WHERE showonweb='Yes' AND postcode<>? ORDER BY sort LIMIT 1",[explode(' ',$postcode)[0]])->fetchColumn();
if($otherOutward)$details['postcode']=$otherOutward.' 1AA';
$order=wc_prepare_order($conn,$cart,$details);$retry=wc_prepare_order($conn,$cart,$details);verify($retry['id']===$order['id'],'Checkout retry duplicated order');
verify((int)$order['total_pence']===wc_cart_subtotal(wc_items($conn,(int)$cart['id']))+wc_shipping($conn,wc_items($conn,(int)$cart['id']),'delivery'),'Order totals incorrect');
verify((int)$conn->query('SELECT COUNT(*) FROM wc_order_items')->fetchColumn()===2,'Order snapshots missing');
verify($conn->query('SELECT postcode FROM wc_order_items LIMIT 1')->fetchColumn()===wc_cart_postcode($conn,$details['postcode']),'Item snapshot did not use the final delivery postcode');
wc_cart_query($conn,'UPDATE wc_orders SET stripe_session_id=? WHERE id=?',['cs_test_fixture',$order['id']]);
$paid=['id'=>'cs_test_fixture','livemode'=>false,'payment_status'=>'paid','amount_total'=>(int)$order['total_pence'],'currency'=>$order['currency'],'payment_intent'=>'pi_fixture','metadata'=>['wc_order'=>$order['public_id']]];
$event=['id'=>'evt_test_fixture','type'=>'checkout.session.completed','livemode'=>false,'data'=>['object'=>$paid]];
wc_process_event($conn,$event);wc_process_event($conn,$event);
wc_mark_paid($conn,$paid);
verify((int)$conn->query("SELECT COUNT(*) FROM wc_mail_outbox WHERE category='receipt'")->fetchColumn()===1,'Duplicate paid notifications queued duplicate receipts');
$receipt=json_decode($conn->query("SELECT payload_json FROM wc_mail_outbox WHERE category='receipt'")->fetchColumn(),true);
verify(count($receipt['cc'])===1&&$receipt['bcc'][0]['email']==='bfd@truska.com'&&str_contains($receipt['html'],'Total Paid'),'Receipt missing owner CC, audit BCC or total');
verify((int)$conn->query('SELECT COUNT(*) FROM wc_payments')->fetchColumn()===1,'Duplicate payment recorded');verify($conn->query('SELECT status FROM wc_orders')->fetchColumn()==='paid','Payment not confirmed');
$wrong=$paid;$wrong['amount_total']++;try{wc_mark_paid($conn,$wrong);throw new LogicException('Wrong payment total accepted');}catch(RuntimeException $e){}
$refund=['id'=>'re_test_fixture','payment_intent'=>'pi_fixture','amount'=>100,'currency'=>'gbp','status'=>'succeeded','metadata'=>[]];
$refundEvent=['id'=>'evt_refund_fixture','type'=>'refund.created','livemode'=>false,'data'=>['object'=>$refund]];
wc_process_event($conn,$refundEvent);wc_process_event($conn,$refundEvent);
verify((int)$conn->query('SELECT refunded_pence FROM wc_orders')->fetchColumn()===100,'Refund processing duplicated or lost');
$pending=$refund;$pending['status']='pending';wc_process_event($conn,['id'=>'evt_old_refund_fixture','type'=>'refund.updated','livemode'=>false,'data'=>['object'=>$pending]]);
verify($conn->query('SELECT status FROM wc_refunds')->fetchColumn()==='succeeded','Old event reversed completed refund');
wc_cart_query($conn,'INSERT INTO wc_admin_users (email,role_code) VALUES (?,?)',['viewer@example.invalid','viewer']);$viewer=(int)$conn->lastInsertId();
verify(wc_admin_can($conn,$viewer,'orders.view')&&!wc_admin_can($conn,$viewer,'orders.refund'),'Role permissions incorrect');
try{wc_refund($conn,$viewer,(int)$order['id'],100,'Denied',bin2hex(random_bytes(32)));throw new LogicException('Unauthorized refund accepted');}catch(RuntimeException $e){}
// Refund limits and retries use a local Stripe HTTP transport; no money moves.
wc_cart_query($conn,'INSERT INTO wc_admin_users (email,role_code) VALUES (?,?)',['owner@example.invalid','owner']);$owner=(int)$conn->lastInsertId();
invalid(fn()=>wc_refund($conn,$owner,(int)$order['id'],(int)$order['total_pence']+1,'Too much',bin2hex(random_bytes(32))));
wc_stripe();
$transport=new class implements \Stripe\HttpClient\ClientInterface {
    public int $calls=0;
    public bool $failOnce=true;
    public bool $rejectOnce=false;
    public array $keys=[];
    public function request($method,$url,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
        if(!str_ends_with($url,'/refunds'))throw new RuntimeException('Unexpected test API request');
        $this->calls++;$this->keys[]=array_values(array_filter($headers,static fn($header)=>stripos($header,'Idempotency-Key:')===0));
        if($this->failOnce){$this->failOnce=false;throw \Stripe\Exception\ApiConnectionException::factory('Simulated test outage');}
        if($this->rejectOnce){$this->rejectOnce=false;return [json_encode(['error'=>['type'=>'invalid_request_error','code'=>'charge_already_refunded','message'=>'Synthetic rejection']]),400,[]];}
        return [json_encode(['id'=>'re_transport_'.$this->calls,'object'=>'refund','payment_intent'=>$params['payment_intent'],'amount'=>$params['amount'],'currency'=>'gbp','status'=>'succeeded','metadata'=>$params['metadata']]),200,[]];
    }
};
\Stripe\ApiRequestor::setHttpClient($transport);
$requestKey=bin2hex(random_bytes(32));
try{wc_refund($conn,$owner,(int)$order['id'],100,'Test retry',$requestKey);throw new LogicException('Expected transport failure');}catch(\Stripe\Exception\ApiConnectionException $e){}
$partial=wc_refund($conn,$owner,(int)$order['id'],100,'Test retry',$requestKey);
verify($partial['status']==='succeeded','Refund retry did not succeed');
$again=wc_refund($conn,$owner,(int)$order['id'],100,'Test retry',$requestKey);
verify($again['id']===$partial['id']&&$transport->calls===2,'Refund retry issued duplicate API requests');
verify($transport->keys[0]!==[]&&$transport->keys[0]===$transport->keys[1],'Refund retry changed the idempotency key');
$rejectedKey=bin2hex(random_bytes(32));$transport->rejectOnce=true;
try{wc_refund($conn,$owner,(int)$order['id'],100,'Rejected test',$rejectedKey);throw new LogicException('Expected Stripe rejection');}catch(\Stripe\Exception\InvalidRequestException $e){}
verify(wc_cart_query($conn,'SELECT status FROM wc_refunds WHERE request_key=?',[$rejectedKey])->fetchColumn()==='failed','Rejected refund stayed reserved');
$remaining=(int)$order['total_pence']-200;
$full=wc_refund($conn,$owner,(int)$order['id'],$remaining,'Test remainder',bin2hex(random_bytes(32)));
verify($conn->query('SELECT status FROM wc_orders')->fetchColumn()==='refunded','Full refund state incorrect');
invalid(fn()=>wc_refund($conn,$owner,(int)$order['id'],1,'Excess',bin2hex(random_bytes(32))));

// A failed item insertion must roll back its complete operation.
$before=(int)$conn->query('SELECT COUNT(*) FROM wc_cart_items')->fetchColumn();
$conn->exec('ALTER TABLE wc_cart_items DROP COLUMN messages_json');
try{wc_store_add($conn,$cartB,$productId,$input);throw new LogicException('Expected schema failure');}catch(PDOException $e){}
verify((int)$conn->query('SELECT COUNT(*) FROM wc_cart_items')->fetchColumn()===$before,'Failed item left partial data');
echo "PASS guest isolation, server prices, options/messages, validation, edits, order snapshots, payment/refund event idempotency, permissions and rollback\n";
