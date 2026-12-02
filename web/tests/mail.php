<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require_once dirname(__DIR__,2).'/private/dbcon.php';
function mailCheck(bool $value,string $message):void{if(!$value)throw new RuntimeException($message);}
function mailReject(callable $call):void{try{$call();}catch(InvalidArgumentException $error){return;}throw new RuntimeException('Unsafe email accepted.');}
$schema=$conn->query('SHOW CREATE TABLE wc_mail_outbox')->fetch(PDO::FETCH_NUM)[1];$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
$message=['to'=>[['email'=>'customer@example.invalid','name'=>'Customer']],'cc'=>['owner@example.invalid'],'bcc'=>['hidden@example.invalid'],'reply_to'=>['reply@example.invalid'],'subject'=>'Mail test £','text'=>"Plain text receipt\n£12.00",'html'=>'<p>HTML receipt £12.00</p>','attachments'=>[['data'=>"%PDF-1.4\nExample test attachment",'name'=>'receipt.pdf','type'=>'application/pdf']]];
$payload=wc_mail_payload($message);
$config=['transport'=>'sendmail','from_email'=>'sender@example.invalid','from_name'=>'Test Site','sendmail_path'=>'/usr/sbin/sendmail'];
$mail=wc_mail_build($payload,$config);
mailCheck(array_keys($mail->getAllRecipientAddresses())===['bfd@truska.com'],'Development envelope leaked intended recipients');
mailCheck($mail->getCcAddresses()===[]&&$mail->getBccAddresses()===[],'CC/BCC bypassed development lock');
mailCheck(array_column($mail->getReplyToAddresses(),0)===['bfd@truska.com'],'Development Reply-To leaked');
$mail->preSend();$mime=$mail->getSentMIMEMessage();
mailCheck(str_contains($mime,'multipart/mixed')&&str_contains($mime,'multipart/alternative'),'Missing HTML/text/attachment MIME structure');
mailCheck(str_contains($mime,'receipt.pdf')&&str_contains($mime,'application/pdf'),'Missing PDF attachment');
foreach(['customer@example.invalid','owner@example.invalid','hidden@example.invalid','reply@example.invalid'] as $address)mailCheck(!str_contains($mime,$address),'Intended recipient leaked into development MIME headers');
$plain=wc_mail_payload(['to'=>['someone@example.invalid'],'subject'=>'Text only','text'=>'Plain body']);$plainMail=wc_mail_build($plain,$config);$plainMail->preSend();mailCheck(str_contains($plainMail->getSentMIMEMessage(),'text/plain'),'Plain text email not supported');
mailReject(fn()=>wc_mail_payload(array_replace($message,['subject'=>"Subject\r\nBcc: bad@example.invalid"])));
mailReject(fn()=>wc_mail_payload(array_replace($message,['to'=>["bad@example.invalid\r\nBcc: bad@example.invalid"]])));
mailReject(fn()=>wc_mail_payload(array_replace($message,['attachments'=>[['path'=>dirname(__DIR__,2).'/private/database.php','name'=>'secret.txt']]])));
mailReject(fn()=>wc_mail_payload(array_replace($message,['attachments'=>[['data'=>'x','name'=>'../bad.pdf']]])));
$id=wc_mail_enqueue($conn,$message,'test-dedupe');$again=wc_mail_enqueue($conn,$message,'test-dedupe');mailCheck($id===$again,'Duplicate enqueue created a second email');
$calls=0;$transport=static function($payload,$job)use(&$calls){$calls++;if($calls===1)throw new RuntimeException('Simulated SMTP outage');};
mailCheck(wc_mail_flush($conn,1,$id,$transport)===0,'Failed message marked sent');
$job=$conn->query('SELECT * FROM wc_mail_outbox')->fetch();mailCheck($job['status']==='pending'&&(int)$job['attempts']===1,'Failure not retained for retry');
mailCheck(wc_mail_flush($conn,1,$id,$transport)===0&&$calls===1,'Retry ignored backoff');
$conn->exec('UPDATE wc_mail_outbox SET available_at=UTC_TIMESTAMP()');mailCheck(wc_mail_flush($conn,1,$id,$transport)===1,'Retry did not send');
mailCheck(wc_mail_flush($conn,1,$id,$transport)===0&&$calls===2,'Sent message delivered twice');
echo "PASS text/HTML MIME, PDF attachments, CC/BCC metadata, development recipient lock, header/path rejection, dedupe and delivery retries\n";
