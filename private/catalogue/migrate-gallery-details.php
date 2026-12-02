<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
if(!$conn->query("SHOW COLUMNS FROM `product-gallery` LIKE 'caption'")->fetch())$conn->exec('ALTER TABLE `product-gallery` ADD COLUMN caption TEXT NULL');
$conn->exec("UPDATE `product-gallery` SET caption=COALESCE(titletag,'') WHERE caption IS NULL");
wc_cart_query($conn,"UPDATE wc_media_profiles SET widths_json=?,ratio_width=0,ratio_height=0,fit='contain' WHERE name='product'",[wc_json(['xs'=>150,'sm'=>300,'md'=>600,'lg'=>1200])]);
foreach($conn->query('SELECT id FROM products WHERE id>0')->fetchAll(PDO::FETCH_COLUMN) as $id){$image=wc_cart_query($conn,"SELECT image FROM `product-gallery` WHERE productid=? AND showonweb='Yes' ORDER BY sort,id LIMIT 1",[$id])->fetchColumn();if($image!==false)wc_cart_query($conn,'UPDATE products SET image=? WHERE id=?',[$image,$id]);}
echo "Gallery captions and ordered covers ready; product widths 150/300/600/1200.\n";
