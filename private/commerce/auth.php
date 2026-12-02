<?php
function wc_admin_user(PDO $db): ?array {
    $id=$_SESSION['wc_admin_id']??0;
    if(!$id)return null;
    $user=wc_cart_query($db,'SELECT u.id,u.email,u.role_code,r.permissions_json,u.session_version FROM wc_admin_users u INNER JOIN wc_admin_roles r ON r.code=u.role_code WHERE u.id=? AND u.active=1',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$user||(int)($_SESSION['wc_admin_auth_version']??0)!==(int)$user['session_version']||time()-(int)($_SESSION['wc_admin_last_active']??0)>28800||time()-(int)($_SESSION['wc_admin_signed_in']??0)>43200){
        unset($_SESSION['wc_admin_id'],$_SESSION['wc_admin_last_active'],$_SESSION['wc_admin_signed_in'],$_SESSION['wc_admin_auth_version']);return null;
    }
    $_SESSION['wc_admin_last_active']=time();return $user;
}
function wc_admin_can(PDO $db,int $id,string $permission): bool {
    $json=wc_cart_query($db,'SELECT r.permissions_json FROM wc_admin_users u INNER JOIN wc_admin_roles r ON r.code=u.role_code WHERE u.id=? AND u.active=1',[$id])->fetchColumn();
    return $json!==false&&in_array($permission,json_decode($json,true,512,JSON_THROW_ON_ERROR),true);
}
function wc_admin_require(PDO $db,string $permission): array {
    $user=wc_admin_user($db);
    if(!$user)wc_redirect('/wccms/login.php');
    if(!wc_admin_can($db,(int)$user['id'],$permission)){http_response_code(403);exit('You do not have permission for this action.');}
    return $user;
}
function wc_admin_login(PDO $db,string $email,string $password,string $ip): bool {
    if(strlen($email)>254||strlen($password)>1024)return false;
    $email=strtolower(trim($email));$hash=hash('sha256','email:'.$email);$ipHash=hash('sha256','ip:'.$ip);
    foreach([$hash,$ipHash] as $key){if((int)wc_cart_query($db,'SELECT COUNT(*) FROM wc_login_attempts WHERE identity_hash=? AND attempted_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key])->fetchColumn()>=10){throw new InvalidArgumentException('Too many attempts. Please try again in 15 minutes.');}}
    foreach([$hash,$ipHash] as $key)wc_cart_query($db,'INSERT INTO wc_login_attempts (identity_hash) VALUES (?)',[$key]);
    $user=wc_cart_query($db,'SELECT * FROM wc_admin_users WHERE email=? AND active=1',[$email])->fetch(PDO::FETCH_ASSOC);
    $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if(!password_verify($password,$user['password_hash']??$dummy)||!$user||!$user['password_hash'])return false;
    wc_admin_establish_session($user);
    wc_cart_query($db,'DELETE FROM wc_login_attempts WHERE identity_hash=?',[$hash]);
    wc_audit($db,(int)$user['id'],'admin.login','admin',(string)$user['id']);return true;
}

function wc_admin_establish_session(array $user):void {
    session_regenerate_id(true);$_SESSION['wc_admin_id']=(int)$user['id'];$_SESSION['wc_admin_last_active']=time();$_SESSION['wc_admin_signed_in']=time();$_SESSION['wc_admin_auth_version']=(int)$user['session_version'];
    unset($_SESSION['wc_csrf_admin'],$_SESSION['wc_pending_admin_auth']);
    if(PHP_SAPI!=='cli'&&session_name()==='wc_cms_session')setcookie(session_name(),session_id(),['expires'=>time()+43200,'path'=>'/wccms','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
}
