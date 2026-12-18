<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function tpCheck(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
function tpReject(callable $call):void {try{$call();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Unauthorized product action accepted');}
foreach(['wc_admin_users','wc_admin_sessions','wc_order_items'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
 $schema=implode("\n",array_filter(explode("\n",$schema),fn($l)=>!preg_match('/^\s*CONSTRAINT/',$l)));
 $schema=preg_replace('/,\n\)/',"\n)",$schema);
 $conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
$product=wc_cart_query($conn,'SELECT * FROM products WHERE id=44')->fetch();
tpCheck($product&&$product['showonweb']==='No'&&wc_cart_money($product['price'])===100,'Hidden £1 product missing');
$cart=[];
tpReject(fn()=>wc_cart_product($conn,44));
tpReject(fn()=>wc_store_add($conn,$cart,44,[]));
wc_cart_query($conn,"INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json) VALUES (987,44,'Test Product',1,100,'','2026-12-21','[]')");
tpReject(fn()=>wc_start_payment($conn,['id'=>987]));
wc_cart_query($conn,"INSERT INTO wc_admin_users (email,role_code,active,session_version) VALUES ('product-test@example.invalid','owner',1,1)");
$id=(int)$conn->lastInsertId();
$store=$_SESSION;
$_SESSION=['wc_admin_id'=>$id,'wc_admin_auth_version'=>1,'wc_admin_last_active'=>time(),'wc_admin_signed_in'=>time()];
$data=session_encode();$_SESSION=$store;
wc_cart_query($conn,"INSERT INTO wc_admin_sessions (id,data,expires_at) VALUES ('product-test-session',?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR))",[$data]);
$grant=['admin_id'=>$id,'version'=>1,'cms_session'=>'product-test-session','expires'=>time()+900];
$_SESSION['wc_test_product_access']=$grant;$_SESSION['basket_sentinel']='preserved';
tpCheck(wc_test_product_access($conn),'Active admin grant rejected');
tpCheck(wc_cart_product($conn,44)['id']==44,'Hidden product unavailable to admin');
tpCheck($_SESSION['basket_sentinel']==='preserved'&&!isset($_SESSION['wc_admin_id']),'Grant validation changed storefront session');
$_SESSION['wc_test_product_access']['expires']=time();tpCheck(!wc_test_product_access($conn),'Expired grant accepted');
$_SESSION['wc_test_product_access']=$grant;
wc_cart_query($conn,'UPDATE wc_admin_users SET active=0');tpCheck(!wc_test_product_access($conn),'Disabled admin accepted');
wc_cart_query($conn,'UPDATE wc_admin_users SET active=1,session_version=2');tpCheck(!wc_test_product_access($conn),'Password reset accepted');
wc_cart_query($conn,'UPDATE wc_admin_users SET session_version=1');
foreach(['wc_admin_last_active'=>time()-28801,'wc_admin_signed_in'=>time()-43201,'wc_admin_id'=>0] as $key=>$value){
 $_SESSION=['wc_admin_id'=>$id,'wc_admin_auth_version'=>1,'wc_admin_last_active'=>time(),'wc_admin_signed_in'=>time()];$_SESSION[$key]=$value;
 $invalid=session_encode();$_SESSION=$store;$_SESSION['wc_test_product_access']=$grant;
 wc_cart_query($conn,'UPDATE wc_admin_sessions SET data=?',[$invalid]);tpCheck(!wc_test_product_access($conn),'Expired/logged-out CMS data accepted');
}
wc_cart_query($conn,'UPDATE wc_admin_sessions SET data=?,expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 SECOND)',[$data]);tpCheck(!wc_test_product_access($conn),'Expired CMS session accepted');
wc_cart_query($conn,'DELETE FROM wc_admin_sessions');tpCheck(!wc_test_product_access($conn),'Logout accepted');
tpReject(fn()=>wc_store_add($conn,$cart,44,[]));tpReject(fn()=>wc_start_payment($conn,['id'=>987]));
$site=['environment'=>'production','base_url'=>'https://www.belfastflowerdelivery.com'];
foreach(['/product/test-product/44','/inside.php?url=product/test-product/44'] as $uri){
 $query=str_starts_with($uri,'/inside')?['url'=>'product/test-product/44']:[];
 tpCheck(wc_search_directive_for(true,$site,['REQUEST_URI'=>$uri,'HTTP_HOST'=>'www.belfastflowerdelivery.com','REQUEST_METHOD'=>'GET'],true,200,$query)===WC_SEARCH_BLOCKED,'Product indexable');
}
echo "PASS hidden £1 record; guest product/add/payment rejection; active admin; storefront preservation; grant/idle/absolute/CMS expiry; logout; disabled account; password reset; noindex. Temporary auth/order tables only; no Stripe calls.\n";
