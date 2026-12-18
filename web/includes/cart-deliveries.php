<?php
$cart=wc_current_cart($conn);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check();
    try{
        if(($_POST['action']??'')==='instructions'){
            if(!is_string($_POST['group_key']??null)||!is_string($_POST['instructions']??null))throw new InvalidArgumentException('Please check delivery instructions.');
            wc_delivery_instructions($conn,$cart,$_POST['group_key'],$_POST['instructions']);wc_flash('Shared delivery notes saved.','success');
        }else{
            $id=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new InvalidArgumentException('Please select a basket item.');
            if(($_POST['action']??'')==='remove'){wc_store_remove($conn,$cart,$id);wc_flash('Item removed.','success');}
            elseif(($_POST['action']??'')==='update'){
                $item=wc_cart_query($conn,'SELECT * FROM wc_cart_items WHERE id=? AND cart_id=?',[$id,$cart['id']])->fetch(PDO::FETCH_ASSOC);if(!$item)throw new InvalidArgumentException('Basket item not found.');
                $input=['fulfilment'=>$_POST['fulfilment']??'delivery','quantity'=>$_POST['quantity']??null,'postcode'=>$_POST['postcode']??'','delivery_date'=>$_POST['delivery_date']??null,'options'=>$_POST['options']??[],'messages'=>$_POST['messages']??[]];
                foreach(['address_token','delivery_address1','delivery_address2','delivery_address3','delivery_town','recipient_name','instructions'] as $key)if(array_key_exists($key,$_POST))$input[$key]=$_POST[$key];
                wc_store_add($conn,$cart,(int)$item['product_id'],$input,$id);wc_flash('Basket updated.','success');
            }else{throw new InvalidArgumentException('Unknown basket action.');}
        }
    }catch(InvalidArgumentException $error){wc_activity_record($conn,(int)$cart['id'],'validation_failed',['code'=>wc_activity_validation_code($error)]);wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){wc_activity_record($conn,(int)$cart['id'],'server_error',['code'=>'basket_update_failed']);error_log('Delivery basket update failed ('.get_class($error).').');wc_flash('We could not update the basket. Please try again.','danger');}
    wc_redirect('/cart');
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&empty($_SESSION['wc_activity_viewed'][(int)$cart['id']])){wc_activity_record($conn,(int)$cart['id'],'basket_viewed');$_SESSION['wc_activity_viewed'][(int)$cart['id']]=true;}
$items=wc_items($conn,(int)$cart['id']);$values=$_SESSION['wc_checkout_values']??[];wc_page_start('Your Basket');
if(!$items){echo '<p>Your basket is empty.</p><a href="/flowers-by-reids" class="btn btn-primary">Browse Flowers</a>';wc_page_end();return;}
$deliveryGroups=wc_delivery_groups($conn,$items,false);$itemMap=array_column($items,null,'id');$shipping=array_sum(array_column($deliveryGroups,'shipping_pence'));
?>
<p>One delivery fee per address and date. Items going together share a fee. Collection is free.</p>
<link rel="stylesheet" href="/css/basket.css?v=1">
<div class="row g-4"><div class="col-lg-7">
<?php foreach($deliveryGroups as $index=>$deliveryGroup): ?>
<section class="card mb-4" data-delivery-group="<?=wc_e($deliveryGroup['key'])?>"><div class="card-header p-3"><div class="d-flex justify-content-between gap-3"><h2 class="h5 mb-1"><?=$deliveryGroup['method']==='delivery'?'Delivery':'Collection'?> <?=$index+1?> · <?=wc_e(wc_local_date($deliveryGroup['date'],false))?></h2></div>
<?php if($deliveryGroup['method']==='delivery'): if($deliveryGroup['address']): ?><p class="small mb-0"><?=wc_e(implode(', ',$deliveryGroup['recipients']))?><br><?=wc_e(wc_address_label($deliveryGroup['address']))?></p><?php else: ?><p class="text-danger mb-0">Please edit the item below to complete its delivery address.</p><?php endif; endif; ?></div><div class="card-body p-3">
<?php foreach($deliveryGroup['items'] as $reference): $item=$itemMap[$reference['id']];include __DIR__.'/cart-delivery-item.php'; endforeach; ?>
<?php if($deliveryGroup['address']): ?><form method="post"><input type="hidden" name="action" value="instructions"><input type="hidden" name="group_key" value="<?=wc_e($deliveryGroup['key'])?>"><?php wc_form_token(); ?><label class="form-label d-block">Shared Delivery Notes (Optional)<textarea class="form-control mt-2" name="instructions" maxlength="2000" rows="2" placeholder="For example: ring the doorbell or leave with reception."><?=wc_e($deliveryGroup['instructions'])?></textarea></label><button class="btn btn-sm btn-outline-secondary" type="submit">Save Instructions</button></form><?php endif; ?>
</div><div class="card-footer d-flex justify-content-between small"><strong>Carriage Cost</strong><strong>£<?=wc_cart_decimal($deliveryGroup['shipping_pence'])?></strong></div></section><?php endforeach; ?></div>
<aside class="col-lg-5"><section class="card"><div class="card-body p-4"><h2 class="h4">Basket Total</h2><p>Items <strong class="float-end">£<?=wc_cart_decimal(wc_cart_subtotal($items))?></strong></p><p>Delivery <strong class="float-end">£<?=wc_cart_decimal($shipping)?></strong></p><p class="h4">Total <span class="float-end">£<?=wc_cart_decimal(wc_cart_subtotal($items)+$shipping)?></span></p><hr>
<form method="post" action="/checkout.php" data-checkout-details data-grouped="1"><?php wc_form_token();include __DIR__.'/checkout-buyer.php'; ?><button class="btn btn-primary w-100 mt-3" type="submit">Continue to Payment</button></form></div></section></aside></div>
<script src="/js/basket-editor.js?v=1"></script>
<script src="/js/postcode-check.js?v=5"></script><script src="/js/address-picker.js?v=10"></script><script src="/js/billing-address.js?v=2"></script><script src="/js/checkout-details.js?v=4"></script>
<?php wc_page_end(); ?>
