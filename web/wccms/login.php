<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
header('Referrer-Policy: no-referrer');
if(wc_admin_user($conn))wc_redirect('/wccms/');
if($_SERVER['REQUEST_METHOD']==='POST'){
    wc_csrf_check('admin');
    try{
        if(!is_string($_POST['email']??null)||!is_string($_POST['password']??null))throw new InvalidArgumentException('Please enter your credentials.');
        if(wc_admin_login($conn,$_POST['email'],$_POST['password'],$_SERVER['REMOTE_ADDR']??''))wc_redirect('/wccms/');
        wc_flash('The email address or password is incorrect.','danger');
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
}
wc_page_start('wITeCanvas sign in');
?>
<div class="card mx-auto" style="max-width:440px"><div class="card-body p-4"><form method="post">
<?php wc_form_token('admin'); ?>
<label class="form-label" for="email">Email address</label><input id="email" type="email" name="email" class="form-control mb-3" required autocomplete="username">
<label class="form-label" for="password">Password</label><div class="input-group mb-4"><input id="password" type="password" name="password" class="form-control" required autocomplete="current-password"><button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button></div>
<button class="btn btn-primary w-100">Sign in</button></form><div class="d-flex justify-content-between gap-2 mt-3"><a href="request-access.php?purpose=reset" class="btn btn-sm btn-outline-secondary">Reset Password</a><a href="request-access.php?purpose=login" class="btn btn-sm btn-outline-secondary">Email Sign-in Link</a></div></div></div>
<script src="/js/cms-auth.js?v=1" defer></script>
<?php wc_page_end(); ?>
