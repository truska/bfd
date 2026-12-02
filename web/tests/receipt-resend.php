<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/mail/bootstrap.php';
foreach(['wc_mail_outbox','wc_audit_log'] as $table){$schema=$conn->query('SHOW CREATE TABLE '.$table)->fetch(PDO::FETCH_NUM)[1];$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));}
$order=$conn->query("SELECT id,public_id FROM wc_orders WHERE status='paid' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$actor=$conn->query("SELECT id FROM wc_admin_users WHERE active=1 AND role_code='owner' LIMIT 1")->fetchColumn();
if(!$order||!$actor)throw new RuntimeException('A paid test order and owner are required.');
$key=bin2hex(random_bytes(16));$first=wc_mail_resend_receipt($conn,(int)$order['id'],(int)$actor,$key);
if(wc_mail_resend_receipt($conn,(int)$order['id'],(int)$actor,$key)!==$first)throw new RuntimeException('Duplicate resend request was not deduped');
$second=wc_mail_resend_receipt($conn,(int)$order['id'],(int)$actor,bin2hex(random_bytes(16)));
if($second===$first)throw new RuntimeException('New resend request suppressed');
if((int)$conn->query("SELECT COUNT(*) FROM wc_audit_log WHERE action='order.receipt_resent'")->fetchColumn()!==2)throw new RuntimeException('Audit entries missing or duplicated');
$auto=wc_mail_order_receipt($conn,(int)$order['id']);if(wc_mail_order_receipt($conn,(int)$order['id'])!==$auto)throw new RuntimeException('Automatic dedupe broken');
if((int)$conn->query('SELECT COUNT(*) FROM wc_mail_outbox')->fetchColumn()!==3)throw new RuntimeException('Unexpected queued emails');
try{wc_mail_resend_receipt($conn,PHP_INT_MAX,(int)$actor,bin2hex(random_bytes(16)));throw new RuntimeException('Missing order accepted');}catch(InvalidArgumentException $expected){}
$payload=json_decode(wc_cart_query($conn,'SELECT payload_json FROM wc_mail_outbox WHERE id=?',[$first])->fetchColumn(),true);
if(!str_contains($payload['html'],'Payment Summary')||!str_contains($payload['html'],'View Your Receipt'))throw new RuntimeException('Resend did not use latest receipt');
$mail=wc_mail_build($payload,wc_mail_config());$addresses=$mail->getToAddresses();if(count($addresses)!==1||$addresses[0][0]!=='bfd@truska.com'||$mail->getCcAddresses()||$mail->getBccAddresses())throw new RuntimeException('Development routing escaped');
echo "PASS deliberate receipt resends, repeat-click dedupe, audit, automatic receipt dedupe, latest layout and development routing; temporary tables only, no emails sent.\n";
