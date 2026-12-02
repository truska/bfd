<?php
function wc_admin_email_request(PDO $db,string $email,string $purpose,string $ip): ?int {
    if(!in_array($purpose,['login','reset'],true))throw new InvalidArgumentException('Choose a sign-in method.');
    $email=strtolower(trim($email));if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Enter a valid email address.');
    $limits=[hash('sha256','cms-email:'.$email)=>5,hash('sha256','cms-email-ip:'.$ip)=>20];
    $db->beginTransaction();
    try{
        foreach($limits as $identity=>$limit){if((int)wc_cart_query($db,'SELECT COUNT(*) FROM wc_login_attempts WHERE identity_hash=? AND attempted_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)',[$identity])->fetchColumn()>=$limit)throw new InvalidArgumentException('Too many email requests. Please try again in 15 minutes.');wc_cart_query($db,'INSERT INTO wc_login_attempts (identity_hash) VALUES (?)',[$identity]);}
        $user=wc_cart_query($db,'SELECT id,email FROM wc_admin_users WHERE email=? AND active=1 AND password_hash IS NOT NULL FOR UPDATE',[$email])->fetch(PDO::FETCH_ASSOC);
        if(!$user){$db->commit();return null;}
        $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
        wc_cart_query($db,'UPDATE wc_admin_auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=? AND used_at IS NULL',[$user['id'],$purpose]);
        wc_cart_query($db,'INSERT INTO wc_admin_auth_tokens (user_id,purpose,token_hash,expires_at) VALUES (?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))',[$user['id'],$purpose,$hash]);
        $url=wc_url('/wccms/email-auth.php?purpose='.$purpose.'&token='.$token);$title=$purpose==='login'?'Sign in to wITeCanvas':'Reset your wITeCanvas password';
        $text=$title."\n\nOpen this private link to continue:\n".$url."\n\nThis single-use link expires in 15 minutes. If you did not request it, ignore this email. Do not forward this link.\n";
        $html='<p>'.wc_brand_text_html(wc_mail_escape($title)).'.</p><p><a href="'.wc_mail_escape($url).'" style="display:inline-block;padding:12px 18px;background:#77506d;color:#fff;text-decoration:none;border-radius:5px">'.($purpose==='login'?'Continue to Sign In':'Reset Password').'</a></p><p>This private, single-use link expires in 15 minutes. If you did not request it, ignore this email. Do not forward the link.</p>';
        $job=wc_mail_enqueue($db,['to'=>[$user['email']],'subject'=>$title,'text'=>$text,'html'=>wc_mail_layout($title,$html,'wITeCanvas')],'cms-auth:'.$hash,'admin_auth');
        wc_audit($db,null,'admin.'.$purpose.'_link_requested','admin',(string)$user['id']);$db->commit();return $job;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
function wc_admin_email_token(PDO $db,string $hash,string $purpose,bool $lock=false): ?array {
    if(!preg_match('/^[a-f0-9]{64}$/D',$hash)||!in_array($purpose,['login','reset'],true))return null;
    return wc_cart_query($db,'SELECT t.id AS token_id,t.purpose,u.* FROM wc_admin_auth_tokens t INNER JOIN wc_admin_users u ON u.id=t.user_id WHERE t.token_hash=? AND t.purpose=? AND t.used_at IS NULL AND t.expires_at>UTC_TIMESTAMP() AND u.active=1 AND u.password_hash IS NOT NULL'.($lock?' FOR UPDATE':''),[$hash,$purpose])->fetch(PDO::FETCH_ASSOC)?:null;
}
function wc_admin_consume_email_token(PDO $db,string $hash,string $purpose,?string $password=null): array {
    $db->beginTransaction();try{
        $user=wc_admin_email_token($db,$hash,$purpose,true);if(!$user)throw new InvalidArgumentException('This link is invalid, expired or already used. Please request a new one.');
        if($purpose==='reset'){
            if($password===null||strlen($password)<12||strlen($password)>72)throw new InvalidArgumentException('Choose a password between 12 and 72 characters.');
            $passwordHash=password_hash($password,defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT);
            wc_cart_query($db,'UPDATE wc_admin_users SET password_hash=?,session_version=session_version+1 WHERE id=?',[$passwordHash,$user['id']]);
            wc_cart_query($db,'UPDATE wc_admin_auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL',[$user['id']]);
        }else wc_cart_query($db,'UPDATE wc_admin_auth_tokens SET used_at=UTC_TIMESTAMP() WHERE id=?',[$user['token_id']]);
        wc_audit($db,(int)$user['id'],$purpose==='login'?'admin.email_login':'admin.password_reset','admin',(string)$user['id']);$db->commit();return $user;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
