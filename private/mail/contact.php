<?php
function wc_mail_contact(PDO $db,array $input,string $nonce,string $ip): int {
    $values=[];
    foreach(['realname'=>128,'email'=>64,'tele'=>16,'location'=>64,'message'=>10000,'sourcepage'=>64] as $key=>$max){
        $value=$input[$key]??'';
        if(!is_string($value)||mb_strlen($value)>$max)throw new InvalidArgumentException('Please check the length of your contact details.');
        $values[$key]=trim($value);
    }
    if($values['realname']===''||$values['tele']===''||$values['message']===''||!filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Your name, email, telephone and message are required.');
    wc_mail_header($values['realname']);
    $actorHash=hash('sha256','contact:'.$ip);
    $check=$db->prepare("SELECT COUNT(*) FROM wc_mail_outbox WHERE category='contact' AND actor_hash=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");$check->execute([$actorHash]);
    if((int)$check->fetchColumn()>=5)throw new InvalidArgumentException('Please wait a few minutes before sending another enquiry.');
    $site=wc_mail_site($db);if(!filter_var($site['owner'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Contact recipient is not configured.');
    $fields=['Name'=>$values['realname'],'Email'=>$values['email'],'Telephone'=>$values['tele'],'Location'=>$values['location'],'Message'=>$values['message'],'Mailing List'=>($input['gdpr']??'')==='Yes'?'Yes':'No','Source'=>$values['sourcepage'],'Received'=>wc_local_date(gmdate('Y-m-d H:i:s'))];
    $text='Website Enquiry — '.$site['name']."\n\n";$html='';
    foreach($fields as $label=>$value){$text.=$label.': '.$value."\n\n";$html.='<p><strong>'.wc_mail_escape($label).'</strong><br>'.nl2br(wc_mail_escape($value)).'</p>';}
    $db->beginTransaction();
    try{
        $existing=$db->prepare('SELECT id FROM wc_mail_outbox WHERE dedupe_key=?');$key='contact:'.$nonce;$existing->execute([$key]);$id=$existing->fetchColumn();
        if(!$id){
            $statement=$db->prepare('INSERT INTO contactforms (email,realname,tele,county,message,referred,gdpr,sourcepage,ip,url) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $statement->execute([$values['email'],$values['realname'],$values['tele'],$values['location'],$values['message'],'',$fields['Mailing List'],$values['sourcepage'],filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)?$ip:'IPv6','dev-bfd.witecanvas.com']);
            $id=wc_mail_enqueue($db,['to'=>[$site['owner']],'reply_to'=>[['email'=>$values['email'],'name'=>$values['realname']]],'subject'=>'Website Enquiry — '.$values['realname'],'text'=>$text,'html'=>wc_mail_layout('Website Enquiry',$html,$site['name'])],$key,'contact',$actorHash);
        }
        $db->commit();return (int)$id;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
