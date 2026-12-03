<?php
require_once dirname(__DIR__,2).'/private/catalogue/bootstrap.php';$admin=wc_admin_require($conn,'products.manage');
$id=isset($_GET['id'])?filter_var($_GET['id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):null;
$p=$id?wc_product_get($conn,(int)$id):null;if(isset($_GET['id'])&&(!$id||!$p)){http_response_code(404);exit('Product not found.');}
$values=$p??['model'=>'1','showonweb'=>'No','instock'=>'Yes','section'=>'1','price'=>'0.00'];$values['out_of_stock']=$values['instock']==='Yes'?'No':'Yes';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 wc_csrf_check('admin');try{
  $action=$_POST['action']??'save';
  if($action==='save'){$id=wc_product_save($conn,$_POST,(int)$admin['id'],$id?(int)$id:null);wc_flash('Product saved.','success');}
  elseif($id&&in_array($action,['upload','attach'],true)){
   if($action==='upload'){
    $uploads=$_FILES['images']??null;
    if(!is_array($uploads)||!is_array($uploads['name']??null)||count($uploads['name'])<1||count($uploads['name'])>10)throw new InvalidArgumentException('Choose up to 10 images.');
    $total=0;foreach($uploads['name'] as $index=>$name){$error=$uploads['error'][$index]??UPLOAD_ERR_NO_FILE;$tmp=$uploads['tmp_name'][$index]??'';$size=$uploads['size'][$index]??0;if(!is_string($name)||!is_string($tmp)||$error!==UPLOAD_ERR_OK||!is_uploaded_file($tmp))throw new InvalidArgumentException('Check the selected images. Upload up to 20 MB in total.');$total+=(int)$size;}
    if($total>20*1024*1024)throw new InvalidArgumentException('Upload up to 20 MB of images per batch.');
    set_time_limit(120);$added=0;$failed=[];
    foreach($uploads['name'] as $index=>$name){try{$media=wc_media_import($conn,$uploads['tmp_name'][$index],$name,'product',(int)$admin['id']);wc_product_attach_media($conn,(int)$id,(int)$media['id'],(int)$admin['id']);$added++;}catch(Throwable $error){if($conn->inTransaction())$conn->rollBack();$failed[]=basename($name);error_log('Product batch image failed ('.get_class($error).').');}}
    wc_flash($added.' image'.($added===1?'':'s').' added.'.($failed?' Could not add: '.implode(', ',$failed).'. Please check those files.':''),$failed?'danger':'success');
    wc_redirect('/wccms/product.php?id='.(int)$id.'&tab=images');
   }
   else{$mediaId=filter_var($_POST['media_id']??null,FILTER_VALIDATE_INT);$record=$mediaId?wc_cart_query($conn,"SELECT * FROM wc_media WHERE id=? AND profile='product'",[$mediaId])->fetch(PDO::FETCH_ASSOC):null;if(!$record)throw new InvalidArgumentException('Choose a product image.');$media=['id'=>$record['id'],'image'=>json_decode($record['variants_json'],true)['lg']['file']];}
   wc_product_attach_media($conn,(int)$id,(int)$media['id'],(int)$admin['id']);wc_flash('Image added to the gallery.','success');
  }elseif($id&&$action==='gallery'){
   wc_product_save_gallery($conn,(int)$id,$_POST,(int)$admin['id']);wc_flash('Gallery saved.','success');
  }else throw new InvalidArgumentException('Save the product before adding images.');
  wc_redirect('/wccms/product.php?id='.(int)$id.($action==='save'?(($_POST['return_tab']??'')==='sections'?'&tab=sections':''):'&tab=images'));
 }catch(InvalidArgumentException $e){if($conn->inTransaction())$conn->rollBack();wc_flash($e->getMessage(),'danger');if($action==='save')$values=array_merge($values,array_filter($_POST,'is_string'));}
 catch(Throwable $e){if($conn->inTransaction())$conn->rollBack();error_log('Product editor failed ('.get_class($e).'): '.$e->getMessage());wc_flash('The product could not be saved. Please try again.','danger');}
}
$activeTab=(($_SERVER['REQUEST_METHOD']??'GET')==='POST')?(($_POST['action']??'save')==='save'?(($_POST['return_tab']??'')==='sections'?'sections':'main'):'images'):(in_array($_GET['tab']??'',['sections','images'],true)?$_GET['tab']:'main');
$sections=wc_cart_query($conn,'SELECT id,name FROM sections ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$assigned=$id?wc_cart_query($conn,"SELECT sectionid FROM `product-section` WHERE productid=? AND showonweb='Yes'",[$id])->fetchAll(PDO::FETCH_COLUMN):[];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??'save')==='save'&&is_array($_POST['sections']??null))$assigned=array_values(array_filter($_POST['sections'],'is_string'));
wc_page_start($p?'Edit Product':'Add Product',true,$p?(string)$p['name']:null);
$GLOBALS['wc_product_editor_view']=true;
require dirname(__DIR__).'/includes/cms-product-editor.php';
wc_page_end();
