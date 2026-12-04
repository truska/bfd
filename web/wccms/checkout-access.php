<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
$admin=wc_admin_user($conn);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='GET'){
    header('Content-Type: application/json');
    echo wc_json($admin?['admin'=>true,'csrfToken'=>wc_csrf_token('admin')]:['admin'=>false]);exit;
}
if($method!=='POST'){http_response_code(405);header('Allow: GET, POST');exit;}
wc_csrf_check('admin');
if(!$admin){http_response_code(403);exit('Please sign in to the CMS before continuing.');}
$grant=['pound_test'=>wc_checkout_paused($conn)&&wc_checkout_test_payment_enabled($conn),'admin_id'=>(int)$admin['id'],'version'=>(int)$admin['session_version'],'cms_session'=>session_id(),'expires'=>min(time()+900,(int)$_SESSION['wc_admin_signed_in']+43200)];
wc_audit($conn,(int)$admin['id'],'checkout.maintenance_bypass','settings',wc_delivery_config()['site_key']);
// Bridge to the existing storefront session without widening the CMS cookie path.
session_write_close();
$_SESSION=[];
session_set_save_handler(new SessionHandler(),true);
session_name('PHPSESSID');
$storeSession=$_COOKIE['PHPSESSID']??'';
session_id(is_string($storeSession)&&preg_match('/^[A-Za-z0-9,-]{16,128}$/D',$storeSession)?$storeSession:'');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();session_regenerate_id(true);
$_SESSION['wc_checkout_admin_bypass']=$grant;
wc_redirect('/checkout.php?admin_continue=1');
