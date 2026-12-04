<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('session.save_path',sys_get_temp_dir());
require_once getenv('WC_TEST_BOOTSTRAP')?:dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/commerce/checkout-maintenance.php';
require_once dirname(__DIR__,2).'/private/commerce/cms-session.php';
function pauseCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
foreach(['wc_settings','wc_admin_users','wc_admin_sessions'] as $table){
    $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
    $schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
    $schema=preg_replace('/,\n\)/',"\n)",$schema);
    $conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
pauseCheck(wc_checkout_paused($conn),'Missing setting must pause checkout');
wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,'checkout.paused','false')",[wc_delivery_config()['site_key']]);
pauseCheck(!wc_checkout_paused($conn),'Explicit false must open checkout');
wc_cart_query($conn,"UPDATE wc_settings SET value_json='true'");
pauseCheck(wc_checkout_paused($conn),'True must pause checkout');
pauseCheck(!wc_checkout_admin_bypass($conn),'Guest bypass accepted');
wc_cart_query($conn,"INSERT INTO wc_admin_users (email,role_code,active,session_version) VALUES ('pause-test@example.invalid','owner',1,1)");
$id=(int)$conn->lastInsertId();
wc_cart_query($conn,"INSERT INTO wc_admin_sessions (id,data,expires_at) VALUES ('pause-test-session','',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR))");
$grant=['admin_id'=>$id,'version'=>1,'cms_session'=>'pause-test-session','expires'=>time()+900];
$_SESSION['wc_checkout_admin_bypass']=$grant;
pauseCheck(wc_checkout_admin_bypass($conn),'Admin bypass rejected');
$_SESSION['wc_checkout_admin_bypass']['expires']=time()-1;
pauseCheck(!wc_checkout_admin_bypass($conn),'Expired bypass accepted');
$_SESSION['wc_checkout_admin_bypass']=$grant;
wc_cart_query($conn,'UPDATE wc_admin_users SET session_version=2');
pauseCheck(!wc_checkout_admin_bypass($conn),'Password reset bypass accepted');
wc_cart_query($conn,'UPDATE wc_admin_users SET session_version=1,active=0');
pauseCheck(!wc_checkout_admin_bypass($conn),'Disabled admin bypass accepted');
wc_cart_query($conn,'UPDATE wc_admin_users SET active=1');
wc_cart_query($conn,'DELETE FROM wc_admin_sessions');
pauseCheck(!wc_checkout_admin_bypass($conn),'Signed-out admin bypass accepted');
// Exercise the CMS-to-storefront session bridge with the actual PHP handlers.
unset($_SESSION['wc_checkout_admin_bypass']);
$_SESSION['pause_test_basket']='preserved';$storeId=session_id();session_write_close();$_SESSION=[];
wc_cms_session_start($conn);$_SESSION['wc_admin_id']=$id;session_write_close();$_SESSION=[];
session_set_save_handler(new SessionHandler(),true);session_name('PHPSESSID');session_id('');
$_COOKIE['PHPSESSID']=$storeId;session_id($storeId);
session_set_cookie_params(['path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();
pauseCheck(($_SESSION['pause_test_basket']??'')==='preserved','Session bridge lost storefront data');
pauseCheck(!isset($_SESSION['wc_admin_id']),'CMS identity leaked into storefront session');
session_destroy();
echo "PASS pause default/switch, guest rejection, admin bypass, expiry, password reset, disabled admin, logout and storefront session preservation (temporary tables only).\n";
