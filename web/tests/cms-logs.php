<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require dirname(__DIR__,2).'/private/commerce/logs.php';
function logsCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
foreach(['wc_audit_log','wc_mail_outbox','wc_admin_users','wc_admin_roles'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
 $schema=implode("\n",array_filter(explode("\n",$schema),static fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
 $schema=preg_replace('/,\n\)/',"\n)",$schema);
 $conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
wc_cart_query($conn,'INSERT INTO wc_admin_roles (code,label,level,permissions_json) VALUES (?,?,?,?),(?,?,?,?)',['owner','Owner',100,'["settings.manage"]','viewer','Viewer',20,'["orders.view"]']);
wc_cart_query($conn,'INSERT INTO wc_admin_users (id,email,role_code) VALUES (?,?,?),(?,?,?)',[1,'owner@example.invalid','owner',2,'viewer@example.invalid','viewer']);
logsCheck(wc_admin_can($conn,1,'settings.manage')&&!wc_admin_can($conn,2,'settings.manage'),'Log permission isolation');
for($i=1;$i<=25;$i++){
 $date=match($i){1=>'2026-03-29 00:00:00',2=>'2026-03-29 22:59:59',3=>'2026-03-29 23:00:00',default=>'2026-07-15 12:30:00'};
 wc_cart_query($conn,'INSERT INTO wc_audit_log (id,actor_id,action,target_type,target_id,details_json,created_at) VALUES (?,?,?,?,?,?,?)',[$i,$i===25?null:1,'product.updated','product',(string)$i,wc_json(['fields'=>['name','price'],'reason'=>'<script>hostile</script>','token'=>'AUDIT_TOKEN_PRIVATE','before'=>['password'=>'PRIVATE_PASSWORD']]),$date]);
 $payload=['subject'=>$i===25?'Flowers <img src=x onerror=alert(1)>':'Receipt '.$i,'to'=>[['email'=>'buyer'.$i.'@example.invalid','name'=>'Buyer']],'cc'=>[['email'=>'owner@example.invalid']],'bcc'=>[['email'=>'copy@example.invalid']],'reply_to'=>[['email'=>'reply@example.invalid']],'text'=>'AUTH_SECRET_SHOULD_NEVER_RENDER','html'=>'<a href="?token=AUTH_SECRET_SHOULD_NEVER_RENDER">Sign In</a>','attachments'=>[['base64'=>'PRIVATE_ATTACHMENT']]];
 wc_cart_query($conn,'INSERT INTO wc_mail_outbox (id,dedupe_key,category,payload_json,status,attempts,created_at,sent_at) VALUES (?,?,?,?,?,?,?,?)',[$i,'log-fixture-'.$i,'receipt',wc_json($payload),'sent',1,'2026-07-15 11:00:00','2026-07-15 12:30:00']);
}
foreach(['failed','pending','sending'] as $offset=>$status)wc_cart_query($conn,'INSERT INTO wc_mail_outbox (id,dedupe_key,category,payload_json,status,last_error) VALUES (?,?,?,?,?,?)',[26+$offset,'status-'.$status,'admin_auth',$offset===0?'invalid-json':wc_json($payload),$status,'RuntimeException']);
$log=wc_logs_list($conn,'actions',[]);logsCheck($log['count']===25&&count($log['rows'])===20&&$log['pages']===2,'Action pagination');
$second=wc_logs_list($conn,'actions',['page'=>'2']);logsCheck(count($second['rows'])===5,'Second action page');
logsCheck(wc_logs_list($conn,'actions',['page'=>'999'])['page']===2,'Page clamp');
logsCheck(wc_logs_list($conn,'actions',['date'=>'29/03/2026'])['count']===2,'London DST local-day filtering');
logsCheck(wc_logs_list($conn,'actions',['date'=>'31/02/2026'])['count']===0,'Invalid date broadens results');
logsCheck(wc_logs_list($conn,'actions',['actor'=>'System'])['count']===1,'System actor filter');
logsCheck(wc_logs_list($conn,'actions',['action'=>"' OR 1=1 -- "])['count']===0,'SQL injection filter');
$ascending=wc_logs_list($conn,'actions',['sort'=>'id','direction'=>'asc']);logsCheck((int)$ascending['rows'][0]['id']===1,'Ascending action sort');
$injected=wc_logs_list($conn,'actions',['sort'=>'(SELECT SLEEP(9))','direction'=>'DESC;DROP TABLE wc_audit_log']);logsCheck($injected['sort']==='date'&&$injected['direction']==='desc','Unsafe sort accepted');
$emails=wc_logs_list($conn,'emails',[]);logsCheck($emails['count']===25&&count($emails['rows'])===20&&$emails['filters']['status']==='sent','Default sent log');
logsCheck(wc_logs_list($conn,'emails',['status'=>''])['count']===28,'All email statuses');
logsCheck(wc_logs_list($conn,'emails',['status'=>'failed'])['count']===1,'Failure visibility / invalid JSON handling');
logsCheck(wc_logs_list($conn,'emails',['recipient'=>'buyer1@example.invalid'])['count']===1,'Recipient filtering');
logsCheck(wc_logs_list($conn,'emails',['sent'=>'15/07/2026'])['count']===25,'Sent-date filter');
logsCheck(wc_logs_list($conn,'emails',['attempts'=>'1'])['count']===25,'Attempt count filter');
logsCheck(wc_logs_list($conn,'emails',['status'=>'bad'])['count']===0,'Unknown status broadens results');
$detail=wc_logs_detail($conn,'emails',25);
logsCheck($detail&&!array_key_exists('payload_json',$detail)&&!array_key_exists('dedupe_key',$detail),'Sensitive mail payload selected');
logsCheck(!str_contains(wc_json($detail),'AUTH_SECRET_SHOULD_NEVER_RENDER'),'Mail body/token leaked into query result');
logsCheck(wc_logs_addresses($detail['bcc_json'])==='copy@example.invalid','Requested BCC details');
logsCheck(wc_logs_detail($conn,'emails',999)===null,'Missing entry lookup');
$action=wc_logs_detail($conn,'actions',25);
$allowed=wc_logs_action_details($action['details_json']);logsCheck(!str_contains(wc_json($allowed),'AUDIT_TOKEN_PRIVATE')&&!str_contains(wc_json($allowed),'PRIVATE_PASSWORD'),'Unknown sensitive audit details exposed');
$logKind='emails';$log=$emails;
ob_start();require dirname(__DIR__).'/includes/cms-logs-table.php';$html=ob_get_clean();
logsCheck(!str_contains($html,'<img src=x')&&str_contains($html,'&lt;img src=x'),'Log escaping failed');
logsCheck(!str_contains($html,'AUTH_SECRET_SHOULD_NEVER_RENDER')&&!str_contains($html,'PRIVATE_ATTACHMENT'),'Mail body/attachment rendered');
logsCheck(str_contains($html,'15th Jul 2026 13:30'),'London timestamp format');
logsCheck(substr_count($html,'data-cms-select="all"')===2&&substr_count($html,'data-cms-select="none"')===2,'Selection controls missing');
logsCheck(substr_count($html,'data-select-row')===20,'20-row table page');
logsCheck(str_contains($html,'aria-label="View Log Entry')&&str_contains($html,'<th class="cms-actions-cell">Actions</th>'),'Accessible row action');
$logKind='actions';$log=wc_logs_list($conn,'actions',[]);$detail=$action;
ob_start();require dirname(__DIR__).'/includes/cms-logs-table.php';$auditHtml=ob_get_clean();
logsCheck(!str_contains($auditHtml,'<script>hostile')&&str_contains($auditHtml,'&lt;script&gt;'),'Audit detail escaping');
logsCheck(!str_contains($auditHtml,'AUDIT_TOKEN_PRIVATE')&&!str_contains($auditHtml,'PRIVATE_PASSWORD'),'Raw audit details rendered');
if(($argv[1]??'')==='--preview'){
 $base=dirname(__DIR__);
 $preview='<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="file://'.$base.'/assets/vendor/bootstrap/5.3.9/bootstrap.min.css"><link rel="stylesheet" href="file://'.$base.'/css/wccms.css"></head><body><main class="p-4"><h1>Email Log</h1>'.$html.'</main><script src="file://'.$base.'/js/wccms.js"></script></body></html>';
 file_put_contents('/tmp/bfd-cms-email-log-preview.html',$preview);
}
echo "PASS read-only CMS action/email logs: permissions, filters/sorts, 20-row pagination, London DST, metadata-only queries, token/body exclusion and escaped accessible tables (temporary tables; no emails sent).\n";
