<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/private/catalogue/bootstrap.php';require_once dirname(__DIR__,2).'/private/catalogue/recommendations.php';
function recCheck(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
$template=$conn->query('SELECT * FROM products WHERE id>0 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
foreach(['products','product-section','product-similar','sections-product'] as $t){$schema=$conn->query('SHOW CREATE TABLE `'.$t.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));}
for($id=1;$id<=11;$id++){$p=$template;$p['id']=$id;$p['ref']='REC'.$id;$p['name']='Recommendation '.$id;$p['section']=1;$p['showonweb']=$id===8?'No':'Yes';$p['archived_at']=$id===9?'2026-01-01 00:00:00':null;$p['instock']=$id===10?'No':'Yes';wc_cart_query($conn,'INSERT INTO products (`'.implode('`,`',array_keys($p)).'`) VALUES ('.implode(',',array_fill(0,count($p),'?')).')',array_values($p));if($id<=10)wc_cart_query($conn,"INSERT INTO `product-section` (sectionid,productid,image,sort,showonweb) VALUES (11,?,0,5,'Yes')",[$id]);}
wc_cart_query($conn,"INSERT INTO `product-section` (sectionid,productid,image,sort,showonweb) VALUES (11,2,0,5,'Yes')");
$rows=wc_product_recommendations($conn,1,11);recCheck(count($rows)===4,'Automatic recommendations did not fill four');foreach($rows as $p)recCheck(in_array((int)$p['id'],range(2,7),true),'Automatic product ineligible');
foreach([1,8,9,10,2,2] as $i=>$target)wc_cart_query($conn,"INSERT INTO `product-similar` (mainproductid,productid,sort,showonweb) VALUES (1,?,?,'Yes')",[$target,$i]);
$rows=wc_product_recommendations($conn,1,11);$ids=array_map('intval',array_column($rows,'id'));recCheck(count($ids)===4&&$ids[0]===2&&count(array_unique($ids))===4,'Manual first or dedupe failed');
recCheck(count(wc_product_recommendations($conn,1,null))===1,'Missing context guessed a section');recCheck(wc_product_browsing_section($conn,['11'])===null&&wc_product_browsing_section($conn,'9999999')===null,'Invalid context accepted');
wc_cart_query($conn,"INSERT INTO `product-similar` (mainproductid,productid,sort,showonweb) VALUES (1,11,-1,'Yes')");$rows=wc_product_recommendations($conn,1,11);recCheck((int)$rows[0]['id']===11&&(int)$rows[1]['id']===2&&count($rows)===4,'Two manual selections not preserved');
wc_cart_query($conn,"UPDATE `product-section` SET showonweb='No' WHERE productid>=4");$rows=wc_product_recommendations($conn,1,11);recCheck(count($rows)===3,'Small pool was padded with unrelated products');
$conn->exec('DELETE FROM `product-similar`');
foreach([1,2,6,7,11,8,9,10,6] as $target)wc_cart_query($conn,"INSERT INTO `sections-product` (section,product,sort,showonweb) VALUES (1,?,5,'Yes')",[$target]);
$rows=wc_product_recommendations($conn,1,null,1);$ids=array_map('intval',array_column($rows,'id'));sort($ids);recCheck($ids===[2,6,7,11],'Florist Choice did not use its own collection');
wc_cart_query($conn,"INSERT INTO `product-similar` (mainproductid,productid,sort,showonweb) VALUES (1,3,1,'Yes')");$rows=wc_product_recommendations($conn,1,null,1);recCheck(count($rows)===4&&(int)$rows[0]['id']===3,'Florist Choice manual priority failed');
recCheck(wc_product_browsing_collection($conn,'99999')===null,'Invalid collection accepted');
echo "PASS section-based random fill, manual priority, two manual slots, duplicate/current/hidden/archive/stock exclusions, small pools and missing/invalid context (temporary tables).\n";
