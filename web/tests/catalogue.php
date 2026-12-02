<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require_once dirname(__DIR__,2).'/private/catalogue/bootstrap.php';
function catCheck(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
function catReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid catalogue change accepted.');}
foreach(['products','product-section','product-gallery','wc_audit_log','wc_media','wc_media_profiles'] as $table){$schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($l)=>!preg_match('/^\s*CONSTRAINT/',$l)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));}
wc_cart_query($conn,"INSERT INTO wc_media_profiles (name,label,widths_json,ratio_width,ratio_height,fit) VALUES ('product','Product Images',?,0,0,'contain')",[wc_json(['xs'=>150,'sm'=>300,'md'=>600,'lg'=>1200])]);
$input=['name'=>'Catalogue Test','ref'=>'CATTEST','price'=>'45.00','saleprice'=>'','model'=>'1','section'=>'1','shorttext'=>'Short description','text'=>'<p onclick="bad()">Safe <strong>flowers</strong><script>alert(1)</script></p>','showonweb'=>'Yes','out_of_stock'=>'No','sections'=>['6']];
$id=wc_product_save($conn,$input,1);$p=wc_product_get($conn,$id);catCheck($p['instock']==='Yes'&&$p['showonweb']==='Yes','Visibility/stock defaults');catCheck(!str_contains($p['text'],'onclick')&&!str_contains($p['text'],'<script'),'HTML sanitizer');catCheck((int)$conn->query("SELECT COUNT(*) FROM `product-section` WHERE showonweb='Yes'")->fetchColumn()===2,'Section membership');
wc_cart_query($conn,'UPDATE products SET model=? WHERE id=?',['2',$id]);
$input['version']=(string)$p['catalogue_version'];$input['out_of_stock']='Yes';wc_product_save($conn,$input,1,$id);catCheck(wc_product_get($conn,$id)['instock']==='No','Out of stock mapping');catCheck(wc_product_get($conn,$id)['model']==='2','Hidden purchase layout was overwritten');catReject(fn()=>wc_product_save($conn,$input,1,$id));
wc_product_visibility($conn,$id,'hide',1);catCheck(wc_product_get($conn,$id)['showonweb']==='No','Hide removed CMS product');wc_product_visibility($conn,$id,'show',1);wc_product_visibility($conn,$id,'archive',1);catCheck(wc_product_get($conn,$id)===null,'Archived product remained in CMS');catCheck($conn->query('SELECT showonweb FROM products')->fetchColumn()==='No','Archive did not hide');
catReject(fn()=>wc_product_save($conn,array_replace($input,['price'=>'-5']),1));catReject(fn()=>wc_product_save($conn,array_replace($input,['ref'=>'CATTEST']),1));
$source='/tmp/bfd-catalogue-source.png';$im=imagecreatetruecolor(360,240);imagefill($im,0,0,imagecolorallocate($im,200,60,100));imagepng($im,$source);imagedestroy($im);$original=hash_file('sha256',$source).'.png';$hadOriginal=is_file(wc_media_root().'/original/'.$original);$generated=[];
try{
 $media=wc_media_import($conn,$source,'test.png','product',1);$generated[]=$media;
 catCheck(count($media['variants'])===4,'Four image sizes missing');foreach($media['variants'] as $size=>$v){$info=getimagesize(wc_media_root().'/'.$size.'/'.$v['file']);catCheck($info['mime']==='image/webp'&&abs($info[0]/$info[1]-1.5)<0.02,'WebP profile ratio');}
 $fresh=wc_product_save($conn,array_replace($input,['ref'=>'CATGALLERY','out_of_stock'=>'No']),1);
 wc_product_attach_media($conn,$fresh,$media['id'],1);wc_product_attach_media($conn,$fresh,$media['id'],1);
 $gallery=wc_cart_query($conn,'SELECT * FROM `product-gallery` WHERE productid=?',[$fresh])->fetchAll(PDO::FETCH_ASSOC);catCheck(count($gallery)===1,'Library image added twice');catCheck($gallery[0]['alttag']==='Catalogue Test'&&$gallery[0]['titletag']==='Catalogue Test'&&$gallery[0]['caption']==='Catalogue Test','Product name not used for upload defaults');
 $gid=$gallery[0]['id'];wc_product_save_gallery($conn,$fresh,['primary'=>(string)$gid,'gallery'=>[$gid=>['visible'=>'1','sort'=>'2','alt'=>'Flowers for a birthday','title'=>'Test title','caption'=>'Expanded caption text']]],1);
 catCheck(wc_product_get($conn,$fresh)['image']===$media['image'],'Gallery main image not saved');
 wc_product_save_gallery($conn,$fresh,['gallery'=>[$gid=>['sort'=>'2','alt'=>'','title'=>'']]],1);catCheck(wc_product_get($conn,$fresh)['image']==='','All hidden images left a visible cover');
 catCheck(wc_cart_query($conn,'SELECT caption FROM `product-gallery` WHERE id=?',[$gid])->fetchColumn()==='Expanded caption text','Caption lost');
 wc_product_visibility($conn,$fresh,'archive',1);catReject(fn()=>wc_product_attach_media($conn,$fresh,$media['id'],1));
 $second=wc_media_import($conn,$source,'test-again.png','product',1);$generated[]=$second;catCheck((int)$conn->query('SELECT COUNT(DISTINCT original_file) FROM wc_media')->fetchColumn()===1,'Original not deduplicated');
 $ordered=wc_product_save($conn,array_replace($input,['ref'=>'CATORDER','out_of_stock'=>'No']),1);
 wc_product_attach_media($conn,$ordered,$media['id'],1);wc_product_attach_media($conn,$ordered,$second['id'],1);
 $g=wc_cart_query($conn,'SELECT id,media_id FROM `product-gallery` WHERE productid=? ORDER BY id',[$ordered])->fetchAll(PDO::FETCH_ASSOC);
 wc_product_save_gallery($conn,$ordered,['gallery'=>[$g[0]['id']=>['sort'=>'10','visible'=>'1','alt'=>'','title'=>'Hover one','caption'=>'Caption one'],$g[1]['id']=>['sort'=>'1','visible'=>'1','alt'=>'','title'=>'Hover two','caption'=>'Caption two']]],1);
 catCheck(wc_product_get($conn,$ordered)['image']===$second['image'],'Lowest-order cover not selected');
 catCheck(wc_cart_query($conn,'SELECT caption FROM `product-gallery` WHERE id=?',[$gid])->fetchColumn()==='Expanded caption text','Shared file metadata leaked between products');
 $tag=wc_product_image_tag($conn,$media['image'],'<test>');catCheck(str_contains($tag,'srcset=')&&str_contains($tag,'&lt;test&gt;'),'Responsive image output or escaping');
 file_put_contents('/tmp/bfd-invalid-upload.txt','<?php echo "bad";');catReject(fn()=>wc_media_import($conn,'/tmp/bfd-invalid-upload.txt','bad.png','product',1));
}finally{foreach($generated as $media)foreach($media['variants'] as $size=>$v)@unlink(wc_media_root().'/'.$size.'/'.$v['file']);if(!$hadOriginal)@unlink(wc_media_root().'/original/'.$original);@unlink($source);@unlink('/tmp/bfd-invalid-upload.txt');}
echo "PASS product create/edit, sections, stock, hide/archive, edit conflicts, input validation, WebP variants, original dedupe and image rejection (temporary database tables).\n";
