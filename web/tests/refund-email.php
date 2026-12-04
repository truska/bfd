<?php
// All writes are to connection-local temporary tables. No Stripe calls or real email.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function refundMailCheck(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function refundMailReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new LogicException('Unconfirmed refund email accepted');}
foreach(['wc_orders','wc_order_checkout_history','wc_sales_orders','wc_refunds','wc_mail_outbox','wc_audit_log','wc_webhook_events','wc_admin_roles','wc_admin_users'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
wc_cart_query($conn,"INSERT INTO wc_admin_roles (code,label,level,permissions_json) VALUES ('owner','Owner',100,'[\"orders.refund\"]')");
wc_cart_query($conn,"INSERT INTO wc_admin_users (id,email,role_code) VALUES (1,'refund-admin@example.invalid','owner')");
$makeOrder=function(int $id)use($conn):array{
 wc_cart_query($conn,"INSERT INTO wc_orders (id,public_id,cart_id,cart_version,status,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence,stripe_payment_intent) VALUES (?,?,?,1,'paid','gbp','buyer@example.invalid','Buyer <script>','00000000000','{}',1000,0,1000,?)",[$id,str_pad((string)$id,32,'0',STR_PAD_LEFT),$id,'pi_refund_mail_'.$id]);
 return wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
};
$order=$makeOrder(1);$makeOrder(2);$makeOrder(3);$makeOrder(4);$makeOrder(5);
$count=fn()=>(int)$conn->query("SELECT COUNT(*) FROM wc_mail_outbox WHERE category='refund'")->fetchColumn();
$notification=fn(string $id,int $amount=250,string $status='succeeded',int $orderId=1)=>['id'=>$id,'payment_intent'=>'pi_refund_mail_'.$orderId,'amount'=>$amount,'currency'=>'gbp','status'=>$status,'metadata'=>[]];
$event=fn(string $id,array $refund)=>['id'=>$id,'type'=>'refund.updated','livemode'=>false,'data'=>['object'=>$refund]];
foreach(['pending','requires_action','failed','canceled'] as $status)wc_sync_refund($conn,$notification('re_mail_'.$status,50,$status));
refundMailCheck($count()===0,'Non-success status sent email');
$pendingId=(int)wc_cart_query($conn,'SELECT id FROM wc_refunds WHERE stripe_refund_id=?',['re_mail_pending'])->fetchColumn();refundMailReject(fn()=>wc_mail_refund_notice($conn,$pendingId));
$first=$notification('re_mail_pending',50);wc_process_event($conn,$event('evt_mail_first',$first));wc_process_event($conn,$event('evt_mail_first',$first));wc_process_event($conn,$event('evt_mail_duplicate',$first));
wc_process_event($conn,['id'=>'evt_mail_charge','type'=>'charge.refunded','livemode'=>false,'data'=>['object'=>['refunds'=>['data'=>[$first]]]]]);
refundMailCheck($count()===1,'Duplicate/refund + charge events duplicated email');
$job=wc_cart_query($conn,"SELECT * FROM wc_mail_outbox WHERE category='refund'")->fetch(PDO::FETCH_ASSOC);$payload=json_decode($job['payload_json'],true);
refundMailCheck(str_contains($payload['text'],'A refund of £0.50 has been issued against your order '.$order['public_id'].'.'),'Refund message amount/reference incorrect');
refundMailCheck($payload['subject']==='Refund Issued — '.$order['public_id']&&str_contains($payload['html'],'Buyer &lt;script&gt;')&&!str_contains($payload['html'],'Buyer <script>'),'Subject or HTML escaping incorrect');
refundMailCheck($payload['to']===[['email'=>'buyer@example.invalid','name'=>'Buyer <script>']]&&$payload['bcc']===[['email'=>'bfd@truska.com','name'=>'']],'Recipient routing changed');
$owner=wc_mail_site($conn)['owner'];refundMailCheck($payload['cc']===($owner!==''?[['email'=>$owner,'name'=>'']]:[]),'Configured owner CC missing');
$again=wc_mail_refund_notice($conn,$pendingId);refundMailCheck($again===(int)$job['id']&&$count()===1,'Mail business key did not deduplicate');
wc_sync_refund($conn,$notification('re_mail_second',150));
$second=json_decode(wc_cart_query($conn,"SELECT payload_json FROM wc_mail_outbox WHERE category='refund' ORDER BY id DESC LIMIT 1")->fetchColumn(),true);
refundMailCheck($count()===2&&str_contains($second['text'],'A refund of £1.50')&&!str_contains($second['text'],'£2.00'),'Second partial refund used cumulative amount');
wc_sync_refund($conn,$notification('re_mail_final',800));
refundMailCheck($count()===3&&wc_cart_query($conn,'SELECT status FROM wc_orders WHERE id=1')->fetchColumn()==='refunded','Full refund email/status missing');
$final=json_decode(wc_cart_query($conn,"SELECT payload_json FROM wc_mail_outbox WHERE category='refund' ORDER BY id DESC LIMIT 1")->fetchColumn(),true);refundMailCheck(str_contains($final['text'],'A refund of £8.00'),'Final refund amount incorrect');
$before=$count();$conn->beginTransaction();wc_sync_refund($conn,$notification('re_mail_rollback',250,'succeeded',2));refundMailCheck($conn->inTransaction()&&$count()===$before+1,'Queue not inside refund transaction');$conn->rollBack();
refundMailCheck($count()===$before&&(int)wc_cart_query($conn,'SELECT refunded_pence FROM wc_orders WHERE id=2')->fetchColumn()===0&&!wc_cart_query($conn,'SELECT id FROM wc_refunds WHERE stripe_refund_id=?',['re_mail_rollback'])->fetchColumn(),'Refund rollback left email/state behind');
// A queue failure must roll back refund state so the same notification can retry safely.
$conn->exec('ALTER TABLE wc_mail_outbox CHANGE payload_json test_payload LONGTEXT NOT NULL');
try{wc_sync_refund($conn,$notification('re_mail_queue_retry',100,'succeeded',3));throw new LogicException('Queue failure accepted');}catch(PDOException $e){}
refundMailCheck(!$conn->inTransaction()&&(int)wc_cart_query($conn,'SELECT refunded_pence FROM wc_orders WHERE id=3')->fetchColumn()===0&&!wc_cart_query($conn,'SELECT id FROM wc_refunds WHERE stripe_refund_id=?',['re_mail_queue_retry'])->fetchColumn(),'Queue failure left partial refund state');
$conn->exec('ALTER TABLE wc_mail_outbox CHANGE test_payload payload_json LONGTEXT NOT NULL');
wc_sync_refund($conn,$notification('re_mail_queue_retry',100,'succeeded',3));refundMailCheck($count()===$before+1,'Queue failure could not retry');
// Existing historical successes must not be backfilled by new duplicate Stripe events.
wc_cart_query($conn,"INSERT INTO wc_refunds (order_id,amount_pence,reason,request_key,stripe_refund_id,status) VALUES (5,100,'Internal reason',?,'re_mail_historical','succeeded')",[hash('sha256','historical')]);
$before=$count();wc_sync_refund($conn,$notification('re_mail_historical',100,'succeeded',5));refundMailCheck($count()===$before,'Historical refund replay sent a new email');
wc_sync_refund($conn,$notification('re_mail_unknown',100,'succeeded',999));refundMailCheck(!$conn->inTransaction()&&$count()===$before,'Unknown payment left transaction/email');
$stale=$first;$stale['status']='pending';wc_sync_refund($conn,$stale);refundMailCheck($count()===$before,'Stale notification sent email');
// CMS-created refunds use the same path and idempotency as webhook-created ones.
wc_stripe();$transport=new class implements \Stripe\HttpClient\ClientInterface{
 public int $calls=0;public string $status='succeeded';
 public function request($method,$url,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){if(!str_ends_with($url,'/refunds'))throw new RuntimeException('Unexpected Stripe call');$this->calls++;return [json_encode(['id'=>'re_cms_mail_'.$this->calls,'object'=>'refund','payment_intent'=>$params['payment_intent'],'amount'=>$params['amount'],'currency'=>'gbp','status'=>$this->status,'metadata'=>$params['metadata']]),200,[]];}
};\Stripe\ApiRequestor::setHttpClient($transport);
$key=hash('sha256','cms-mail');$refund=wc_refund($conn,1,4,200,'Sensitive internal reason',$key);wc_refund($conn,1,4,200,'Sensitive internal reason',$key);
refundMailCheck($transport->calls===1&&$count()===$before+1,'CMS refund retry duplicated payment/email');
$transport->status='pending';$before=$count();$later=wc_refund($conn,1,4,100,'Internal reason',hash('sha256','cms-pending'));refundMailCheck($count()===$before,'Pending CMS refund sent email');
wc_process_event($conn,$event('evt_cms_mail_done',$notification($later['stripe_refund_id'],100,'succeeded',4)));refundMailCheck($count()===$before+1,'Confirmed pending CMS refund did not send email');
$latest=json_decode(wc_cart_query($conn,"SELECT payload_json FROM wc_mail_outbox WHERE category='refund' ORDER BY id DESC LIMIT 1")->fetchColumn(),true);refundMailCheck(!str_contains($latest['text'],'Internal reason')&&!str_contains($latest['html'],'Internal reason'),'Internal refund reason exposed');
$config=['transport'=>'sendmail','from_email'=>'sender@example.invalid','from_name'=>'Test Site','sendmail_path'=>'/usr/sbin/sendmail'];$mail=wc_mail_build($payload,$config);
refundMailCheck(array_keys($mail->getAllRecipientAddresses())===['bfd@truska.com']&&$mail->getCcAddresses()===[]&&$mail->getBccAddresses()===[],'Development recipient lock bypassed');
$jobId=(int)$job['id'];$delivered=0;
wc_mail_flush($conn,1,$jobId,static function()use($conn):void{refundMailCheck(!$conn->inTransaction(),'Email sent inside transaction');throw new RuntimeException('Synthetic delivery failure');});
refundMailCheck(wc_cart_query($conn,'SELECT status FROM wc_mail_outbox WHERE id=?',[$jobId])->fetchColumn()==='pending','Transport failure lost queued refund');
wc_cart_query($conn,'UPDATE wc_mail_outbox SET available_at=UTC_TIMESTAMP() WHERE id=?',[$jobId]);
wc_mail_flush($conn,1,$jobId,static function()use($conn,&$delivered):void{refundMailCheck(!$conn->inTransaction(),'Retry sent inside transaction');$delivered++;});
refundMailCheck($delivered===1&&wc_cart_query($conn,'SELECT status FROM wc_mail_outbox WHERE id=?',[$jobId])->fetchColumn()==='sent','Queued refund retry failed');
if(($argv[1]??'')==='--preview')file_put_contents('/tmp/bfd-refund-email-preview.html',$payload['html']);
echo "PASS successful-only partial/full refund notices, amount/reference, routing/escaping, webhook/CMS dedupe, stale/historical suppression, atomic rollback/queue retries and post-commit delivery (temporary tables, mocked Stripe, no real email).\n";
