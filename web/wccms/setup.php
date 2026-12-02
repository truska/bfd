<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
header('Referrer-Policy: no-referrer');
$token=$_POST['invite']??$_GET['invite']??'';
$user=is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)?wc_cart_query($conn,'SELECT * FROM wc_admin_users WHERE invite_hash=? AND invite_expires>NOW() AND password_hash IS NULL AND active=1',[hash('sha256',$token)])->fetch(PDO::FETCH_ASSOC):false;
if(!$user){http_response_code(403);exit('This setup link is invalid, expired, or already used.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    wc_csrf_check('admin');$password=$_POST['password']??'';$confirm=$_POST['confirm']??'';
    if(!is_string($password)||strlen($password)<12||strlen($password)>72||$password!==$confirm){wc_flash('Choose a matching password between 12 and 72 characters.','danger');}
    else{
        $hash=password_hash($password,defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT);
        $update=wc_cart_query($conn,'UPDATE wc_admin_users SET password_hash=?,invite_hash=NULL,invite_expires=NULL WHERE id=? AND invite_hash=? AND password_hash IS NULL',[$hash,$user['id'],hash('sha256',$token)]);
        if($update->rowCount()!==1){http_response_code(403);exit('This setup link has already been used.');}
        wc_audit($conn,(int)$user['id'],'admin.activated','admin',(string)$user['id']);
        wc_flash('Your account is ready. Please sign in.','success');wc_redirect('/wccms/login.php');
    }
}
wc_page_start('Set your wITeCanvas password');
?>
<div class="card mx-auto" style="max-width:500px"><div class="card-body p-4"><p>Owner account: <strong><?=wc_e($user['email'])?></strong></p><form method="post" action="/wccms/setup.php">
<?php wc_form_token('admin'); ?><input type="hidden" name="invite" value="<?=wc_e($token)?>">
<label class="form-label" for="password">New password</label><input id="password" type="password" name="password" minlength="12" maxlength="72" class="form-control mb-3" required autocomplete="new-password">
<label class="form-label" for="confirm">Repeat password</label><input id="confirm" type="password" name="confirm" minlength="12" maxlength="72" class="form-control mb-4" required autocomplete="new-password">
<button class="btn btn-primary">Set password</button></form></div></div>
<?php wc_page_end(); ?>
