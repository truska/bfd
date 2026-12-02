<?php
require_once dirname(__DIR__).'/branding.php';
require_once __DIR__.'/vendor/phpmailer/src/Exception.php';
require_once __DIR__.'/vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__.'/vendor/phpmailer/src/SMTP.php';
function wc_mail_config(): array { return require __DIR__.'/config.php'; }
function wc_mail_escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function wc_mail_header(string $value, int $limit=250): string {
    if(preg_match('/[\r\n\x00]/',$value)||mb_strlen($value)>$limit)throw new InvalidArgumentException('Invalid email header.');
    return $value;
}
function wc_mail_addresses(array $addresses): array {
    $result=[];
    foreach($addresses as $address){
        if(is_string($address))$address=['email'=>$address,'name'=>''];
        if(!is_array($address)||!is_string($address['email']??null)||!is_string($address['name']??''))throw new InvalidArgumentException('Invalid email recipient.');
        $email=wc_mail_header(trim($address['email']));$name=wc_mail_header($address['name']??'');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Invalid email address.');
        $result[strtolower($email)]=['email'=>$email,'name'=>$name];
    }
    return array_values($result);
}
function wc_mail_payload(array $message): array {
    $payload=[];
    foreach(['to','cc','bcc','reply_to'] as $key)$payload[$key]=wc_mail_addresses($message[$key]??[]);
    if(!$payload['to'])throw new InvalidArgumentException('An email recipient is required.');
    $payload['subject']=wc_mail_header($message['subject']??'');
    $payload['text']=$message['text']??'';$payload['html']=$message['html']??'';
    if(!is_string($payload['text'])||!is_string($payload['html'])||($payload['text']===''&&$payload['html']===''))throw new InvalidArgumentException('An email body is required.');
    if(strlen($payload['text'])+strlen($payload['html'])>1048576)throw new InvalidArgumentException('Email body is too large.');
    if($payload['text']==='')$payload['text']=html_entity_decode(strip_tags(str_replace(['</p>','<br>','<br/>','<br />'],"\n",$payload['html'])),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $payload['attachments']=[];$size=0;
    foreach($message['attachments']??[] as $attachment){
        $name=wc_mail_header($attachment['name']??'attachment',180);
        if(basename($name)!==$name||str_contains($name,'\\'))throw new InvalidArgumentException('Invalid attachment name.');
        if(isset($attachment['path'])){
            $path=realpath($attachment['path']);$allowed=realpath(__DIR__.'/attachments');
            if(!$path||!$allowed||!str_starts_with($path,$allowed.DIRECTORY_SEPARATOR)||!is_file($path)||!is_readable($path))throw new InvalidArgumentException('Attachment path is not allowed.');
            if(filesize($path)>10485760)throw new InvalidArgumentException('Attachment is too large.');
            $data=file_get_contents($path);
        }else{$data=$attachment['data']??null;}
        if(!is_string($data))throw new InvalidArgumentException('Attachment content is required.');
        $size+=strlen($data);if($size>10485760||count($payload['attachments'])>=10)throw new InvalidArgumentException('Attachments exceed the email limit.');
        $type=$attachment['type']??'application/octet-stream';
        if(!is_string($type)||!preg_match('~^[a-z0-9.+-]+/[a-z0-9.+-]+$~iD',$type))throw new InvalidArgumentException('Invalid attachment content type.');
        $payload['attachments'][]=['name'=>$name,'type'=>$type,'base64'=>base64_encode($data)];
    }
    return $payload;
}
function wc_mail_enqueue(PDO $db,array $message,string $dedupeKey,string $category='general',?string $actorHash=null): int {
    if($dedupeKey===''||strlen($dedupeKey)>190||!preg_match('/^[a-z0-9_-]{1,40}$/D',$category))throw new InvalidArgumentException('Invalid email queue key.');
    $payload=wc_mail_payload($message);
    $statement=$db->prepare('INSERT INTO wc_mail_outbox (dedupe_key,category,actor_hash,payload_json) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
    $statement->execute([$dedupeKey,$category,$actorHash,json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
    return (int)$db->lastInsertId();
}
function wc_mail_build(array $payload,array $config): \PHPMailer\PHPMailer\PHPMailer {
    $mail=new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet='UTF-8';$mail->Encoding='quoted-printable';$mail->Timeout=15;$mail->Timelimit=20;
    $mail->setFrom(wc_mail_header($config['from_email']),wc_mail_header($config['from_name']));
    // Development safety is applied at the final transport boundary, to ALL messages.
    // Never allow a message, form or queued payload to override this recipient policy.
    $policy=require __DIR__.'/policy.php';
    if($policy['development']){
        $mail->addAddress($policy['recipient']);$mail->addReplyTo($policy['recipient']);
    }else{
        foreach(['to'=>'addAddress','cc'=>'addCC','bcc'=>'addBCC','reply_to'=>'addReplyTo'] as $key=>$method){
            foreach($payload[$key] as $address)$mail->$method($address['email'],$address['name']);
        }
    }
    $mail->Subject=($policy['development']?'[DEVELOPMENT] ':'').$payload['subject'];
    $mail->isHTML($payload['html']!=='');
    $mail->Body=$payload['html']!==''?$payload['html']:$payload['text'];
    if($payload['html']!=='')$mail->AltBody=$payload['text'];
    foreach($payload['attachments'] as $attachment){
        $data=base64_decode($attachment['base64'],true);if($data===false)throw new RuntimeException('Invalid stored attachment.');
        $mail->addStringAttachment($data,$attachment['name'],'base64',$attachment['type']);
    }
    if($config['transport']==='smtp'){
        $mail->isSMTP();$smtp=$config['smtp'];
        if(!is_string($smtp['host'])||!preg_match('/^[a-z0-9.-]+$/iD',$smtp['host']))throw new RuntimeException('SMTP host is not configured.');
        if(!in_array($smtp['encryption'],['tls','ssl'],true))throw new RuntimeException('SMTP encryption is required.');
        $mail->Host=$smtp['host'];$mail->Port=(int)$smtp['port'];$mail->SMTPSecure=$smtp['encryption'];
        $mail->SMTPAuth=$smtp['username']!=='';$mail->Username=$smtp['username'];
        if($mail->SMTPAuth){
            $secretPath=realpath($smtp['password_file']);$privateRoot=realpath(dirname(__DIR__));
            if(!$secretPath||!str_starts_with($secretPath,$privateRoot.DIRECTORY_SEPARATOR)||!is_readable($secretPath))throw new RuntimeException('SMTP password file is unavailable.');
            $mail->Password=rtrim(file_get_contents($secretPath),"\r\n");
        }
    }elseif($config['transport']==='sendmail'){
        if($config['sendmail_path']!=='/usr/sbin/sendmail')throw new RuntimeException('Mail transport path is not allowed.');
        $mail->isSendmail();$mail->Sendmail='/usr/sbin/sendmail';
    }else{throw new RuntimeException('Mail transport is not configured.');}
    return $mail;
}
function wc_mail_flush(PDO $db,int $limit=5,?int $onlyId=null,?callable $testTransport=null): int {
    if($db->inTransaction())throw new LogicException('Do not send email inside a database transaction.');
    if(defined('WC_MAIL_TEST_MODE')&&WC_MAIL_TEST_MODE&&$testTransport===null)return 0;
    if($testTransport!==null&&PHP_SAPI!=='cli')throw new LogicException('Test transport is CLI-only.');
    $config=wc_mail_config();
    if(!$testTransport&&($config['transport']===''||$config['from_email']===''))return 0;
    $sent=0;
    for($i=0;$i<max(0,min(50,$limit));$i++){
        $db->beginTransaction();
        try{
            $sql="SELECT * FROM wc_mail_outbox WHERE ((status='pending' AND available_at<=UTC_TIMESTAMP()) OR (status='sending' AND lease_until<UTC_TIMESTAMP()))";
            $params=[];if($onlyId!==null){$sql.=' AND id=?';$params[]=$onlyId;}
            $statement=$db->prepare($sql.' ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED');$statement->execute($params);$job=$statement->fetch(PDO::FETCH_ASSOC);
            if(!$job){$db->commit();break;}
            $db->prepare("UPDATE wc_mail_outbox SET status='sending',attempts=attempts+1,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) WHERE id=?")->execute([$job['id']]);$db->commit();
        }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        try{
            $payload=json_decode($job['payload_json'],true,512,JSON_THROW_ON_ERROR);
            if($testTransport){$testTransport($payload,$job);}else{
                $mail=wc_mail_build($payload,$config);$mail->MessageID='<'.hash('sha256',$job['dedupe_key']).'@dev-bfd.witecanvas.com>';$mail->send();
            }
            $db->prepare("UPDATE wc_mail_outbox SET status='sent',sent_at=UTC_TIMESTAMP(),lease_until=NULL,last_error=NULL WHERE id=?")->execute([$job['id']]);$sent++;
        }catch(Throwable $error){
            $attempt=(int)$job['attempts']+1;$delay=min(3600,60*(2**min(6,$attempt-1)));
            $db->prepare("UPDATE wc_mail_outbox SET status=?,lease_until=NULL,last_error=?,available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL ".$delay." SECOND) WHERE id=?")->execute([$attempt>=8?'failed':'pending',substr(get_class($error),0,100),$job['id']]);
            error_log('Email delivery failed for queue job '.(int)$job['id'].' ('.get_class($error).').');
        }
    }
    return $sent;
}
function wc_mail_try_flush(PDO $db,?int $onlyId=null): void {
    try{wc_mail_flush($db,3,$onlyId);}catch(Throwable $error){error_log('Email queue processing deferred ('.get_class($error).').');}
}
function wc_mail_site(PDO $db): array {
    $rows=$db->query("SELECT name,value FROM preferences WHERE name IN ('prefCompanyName','prefEmail')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $config=wc_mail_config();return ['name'=>$rows['prefCompanyName']??'Flowers by Reids','owner'=>$config['owner_email']?:($rows['prefEmail']??'')];
}
function wc_mail_layout(string $title,string $body,string $site): string {
    $e='wc_mail_escape';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>@media only screen and (max-width:520px){.receipt-column{display:block!important;width:auto!important;padding:14px!important}}</style></head><body style="margin:0;background:#f5f3f4;color:#35323a;font:16px Arial,sans-serif"><div style="max-width:640px;margin:24px auto;background:#fff;padding:28px"><p style="font-size:24px;color:#77506d">'.wc_brand_text_html($e($site)).'</p><h1 style="font-size:22px">'.wc_brand_text_html($e($title)).'</h1>'.$body.'<hr><p style="font-size:12px;color:#666">'.wc_brand_text_html($e($site)).'</p></div></body></html>';
}
require_once __DIR__.'/receipts.php';

require_once __DIR__.'/contact.php';

/** Convenience API for future front-end forms, CMS actions and account emails. */
function wc_mail_send(PDO $db,array $message,string $dedupeKey,string $category='general'): int {
    $id=wc_mail_enqueue($db,$message,$dedupeKey,$category);
    if(!$db->inTransaction())wc_mail_try_flush($db,$id);
    return $id;
}

/** Safety adapter for historical scripts; sender headers never control transport. */
function wc_mail_legacy(PDO $db,string $to,string $subject,string $body,string|array $headers=''): bool {
    try{
        $parse=static function(string $list):array{
            wc_mail_header($list,2000);
            return array_map(static fn($row)=>['email'=>$row['address'],'name'=>$row['name']],\PHPMailer\PHPMailer\PHPMailer::parseAddresses($list,false,'UTF-8'));
        };
        $message=['to'=>$parse($to),'subject'=>$subject,'text'=>'','html'=>''];
        $headerText=is_array($headers)?implode("\r\n",$headers):$headers;
        foreach(preg_split('/\r?\n/',$headerText) as $header){
            if(!str_contains($header,':'))continue;
            [$name,$value]=explode(':',$header,2);$key=['cc'=>'cc','bcc'=>'bcc','reply-to'=>'reply_to'][strtolower(trim($name))]??null;
            if($key)$message[$key]=$parse(trim($value));
        }
        $message[preg_match('~content-type:\s*text/html~i',$headerText)?'html':'text']=$body;
        wc_mail_send($db,$message,'legacy:'.bin2hex(random_bytes(24)),'legacy');return true;
    }catch(Throwable $error){error_log('Historical email rejected ('.get_class($error).').');return false;}
}
