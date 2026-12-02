<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
foreach(['wc_cart_items','wc_order_items'] as $table){
    if(!$conn->query("SHOW COLUMNS FROM `$table` LIKE 'delivery_json'")->fetch())$conn->exec("ALTER TABLE `$table` ADD COLUMN delivery_json JSON NULL");
}
$conn->exec("CREATE TABLE IF NOT EXISTS wc_settings (site_key VARCHAR(64) NOT NULL,name VARCHAR(100) NOT NULL,value_json JSON NOT NULL,updated_by BIGINT UNSIGNED NULL,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(site_key,name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
wc_cart_query($conn,"INSERT IGNORE INTO wc_settings (site_key,name,value_json) VALUES ('bfd','delivery.fixed_fee_pence','499')");
$permissions=json_decode(wc_cart_query($conn,"SELECT permissions_json FROM wc_admin_roles WHERE code='owner'")->fetchColumn(),true);
if(!in_array('settings.manage',$permissions,true)){$permissions[]='settings.manage';wc_cart_query($conn,"UPDATE wc_admin_roles SET permissions_json=? WHERE code='owner'",[json_encode($permissions)]);}
echo "Added delivery snapshots and the site-scoped £4.99 fee setting; owner can manage delivery settings.\n";
