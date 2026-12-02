<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
// Product photographs retain their original proportions; no square padding or crop.
wc_cart_query($conn,"UPDATE wc_media_profiles SET ratio_width=0,ratio_height=0,fit='contain' WHERE name='product'");
$rows=wc_cart_query($conn,"SELECT * FROM wc_media WHERE profile='product' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);$count=0;
foreach($rows as $row){
    $source=wc_media_root().'/original/'.$row['original_file'];
    $new=wc_media_import($conn,$source,$row['original_name'],'product',$row['created_by']?(int)$row['created_by']:null);
    $old=json_decode($row['variants_json'],true);$oldFile=$old['lg']['file'];
    $conn->beginTransaction();
    try{
        wc_cart_query($conn,'UPDATE wc_media SET variants_json=? WHERE id=?',[wc_json($new['variants']),$row['id']]);
        // Legacy filenames remain aliases; direct managed filenames must follow the new variants.
        wc_cart_query($conn,'UPDATE products SET image=? WHERE image=?',[$new['image'],$oldFile]);
        wc_cart_query($conn,'UPDATE `product-gallery` SET image=? WHERE image=?',[$new['image'],$oldFile]);
        wc_cart_query($conn,'DELETE FROM wc_media WHERE id=?',[$new['id']]);
        $conn->commit();$count++;
    }catch(Throwable $e){$conn->rollBack();throw $e;}
}
echo "Regenerated $count product image sets at original proportions. Originals and previous derivative files retained.\n";
