<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
$names=[];
foreach($conn->query("SELECT image FROM products WHERE image<>'' UNION SELECT image FROM `product-gallery` WHERE image<>''")->fetchAll(PDO::FETCH_COLUMN) as $image)$names[$image]=true;
foreach($conn->query("SELECT img FROM `product-attribute-name` WHERE img<>''")->fetchAll(PDO::FETCH_COLUMN) as $image){$path=parse_url($image,PHP_URL_PATH);if(is_string($path)&&str_contains($path,'/products/'))$names[basename($path)]=true;}
foreach(['chocolates_3.jpg','bramble_bear.jpg','card-group-shot.jpg'] as $image)$names[$image]=true;
$done=0;$existing=0;$missing=[];$errors=[];
foreach(array_keys($names) as $image){
 if(strcasecmp($image,'None')===0)continue;
 if(basename($image)!==$image){$errors[]=$image;continue;}
 if(wc_cart_query($conn,'SELECT id FROM wc_media WHERE legacy_name=?',[$image])->fetchColumn()){$existing++;continue;}
 $sources=[];foreach(['large','standard','small','thumbnail'] as $folder){$path=wc_media_root().'/'.$folder.'/'.$image;if(is_file($path)&&($info=@getimagesize($path)))$sources[$path]=$info[0]*$info[1];}
 if(!$sources){$missing[]=$image;continue;}arsort($sources);
 try{wc_media_import($conn,array_key_first($sources),$image,'product',null,$image);$done++;}catch(Throwable $e){$errors[]=$image.': '.$e->getMessage();}
}
// Keep the main product image represented in its gallery without renaming old references.
foreach($conn->query("SELECT id,image,name FROM products WHERE image<>''")->fetchAll(PDO::FETCH_ASSOC) as $p){if(!wc_cart_query($conn,'SELECT id FROM `product-gallery` WHERE productid=? AND image=?',[$p['id'],$p['image']])->fetchColumn())wc_cart_query($conn,"INSERT INTO `product-gallery` (productid,image,sort,alttag,titletag,showonweb) VALUES (?,?,0,?,?,'Yes')",[$p['id'],$p['image'],mb_substr($p['name'],0,64),mb_substr($p['name'],0,64)]);}
$conn->exec('UPDATE `product-gallery` g INNER JOIN wc_media m ON m.legacy_name=g.image SET g.media_id=m.id WHERE g.media_id IS NULL');
if (file_put_contents(dirname(__DIR__).'/catalogue/image-migration-report.json',json_encode(['imported'=>$done,'existing'=>$existing,'missing'=>$missing,'errors'=>$errors],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)) === false) throw new RuntimeException('Cannot write image migration report.');
echo "Imported: $done; already migrated: $existing; missing sources: ".count($missing)."; errors: ".count($errors).". Report: private/catalogue/image-migration-report.json\n";

// A partial media import must never be reported to deployment automation as success.
if ($missing || $errors) exit(1);
