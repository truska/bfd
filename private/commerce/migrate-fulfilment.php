<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
$conn->exec(require __DIR__.'/fulfilment-schema.php');
$conn->beginTransaction();
try{
    foreach(['owner','admin'] as $role){
        $json=wc_cart_query($conn,'SELECT permissions_json FROM wc_admin_roles WHERE code=? FOR UPDATE',[$role])->fetchColumn();
        if($json===false)continue;
        $permissions=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(!in_array('orders.process',$permissions,true)){
            $permissions[]='orders.process';
            wc_cart_query($conn,'UPDATE wc_admin_roles SET permissions_json=? WHERE code=?',[wc_json($permissions),$role]);
        }
    }
    $conn->commit();echo "Delivery job tracking and owner/admin processing permission ready.\n";
}catch(Throwable $error){if($conn->inTransaction())$conn->rollBack();throw $error;}
