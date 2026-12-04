<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);ini_set('session.save_path',sys_get_temp_dir());
require_once getenv('WC_TEST_BOOTSTRAP')?:dirname(__DIR__,2).'/private/commerce/bootstrap.php';
if(!function_exists('wc_order_deliveries'))require dirname(__DIR__,2).'/private/commerce/fulfilment.php';
require_once dirname(__DIR__,2).'/private/commerce/delivery-note-view.php';
function jobCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function jobReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new LogicException('Invalid job operation accepted');}
foreach(['wc_orders','wc_order_checkout_history','wc_sales_orders','wc_order_items','wc_admin_users','wc_admin_roles','wc_audit_log'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
 $schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
 $schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
$schema=require dirname(__DIR__,2).'/private/commerce/fulfilment-schema.php';
$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!str_contains($line,'CONSTRAINT')));
$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE',$schema));
wc_cart_query($conn,"INSERT INTO wc_admin_roles (code,label,level,permissions_json) VALUES ('owner','Owner',100,'[\"orders.view\",\"orders.process\"]'),('viewer','Viewer',20,'[\"orders.view\"]')");
wc_cart_query($conn,"INSERT INTO wc_admin_users (id,email,role_code,active) VALUES (1,'jobs@example.invalid','owner',1),(2,'viewer@example.invalid','viewer',1),(3,'inactive@example.invalid','owner',0)");
$groups=[];
foreach(['Ground Floor','Flat 2','Collection'] as $i=>$property){
 $groups[]=['key'=>hash('sha256','delivery-'.$i),'method'=>$i===2?'collection':'delivery','date'=>'2026-12-'.(20+$i),'address'=>$i===2?null:['address1'=>$property,'address2'=>'10 Test Road','address3'=>'','town'=>'Belfast','postcode'=>'BT1 1AA'],'recipients'=>['Recipient '.($i+1)],'instructions'=>'Shared notes '.($i+1),'shipping_pence'=>$i===2?0:499];
}
$details=['method'=>'delivery','billing_address1'=>'Buyer Address','billing_town'=>'London','billing_postcode'=>'SW1A 1AA','billing_country'=>'GB','deliveries'=>$groups];
$public=bin2hex(random_bytes(16));wc_cart_query($conn,"INSERT INTO wc_orders (id,public_id,cart_id,cart_version,status,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence,created_at) VALUES (1,?,1,1,'paid','gbp','buyer@example.invalid','Buyer <script>','00000000000',?,12000,998,12998,'2026-07-15 12:30:00')",[$public,wc_json($details)]);
foreach([0,0,1,2] as $i=>$groupIndex){
 $snapshot=['key'=>$groups[$groupIndex]['key'],'recipient_name'=>'Line Recipient '.($i+1),'line_instructions'=>'Line instructions '.($i+1)];
 $attributes=[['name'=>'Size','value'=>'Large','message'=>'Card <message> '.($i+1)."\nWith love"]];
 wc_cart_query($conn,"INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json,delivery_json) VALUES (1,1,?,2,1500,?,?,?,?)",['Product '.($i+1),$groups[$groupIndex]['address']['postcode']??'',$groups[$groupIndex]['date'],wc_json($attributes),wc_json($snapshot)]);
}
$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=1')->fetch(PDO::FETCH_ASSOC);
$items=wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=1 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$notes=wc_order_deliveries($order,$items);jobCheck(count($notes)===3&&count($notes[0]['items'])===2,'Grouping changed / combined separate flats');
jobCheck(wc_fulfilment_ready($conn),'Temporary job schema unavailable');
jobCheck(wc_order_jobs($conn,1)===[],'Read created jobs');
$aggregate=fn()=>wc_cart_query($conn,'SELECT '.wc_order_job_status_sql().' FROM wc_orders o WHERE o.id=1')->fetchColumn();
jobCheck($aggregate()==='not_started','New order not Not Started');
ob_start();wc_delivery_note($order,$notes[0]);$html=ob_get_clean();
jobCheck(str_contains($html,'Product 1')&&str_contains($html,'Product 2')&&!str_contains($html,'Product 3')&&!str_contains($html,'Product 4'),'Note leaked items between jobs');
jobCheck(str_contains($html,'Buyer &lt;script&gt;')&&!str_contains($html,'Buyer <script>')&&str_contains($html,'Card &lt;message&gt;'),'Unescaped note content');
jobCheck(str_contains($html,'Line instructions 1')&&str_contains($html,'Line instructions 2')&&str_contains($html,'Shared notes 1'),'Instructions lost');
jobCheck(!str_contains($html,'£')&&!str_contains($html,'12998')&&!str_contains($html,'1500'),'Prices leaked onto note');
jobCheck(str_contains($html,'15th Jul 2026 13:30')&&str_contains($html,'20th Dec 2026'),'Date formatting / UK timezone wrong');
jobCheck(wc_order_jobs($conn,1)===[],'Preview mutated jobs');
$key=$notes[0]['key'];
jobReject(fn()=>wc_job_change($conn,2,1,$key,'confirm_printed',0));jobReject(fn()=>wc_job_change($conn,3,1,$key,'confirm_printed',0));
jobReject(fn()=>wc_job_change($conn,1,1,hash('sha256','another-order'),'start',0));
jobReject(fn()=>wc_job_change($conn,1,1,$key,'complete',0));jobReject(fn()=>wc_job_change($conn,1,1,$key,'not_started',0));
jobCheck(wc_order_jobs($conn,1)===[],'Rejected operation created job');
wc_job_change($conn,1,1,$key,'confirm_printed',0);$jobs=wc_order_jobs($conn,1);
jobCheck(count($jobs)===1&&$jobs[$key]['status']==='in_progress'&&(int)$jobs[$key]['print_count']===1,'Print confirmation did not start exactly one job');
jobCheck($jobs[$key]['first_printed_at']!==null&&$aggregate()==='in_progress','Print timestamp / aggregate wrong');
jobReject(fn()=>wc_job_change($conn,1,1,$key,'complete',0));
wc_job_change($conn,1,1,$key,'complete',(int)$jobs[$key]['version']);$jobs=wc_order_jobs($conn,1);$completed=$jobs[$key]['completed_at'];
jobCheck($jobs[$key]['status']==='completed'&&$aggregate()==='in_progress','Partial completion completed entire order');
wc_job_change($conn,1,1,$key,'confirm_printed',(int)$jobs[$key]['version']);$jobs=wc_order_jobs($conn,1);
jobCheck($jobs[$key]['status']==='completed'&&$jobs[$key]['completed_at']===$completed&&(int)$jobs[$key]['print_count']===2,'Reprinting regressed completed job');
foreach(array_slice($notes,1) as $note){wc_job_change($conn,1,1,$note['key'],'start',0);$job=wc_order_jobs($conn,1)[$note['key']];wc_job_change($conn,1,1,$note['key'],'complete',(int)$job['version']);}
jobCheck($aggregate()==='completed','All job completion not aggregated');
jobCheck(wc_cart_query($conn,'SELECT status FROM wc_orders WHERE id=1')->fetchColumn()==='paid','Job status changed payment status');
jobCheck((int)$conn->query('SELECT COUNT(*) FROM wc_audit_log')->fetchColumn()===7,'Audit history incomplete or duplicate writes');
wc_cart_query($conn,"UPDATE wc_orders SET status='pending' WHERE id=1");jobReject(fn()=>wc_job_change($conn,1,1,$key,'confirm_printed',(int)$jobs[$key]['version']));
wc_cart_query($conn,"UPDATE wc_orders SET status='refunded' WHERE id=1");jobReject(fn()=>wc_job_change($conn,1,1,$key,'confirm_printed',(int)$jobs[$key]['version']));
$legacy=$order;$legacy['delivery_json']=wc_json(['method'=>'delivery','address1'=>'Legacy Road','town'=>'Belfast','postcode'=>'BT1 1AA']);
$legacyNotes=wc_order_deliveries($legacy,$items);jobCheck(count($legacyNotes)===3,'Legacy delivery dates merged');
$bad=$items;$bad[0]['delivery_json']=wc_json(['key'=>hash('sha256','missing')]);
try{wc_order_deliveries($order,$bad);throw new LogicException('Unmatched item silently omitted');}catch(RuntimeException $e){}
if(($argv[1]??'')==='--preview'){
 $base=dirname(__DIR__);$render=function(array $printNotes,string $file)use($order,$base){ob_start();foreach($printNotes as $note)wc_delivery_note($order,$note);$body=ob_get_clean();file_put_contents($file,'<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="file://'.$base.'/css/delivery-notes.css"></head><body><main>'.$body.'</main></body></html>');};
 $render($notes,'/tmp/bfd-delivery-notes-preview.html');
 $render([$notes[0]],'/tmp/bfd-delivery-note-single-preview.html');
 $long=$notes[0];$long['items']=array_fill(0,16,$long['items'][0]);$render([$long],'/tmp/bfd-delivery-note-long-preview.html');
}
echo "PASS immutable per-delivery grouping, price-free escaped notes, London dates, read-only previews, permission/order isolation, optimistic locking, print confirmation, independent progress, reprints, audit and payment-status separation (temporary tables only).\n";
