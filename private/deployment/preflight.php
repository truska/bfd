<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
// Bootstrap may set session headers; buffer status output until checks finish.
ob_start();
// Read-only environment checks; output statuses only, never credential values.
$private=dirname(__DIR__);$failures=0;
$check=static function(bool $ok,string $label)use(&$failures):void{echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;if(!$ok)$failures++;};
$check(PHP_VERSION_ID>=80400,'PHP 8.4 or newer');
foreach(['pdo_mysql','mbstring','curl','dom','fileinfo','gd','exif','openssl','sodium'] as $extension)$check(extension_loaded($extension),'extension '.$extension);
$check(function_exists('imagewebp'),'WebP image generation');
foreach(['database.php','site.php','ideal-post-code','commerce/config.php','commerce/receipt-link.key','mail/config.php','mail/policy.php'] as $file)$check(is_file($private.'/'.$file)&&is_readable($private.'/'.$file),'private configuration present: '.$file);
if(is_file($private.'/commerce/config.php')){
 $config=require $private.'/commerce/config.php';
 $check(($config['mode']??'')==='test'&&str_starts_with($config['stripe_secret_key']??'','sk_test_'),'Stripe test-only configuration');
 $check(str_starts_with($config['stripe_webhook_secret']??'','whsec_'),'Stripe webhook signing configured (endpoint verification still required)');
 unset($config);
}
if(is_file($private.'/mail/policy.php')){
 $policy=require $private.'/mail/policy.php';
 $check(($policy['development']??false)===true&&($policy['recipient']??'')==='bfd@truska.com','development email recipient lock');
 unset($policy);
}
$rules=file_get_contents(dirname($private).'/web/.htaccess');
$check(str_contains($rules,'X-Robots-Tag'),'private-route noindex guard configured (public indexing is controlled in PHP)');
$originalRules=dirname($private).'/web/filestore/images/products/original/.htaccess';
$check(is_file($originalRules),'original-image HTTP protection present (HTTP verification required)');
if(in_array('--database',array_slice($argv,1),true)){
 define('WC_MAIL_TEST_MODE',true);require $private.'/dbcon.php';
 $check($conn->query('SELECT @@session.time_zone')->fetchColumn()==='+00:00','UTC database session');
 $ddl=false;foreach($conn->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant){
  if(preg_match('/\b(?:ALL PRIVILEGES|CREATE|ALTER|DROP|SUPER|GRANT OPTION)\b/i',$grant))$ddl=true;
 }
 echo ($ddl?'WARN ':'PASS ').'runtime database privileges '.($ddl?'include schema/admin capabilities; restrict on staging':'exclude detected schema/admin capabilities').PHP_EOL;
}
echo "PENDING destination access control, TLS/redirect checks, runtime filesystem permissions, isolated DB/media restore rehearsal and normal authenticated CMS check.\n";
exit($failures?1:0);
