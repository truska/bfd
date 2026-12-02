<?php
$contactSuccess=false;$contactError='';
try{
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')throw new InvalidArgumentException('Please use the contact form to send your enquiry.');
    wc_csrf_check();
    $nonce=$_POST['submission_id']??'';
    if(!is_string($nonce)||!isset($_SESSION['wc_contact_nonce'])||!hash_equals($_SESSION['wc_contact_nonce'],$nonce))throw new InvalidArgumentException('Your form has expired. Please open the contact form and try again.');
    if(($_POST['website']??'')!=='')throw new InvalidArgumentException('Unable to accept this enquiry.');
    if(strtolower($prefs['prefCaptcha']??'')==='yes'){
        $version=(int)($prefs['prefCaptchaVer']??2);
        $token=$_POST[$version===3?'token':'g-recaptcha-response']??'';
        $secret=$prefs[$version===3?'prefCaptchaSecretKeyV3':'prefCaptchaSecretKey']??'';
        if(!is_string($token)||$token===''||!is_string($secret)||$secret==='')throw new InvalidArgumentException('Please complete the CAPTCHA and try again.');
        $context=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-type: application/x-www-form-urlencoded\r\n",'content'=>http_build_query(['secret'=>$secret,'response'=>$token,'remoteip'=>$_SERVER['REMOTE_ADDR']??'']),'timeout'=>5]]);
        $response=@file_get_contents('https://www.google.com/recaptcha/api/siteverify',false,$context);
        $captcha=$response!==false?json_decode($response,true):null;
        $siteConfig=require dirname(__DIR__,2).'/private/site.php';$expectedHost=parse_url($siteConfig['base_url'],PHP_URL_HOST);
        if(!is_array($captcha)||empty($captcha['success'])||($captcha['hostname']??'')!==$expectedHost||($version===3&&(($captcha['score']??0)<0.5||($captcha['action']??'')!=='homepage')))throw new InvalidArgumentException('CAPTCHA verification failed. Please try again.');
    }
    $mailId=wc_mail_contact($conn,$_POST,$nonce,$_SERVER['REMOTE_ADDR']??'');
    unset($_SESSION['wc_contact_nonce']);
    wc_mail_try_flush($conn,$mailId);
    $contactSuccess=true;
}catch(InvalidArgumentException $error){$contactError=$error->getMessage();}
catch(Throwable $error){error_log('Contact enquiry failed ('.get_class($error).').');$contactError='We could not save your enquiry. Please try again or contact us by telephone.';}
?>
<div class="container py-5"><div class="row"><div class="col-lg-10 offset-lg-1 py-5">
<?php if($contactSuccess): ?><h1>Thank You</h1><p>Your enquiry has been received. We will be in touch.</p>
<?php else: ?><h1>Unable to Send Your Enquiry</h1><p role="alert"><?=htmlspecialchars($contactError,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?></p><?php endif; ?>
<a class="btn btn-secondary" href="/contact-flowers-by-reids">Back to Contact</a>
</div></div></div>
