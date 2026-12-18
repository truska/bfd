<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_ACTIVITY_TEST_MODE',true);
ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/commerce/basket-activity-view.php';
foreach(require dirname(__DIR__,2).'/private/commerce/basket-activity-schema.php' as $schema)$conn->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE',$schema));
session_write_close();
require_once dirname(__DIR__,2).'/private/commerce/basket-activity-ip-schema.php';
wc_activity_ip_migrate($conn);wc_activity_ip_migrate($conn);
// Exercises real basket mutations and verified payment webhooks with isolated commerce tables and mocked Stripe.
ob_start();require __DIR__.'/commerce.php';$commerceResult=ob_get_clean();
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
function activityCheck(bool $v,string $m):void {if(!$v)throw new RuntimeException($m);}
function activityReject(callable $fn):void {try{$fn();}catch(InvalidArgumentException|OverflowException $e){return;}throw new RuntimeException('Unsafe activity accepted.');}
$codes=$conn->query('SELECT event_code FROM wc_basket_events')->fetchAll(PDO::FETCH_COLUMN);
foreach(['item_added','item_updated','buy_attempt','payment_confirmed'] as $code)activityCheck(in_array($code,$codes,true),'Missing integration event '.$code);
activityCheck((int)$conn->query("SELECT COUNT(*) FROM wc_basket_events WHERE event_code='payment_confirmed'")->fetchColumn()===1,'Duplicate payment timeline event');
$all=$conn->query('SELECT details_json FROM wc_basket_events')->fetchAll(PDO::FETCH_COLUMN);
foreach($all as $json){activityCheck(!str_contains($json,'messages_json')&&!str_contains($json,'Second card')&&!str_contains($json,'Individual card'),'Card message copied into log');}
// commerce.php deliberately removes this column to exercise rollback; restore only the TEMPORARY test table.
$conn->exec('ALTER TABLE wc_cart_items ADD COLUMN messages_json JSON NULL');
$testCart=wc_current_cart($conn);$testId=(int)$testCart['id'];
activityCheck(wc_activity_owned_cart($conn)['id']==$testId,'Basket cookie ownership not enforced');
$realToken=$_COOKIE['wc_basket'];$_COOKIE['wc_basket']=str_repeat('e',64);activityCheck(wc_activity_owned_cart($conn)===null,'Unknown basket token accepted');$_COOKIE['wc_basket']=$realToken;
foreach(['name'=>'Draft Buyer','email'=>'draft@example.invalid','phone'=>'+44 28 0000 0000'] as $field=>$value){
 $payload=['event'=>'contact_completed','event_key'=>bin2hex(random_bytes(16)),'field'=>$field,'value'=>$value,'card_number'=>'DO-NOT-STORE','client_secret'=>'DO-NOT-STORE'];
 activityCheck(wc_activity_capture($conn,$testCart,$payload),'Field completion capture failed');
 activityCheck(wc_activity_capture($conn,$testCart,$payload),'Retry failed');
}
$summary=wc_cart_query($conn,'SELECT * FROM wc_basket_activity WHERE cart_id=?',[$testId])->fetch();
activityCheck($summary['buyer_name']==='Draft Buyer'&&$summary['buyer_email']==='draft@example.invalid','Contact required form submit');
activityCheck((int)wc_cart_query($conn,"SELECT COUNT(*) FROM wc_basket_events WHERE cart_id=? AND event_code='contact_completed'",[$testId])->fetchColumn()===3,'Duplicate blur/retry events');
$base=['event'=>'contact_completed','event_key'=>bin2hex(random_bytes(16))];
activityReject(fn()=>wc_activity_capture($conn,$testCart,$base+['field'=>'card_number','value'=>'DO-NOT-STORE']));
activityReject(fn()=>wc_activity_capture($conn,$testCart,$base+['field'=>'email','value'=>'invalid']));
activityReject(fn()=>wc_activity_capture($conn,$testCart,['event'=>'payment_confirmed','event_key'=>bin2hex(random_bytes(16))]));
activityReject(fn()=>wc_activity_capture($conn,$testCart,['event'=>'browser_error','event_key'=>bin2hex(random_bytes(16)),'code'=>'DO-NOT-STORE']));
$all=$conn->query('SELECT details_json FROM wc_basket_events')->fetchAll(PDO::FETCH_COLUMN);activityCheck(!str_contains(implode('',$all),'DO-NOT-STORE'),'Non-allowlisted payload stored');
// Removal keeps its immutable item snapshot even after the row is deleted.
wc_cart_query($conn,"INSERT INTO wc_cart_items (cart_id,product_id,product_name,quantity,unit_pence,fulfilment,postcode,delivery_date,options_json,messages_json,attributes_json) VALUES (?,44,'Removed Test',2,100,'collection','','2026-12-21','{}','{}','{}')",[$testId]);
$removedId=(int)$conn->lastInsertId();wc_store_remove($conn,$testCart,$removedId);
$removed=json_decode(wc_cart_query($conn,"SELECT details_json FROM wc_basket_events WHERE cart_id=? AND event_code='item_removed'",[$testId])->fetchColumn(),true);
activityCheck($removed['item']['product_name']==='Removed Test'&&$removed['item']['quantity']===2&&$removed['items']===[],'Removal snapshot lost');
// Logging participates in the outer transaction and cannot commit it.
$before=(int)$conn->query('SELECT COUNT(*) FROM wc_basket_events')->fetchColumn();
$conn->beginTransaction();wc_activity_record($conn,$testId,'checkout_started');activityCheck($conn->inTransaction(),'Logger committed outer transaction');$conn->rollBack();
activityCheck((int)$conn->query('SELECT COUNT(*) FROM wc_basket_events')->fetchColumn()===$before,'Rolled-back activity persisted');
// Validated peer IPs, historical matching and non-customer webhook/worker exclusion.
activityCheck(wc_activity_normalize_ip('2001:0db8:0000::1')==='2001:db8::1','IPv6 normalization failed');
foreach(['not-an-ip','192.0.2.1, 198.51.100.2','<script>','192.0.2.1:80'] as $badIp)activityCheck(wc_activity_normalize_ip($badIp)===null,'Malformed IP accepted');
activityCheck(wc_activity_visitor_ip(['REMOTE_ADDR'=>'192.0.2.10','HTTP_X_FORWARDED_FOR'=>'203.0.113.99'], $realToken,hash('sha256',$realToken))==='192.0.2.10','Forwarded header trusted');
activityCheck(wc_activity_visitor_ip(['REMOTE_ADDR'=>'192.0.2.10'],null,hash('sha256',$realToken))===null,'Webhook peer treated as visitor');
$_SERVER['REMOTE_ADDR']='192.0.2.10';$_COOKIE['wc_basket']=$realToken;
wc_activity_record($conn,$testId,'checkout_started');
$_SERVER['REMOTE_ADDR']='198.51.100.20';wc_activity_record($conn,$testId,'checkout_started');
$ipSummary=wc_cart_query($conn,'SELECT first_ip,last_ip FROM wc_basket_activity WHERE cart_id=?',[$testId])->fetch();
activityCheck($ipSummary===['first_ip'=>'192.0.2.10','last_ip'=>'198.51.100.20'],'First/last IP not retained');
unset($_COOKIE['wc_basket']);$sameNetworkCart=wc_current_cart($conn);$_SERVER['REMOTE_ADDR']='192.0.2.10';wc_activity_record($conn,(int)$sameNetworkCart['id'],'checkout_started');
$related=wc_activity_list($conn,['ip'=>'192.0.2.10','tests'=>'1']);
activityCheck($related['count']===2,'Same-network baskets or previous IP not searchable');
$_COOKIE['wc_basket']=$realToken;$_SERVER['REMOTE_ADDR']='203.0.113.55';
// The other basket's cookie cannot overwrite this basket's visitor IP.
wc_activity_record($conn,(int)$sameNetworkCart['id'],'payment_failed',['code'=>'test_decline']);
activityCheck(wc_cart_query($conn,'SELECT last_ip FROM wc_basket_activity WHERE cart_id=?',[$sameNetworkCart['id']])->fetchColumn()==='192.0.2.10','Unowned peer overwrote visitor IP');
activityCheck(wc_activity_list($conn,['ip'=>"' OR 1=1 --",'tests'=>'1'])['count']===0,'Unsafe IP filter accepted');
activityCheck(wc_activity_list($conn,['ip'=>'198.51.100.20','tests'=>'1'])['count']===1,'Exact IP filter failed');
unset($_SERVER['REMOTE_ADDR']);
// Pagination, escaped search values, tests excluded by default and paid precedence.
for($i=1000;$i<1025;$i++)wc_cart_query($conn,"INSERT INTO wc_basket_activity (cart_id,first_at,last_at,last_event,products,snapshot_json,is_test) VALUES (?,UTC_TIMESTAMP(),UTC_TIMESTAMP(),'item_added','Needle','[]',0)",[$i]);
$list=wc_activity_list($conn,['products'=>'Needle','sort'=>'buyer;DROP TABLE products']);activityCheck($list['count']===25&&count($list['rows'])===20&&$list['sort']==='last','Filtering/pagination/sort allowlist failed');
activityCheck(count(wc_activity_list($conn,['products'=>'Needle','page'=>'2'])['rows'])===5,'Second page incorrect');
activityCheck(wc_activity_list($conn,['buyer'=>"' OR 1=1 --"])['count']===0,'Unsafe filter SQL');
wc_cart_query($conn,'UPDATE wc_basket_activity SET is_test=1 WHERE cart_id=1000');activityCheck(wc_activity_list($conn,['products'=>'Needle'])['count']===24,'Admin tests not excluded');
activityCheck(wc_activity_list($conn,['products'=>'Needle','tests'=>'1'])['count']===25,'Admin test filter failed');
activityCheck(wc_activity_list($conn,['last'=>'bad'])['count']===0,'Invalid local day filter accepted');
$bounds=wc_local_day_bounds('25/10/2026');activityCheck(strtotime($bounds[1].' UTC')-strtotime($bounds[0].' UTC')===90000,'DST day bounds incorrect');
wc_cart_query($conn,"UPDATE wc_basket_activity SET last_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 91 DAY) WHERE cart_id=1001");
wc_cart_query($conn,"UPDATE wc_basket_events SET created_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 91 DAY) WHERE cart_id=?",[$testId]);
activityCheck(wc_activity_purge($conn)>0,'Retention cleanup failed');activityCheck(!wc_cart_query($conn,'SELECT 1 FROM wc_basket_activity WHERE cart_id=1001')->fetchColumn(),'Old contact summary retained');
// Render only the isolated view: no authenticated CMS identity is created.
$log=$list;$log['rows'][0]['buyer_name']='<script>unsafe-marker</script>';
$detail=$log['rows'][0];$detail['buyer_name']='<script>unsafe-marker</script>';
$events=[['event_code'=>'item_removed','source'=>'server','created_at'=>'2026-12-18 12:00:00','details_json'=>wc_json(['item'=>['product_name'=>'<img src=x onerror=unsafe-marker>','quantity'=>2,'unit_pence'=>100,'fulfilment'=>'collection','delivery_date'=>'2026-12-21','postcode'=>''],'items'=>[]])]];
$attempts=[];$eventPage=1;$eventPages=1;$today=['baskets'=>1,'checkouts'=>1,'paid'=>0,'errors'=>1];
$link=static fn(array $changes)=>'?'.http_build_query($changes);
ob_start();require dirname(__DIR__).'/includes/cms-basket-activity.php';$html=ob_get_clean();
activityCheck(!str_contains($html,'<script>unsafe-marker')&&!str_contains($html,'<img src=x'),'Unescaped contact/item metadata in CMS');
activityCheck(substr_count($html,'data-cms-select="all"')===2&&substr_count($html,'data-select-row')===20,'Selection controls/pagination absent');
file_put_contents('/tmp/bfd-basket-activity-preview.html','<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="/assets/vendor/bootstrap/5.3.9/bootstrap.min.css"><link rel="stylesheet" href="/css/wccms.css"></head><body><main class="p-3">'.$html.'</main><script src="/js/wccms.js"></script></body></html>');
// A missing diagnostics table must not prevent the caller committing its work.
$conn->exec('DROP TEMPORARY TABLE wc_basket_events');
// Shadow the real table with an intentionally incompatible temporary table.
$conn->exec('CREATE TEMPORARY TABLE wc_basket_events (unavailable INT)');
$conn->beginTransaction();activityCheck(!wc_activity_record($conn,$testId,'checkout_started'),'Broken logger reported success');activityCheck($conn->inTransaction(),'Broken logger aborted outer transaction');$conn->commit();
echo "PASS immediate contact capture/dedupe, allowlisted diagnostics, cookie isolation, retained removed items, transaction rollback/failure isolation, verified payment dedupe, filters/sorting/pagination/tests, DST and 90-day retention (temporary tables; mocked Stripe).\n";
