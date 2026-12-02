<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
header('Referrer-Policy: no-referrer');header('Cache-Control: no-store');
$purpose=$_GET['purpose']??'login';if(!is_string($purpose)||!in_array($purpose,['login','reset'],true)){http_response_code(404);exit('Page not found.');}
if(wc_admin_user($conn))wc_redirect('/wccms/');
$sent=false;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 wc_csrf_check('admin');try{$email=$_POST['email']??'';if(!is_string($email))throw new InvalidArgumentException('Enter a valid email address.');$job=wc_admin_email_request($conn,$email,$purpose,$_SERVER['REMOTE_ADDR']??'');$sent=true;}
 catch(InvalidArgumentException $e){wc_flash($e->getMessage(),'danger');}
 catch(Throwable $e){error_log('CMS access email failed ('.get_class($e).').');wc_flash('We could not process the request. Please try again.','danger');}
}
$title=$purpose==='login'?'Email Sign-in Link':'Reset Password';wc_page_start($title);
?>
<section class="card mx-auto" style="max-width:440px"><div class="card-body p-4">
<?php if($sent): ?><p role="status">If an active CMS account matches that address, an email has been queued with a link valid for 15 minutes.</p><p class="small text-muted">Use the newest email if you requested more than one link.</p><?php else: ?><p>Enter your CMS account email address. We’ll email you a private, single-use link.</p><form method="post"><?php wc_form_token('admin'); ?><label class="form-label" for="email">Email Address</label><input class="form-control mb-3" id="email" name="email" type="email" required maxlength="254" autocomplete="username"><button class="btn btn-primary w-100">Send <?=$purpose==='login'?'Sign-in':'Reset'?> Link</button></form><?php endif; ?>
<a href="login.php" class="btn btn-sm btn-outline-secondary mt-3">Back to Sign In</a></div></section>
<?php wc_page_end(); ?>
