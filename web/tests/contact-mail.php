<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require_once dirname(__DIR__,2).'/private/dbcon.php';
foreach(['wc_mail_outbox','contactforms'] as $table){$schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));}
$input=['realname'=>"Test O'Brien",'email'=>'contact@example.invalid','tele'=>'02890000000','location'=>'BT1 1AA','message'=>"Message <script>test</script>\n£10",'sourcepage'=>'contact-flowers-by-reids','gdpr'=>'No'];
$id=wc_mail_contact($conn,$input,'test-contact-1','192.0.2.1');$again=wc_mail_contact($conn,$input,'test-contact-1','192.0.2.1');
if($id!==$again||(int)$conn->query('SELECT COUNT(*) FROM contactforms')->fetchColumn()!==1)throw new RuntimeException('Contact duplicate not prevented');
$payload=json_decode($conn->query('SELECT payload_json FROM wc_mail_outbox')->fetchColumn(),true);
if(str_contains($payload['html'],'<script>')||!str_contains($payload['text'],'<script>')||$payload['reply_to'][0]['email']!==$input['email'])throw new RuntimeException('Contact text/HTML or reply metadata invalid');
for($i=2;$i<=5;$i++)wc_mail_contact($conn,$input,'test-contact-'.$i,'192.0.2.1');
try{wc_mail_contact($conn,$input,'test-contact-6','192.0.2.1');throw new LogicException('Rate limit not enforced');}catch(InvalidArgumentException $error){}
try{wc_mail_contact($conn,array_replace($input,['email'=>'bad']), 'invalid','192.0.2.2');throw new LogicException('Invalid email accepted');}catch(InvalidArgumentException $error){}
echo "PASS contact storage, text/HTML escaping, reply metadata, duplicate prevention, validation and rate limiting\n";
