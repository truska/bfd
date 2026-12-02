<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
header('Referrer-Policy: no-referrer');header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');
if(isset($_GET['token'])){
 $token=$_GET['token'];$purpose=$_GET['purpose']??'';
 if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!is_string($purpose)||!wc_admin_email_token($conn,hash('sha256',$token),$purpose)){http_response_code(403);exit('This link is invalid, expired or already used. Please request a new one.');}
 // GET does not consume a token. Scrub it from the URL before loading any page resources.
 $_SESSION['wc_pending_admin_auth']=['hash'=>hash('sha256',$token),'purpose'=>$purpose];wc_redirect('/wccms/email-auth.php');
}
$pending=$_SESSION['wc_pending_admin_auth']??null;
$user=is_array($pending)?wc_admin_email_token($conn,$pending['hash']??'',$pending['purpose']??''):null;
if(!$user){http_response_code(403);exit('This link is invalid, expired or already used. Please request a new one.');}
$purpose=$pending['purpose'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 wc_csrf_check('admin');try{
  $password=null;if($purpose==='reset'){$password=$_POST['password']??null;$confirm=$_POST['confirm']??null;if(!is_string($password)||!is_string($confirm)||$password!==$confirm)throw new InvalidArgumentException('Enter matching passwords.');}
  $consumed=wc_admin_consume_email_token($conn,$pending['hash'],$purpose,$password);
  if($purpose==='login'){wc_admin_establish_session($consumed);wc_redirect('/wccms/');}
  unset($_SESSION['wc_pending_admin_auth'],$_SESSION['wc_admin_id'],$_SESSION['wc_admin_auth_version'],$_SESSION['wc_admin_last_active'],$_SESSION['wc_admin_signed_in']);session_regenerate_id(true);wc_flash('Password updated. Please sign in with your new password.','success');wc_redirect('/wccms/login.php');
 }catch(InvalidArgumentException $e){wc_flash($e->getMessage(),'danger');}catch(Throwable $e){error_log('CMS email authentication failed ('.get_class($e).').');wc_flash('We could not complete the request. Please try again.','danger');}
}
wc_page_start($purpose==='login'?'Sign In to wITeCanvas':'Set a New Password');
?>
<section class="card mx-auto" style="max-width:440px"><div class="card-body p-4"><p><?=wc_e($user['email'])?></p><form method="post"><?php wc_form_token('admin'); ?>
<?php if($purpose==='reset'): foreach(['password'=>'New Password','confirm'=>'Repeat Password'] as $name=>$label): ?><label class="form-label" for="<?=$name?>"><?=$label?></label><div class="input-group mb-3"><input class="form-control" id="<?=$name?>" name="<?=$name?>" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><button type="button" class="btn btn-outline-secondary" data-password-toggle="<?=$name?>" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button></div><?php endforeach; ?><p class="small text-muted">Use 12–72 characters. Updating your password signs out existing CMS sessions.</p><?php else: ?><p>Select Sign In to enter the CMS. This link can be used once.</p><?php endif; ?>
<button class="btn btn-primary w-100"><?=$purpose==='login'?'Sign In':'Save Password'?></button></form><a class="btn btn-sm btn-outline-secondary mt-3" href="login.php">Back to Sign In</a></div></section>
<script src="/js/cms-auth.js?v=1" defer></script>
<?php wc_page_end(); ?>
