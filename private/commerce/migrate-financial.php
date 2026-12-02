<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
$conn->beginTransaction();
try{
 foreach(['owner','admin','finance'] as $role){$permissions=json_decode(wc_cart_query($conn,'SELECT permissions_json FROM wc_admin_roles WHERE code=? FOR UPDATE',[$role])->fetchColumn(),true);if(!in_array('financial.view',$permissions,true)){$permissions[]='financial.view';wc_cart_query($conn,'UPDATE wc_admin_roles SET permissions_json=? WHERE code=?',[wc_json($permissions),$role]);}}
 foreach([['fas fa-money-bill-alt','Financial'],['fab fa-stripe','Stripe']] as [$code,$name])wc_cart_query($conn,"INSERT IGNORE INTO icons (code,name,`order`,showonweb) VALUES (?,?,100,'Yes')",[$code,$name]);
 $conn->commit();echo "Financial permission and icons ready.\n";
}catch(Throwable $error){$conn->rollBack();throw $error;}
