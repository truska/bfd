<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST');http_response_code(405);exit('Please use the product page.');}
wc_csrf_check();
$cart=wc_current_cart($conn);
$productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if($productId===false){http_response_code(400);exit('Please choose a valid product.');}
$input=['fulfilment'=>$_POST['fulfilment']??'delivery','quantity'=>$_POST['proquan']??null,'postcode'=>$_POST['postcodecheck']??'','delivery_date'=>$_POST['devdate']??null,'options'=>$_POST['options']??[],'messages'=>$_POST['messages']??[]];
foreach(['address_token','delivery_address1','delivery_address2','delivery_address3','delivery_town','recipient_name','instructions'] as $field)$input[$field]=$_POST[$field]??'';
try{
    wc_store_add($conn,$cart,$productId,$input);
    unset($_SESSION['cart_form']);wc_flash('Your item has been added to the basket.','success');wc_redirect('/cart');
}catch(InvalidArgumentException $error){wc_activity_record($conn,(int)$cart['id'],'buy_rejected',['product_id'=>$productId,'code'=>wc_activity_validation_code($error)]);$_SESSION['cart_form']=['product_id'=>$productId,'error'=>$error->getMessage(),'values'=>$input];}
catch(Throwable $error){wc_activity_record($conn,(int)$cart['id'],'server_error',['product_id'=>$productId,'code'=>'basket_add_failed']);error_log('New basket insert failed ('.get_class($error).', '.$error->getCode().').');$_SESSION['cart_form']=['product_id'=>$productId,'error'=>'We could not add this item. Please try again.','values'=>$input];}
wc_redirect('/product/item/'.$productId);
