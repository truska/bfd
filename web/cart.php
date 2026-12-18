<?php
require_once dirname(__DIR__).'/private/commerce/bootstrap.php';
if(wc_multi_delivery()){require __DIR__.'/includes/cart-deliveries.php';return;}
$cart=wc_current_cart($conn);
if($_SERVER['REQUEST_METHOD']==='POST'){
    wc_csrf_check();
    try{
        $id=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($id===false)throw new InvalidArgumentException('Please choose a basket item.');
        if(($_POST['action']??'')==='remove'){wc_store_remove($conn,$cart,$id);wc_flash('The item has been removed.','success');}
        elseif(($_POST['action']??'')==='update'){
            $item=wc_cart_query($conn,'SELECT * FROM wc_cart_items WHERE id=? AND cart_id=?',[$id,$cart['id']])->fetch(PDO::FETCH_ASSOC);
            if(!$item)throw new InvalidArgumentException('Basket item not found.');
            wc_store_add($conn,$cart,(int)$item['product_id'],['fulfilment'=>$_POST['fulfilment']??'delivery','quantity'=>$_POST['quantity']??null,'postcode'=>$_POST['postcode']??null,'delivery_date'=>$_POST['delivery_date']??null,'options'=>$_POST['options']??[],'messages'=>$_POST['messages']??[]],$id);
            wc_flash('Your basket has been updated.','success');
        }else{throw new InvalidArgumentException('Unknown basket action.');}
    }catch(InvalidArgumentException $error){wc_activity_record($conn,(int)$cart['id'],'validation_failed',['code'=>wc_activity_validation_code($error)]);wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){wc_activity_record($conn,(int)$cart['id'],'server_error',['code'=>'basket_update_failed']);error_log('Basket update failed: '.$error->getCode());wc_flash('We could not update your basket. Please try again.','danger');}
    wc_redirect('/cart');
}
$values=$_SESSION['wc_checkout_values']??[];
if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&empty($_SESSION['wc_activity_viewed'][(int)$cart['id']])){wc_activity_record($conn,(int)$cart['id'],'basket_viewed');$_SESSION['wc_activity_viewed'][(int)$cart['id']]=true;}
$items=wc_items($conn,(int)$cart['id']);wc_page_start('Your basket');
if(!$items){echo '<p>Your basket is empty.</p><a class="btn btn-primary" href="'.wc_e(wc_url('/flowers-by-reids')).'">Browse flowers</a>';wc_page_end();exit;}
?>
<div class="row g-4"><div class="col-lg-7">
<?php foreach($items as $item): $attributes=json_decode($item['attributes_json'],true);$selected=json_decode($item['options_json'],true);$messages=json_decode($item['messages_json'],true); ?>
<article class="card mb-3" data-cart-item="<?= (int)$item['id'] ?>"><div class="card-body p-4">
<div class="d-flex justify-content-between gap-3"><h2 class="h4"><?=wc_e($item['product_name'])?></h2><strong class="money">£<?=wc_cart_decimal((int)$item['unit_pence']*(int)$item['quantity'])?></strong></div>
<p class="text-muted">Quantity <?= (int)$item['quantity'] ?> · £<?=wc_cart_decimal((int)$item['unit_pence'])?> each<br><?=ucfirst($item['fulfilment'])?>: <?=wc_e((new DateTimeImmutable($item['delivery_date']))->format('d-m-Y'))?> · <?=wc_e($item['postcode'])?></p>
<?php foreach($attributes as $attribute): ?><p class="mb-1 small"><strong><?=wc_e($attribute['name'])?>:</strong> <?=wc_e($attribute['value'])?></p><?php if($attribute['message']!==''): ?><p class="message small"><?=wc_e($attribute['message'])?></p><?php endif; endforeach; ?>
<details class="mt-3"><summary>Edit quantity, delivery or options</summary><form method="post" class="mt-3">
<?php wc_form_token(); ?><input type="hidden" name="action" value="update"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
<div class="row"><div class="col-4 mb-3"><label class="form-label">Quantity<input class="form-control" type="number" name="quantity" min="1" max="99" value="<?= (int)$item['quantity'] ?>" required></label></div><div class="col-8 mb-3"><label class="form-label">Delivery date<input class="form-control" name="delivery_date" placeholder="dd-mm-yyyy" value="<?=wc_e((new DateTimeImmutable($item['delivery_date']))->format('d-m-Y'))?>" required></label></div></div>
<label class="form-label">Delivery or collection<select name="fulfilment" class="form-select mb-3"><option value="delivery" <?=$item['fulfilment']==='delivery'?'selected':''?>>Delivery</option><option value="collection" <?=$item['fulfilment']==='collection'?'selected':''?>>Collection</option></select></label>
<label class="form-label" for="postcode-<?= (int)$item['id'] ?>">Postcode</label><input class="form-control mb-3" id="postcode-<?= (int)$item['id'] ?>" name="postcode" value="<?=wc_e($item['postcode'])?>" maxlength="12">
<?php try{$groups=wc_cart_options($conn,wc_cart_product($conn,(int)$item['product_id']));}catch(InvalidArgumentException $error){$groups=[];echo '<p class="text-danger">This product is no longer available. Please remove it.</p>';} ?>
<?php foreach($groups as $groupId=>$group): ?><label class="form-label"><?=wc_e($group['name'])?></label>
<?php if(in_array($group['attr_type'],['A','C'],true)): ?><select name="options[<?=$groupId?>]" class="form-select mb-3" required><?php foreach($group['choices'] as $choice): ?><option value="<?=(int)$choice['id']?>" <?= (int)($selected[$groupId]??0)===(int)$choice['id']?'selected':'' ?>><?=wc_e($choice['name'])?> (+£<?=wc_cart_decimal(wc_cart_money((string)($choice['price']??'0.00')))?>)</option><?php endforeach; ?></select><?php endif; ?>
<?php if($group['showtextbox']==='Yes'||!in_array($group['attr_type'],['A','C'],true)): ?><label class="form-label"><?=wc_e($group['description_txtbox']?:'Message')?></label><textarea name="messages[<?=$groupId?>]" class="form-control mb-3" maxlength="2000"><?=wc_e($messages[$groupId]??'')?></textarea><?php endif; ?>
<?php endforeach; ?><button class="btn btn-primary">Save changes</button></form></details>
<form method="post" class="mt-3"><?php wc_form_token(); ?><input type="hidden" name="action" value="remove"><input type="hidden" name="item_id" value="<?=(int)$item['id']?>"><button class="btn btn-sm btn-outline-danger">Remove item</button></form>
</div></article>
<?php endforeach; ?></div><aside class="col-lg-5"><div class="card summary"><div class="card-body p-4"><h2 class="h4">Basket total</h2><p class="h3 money my-3">£<?=wc_cart_decimal(wc_cart_subtotal($items))?></p><p class="small text-muted">Add your details below, then pay securely on this site.</p><form method="post" action="/checkout.php" data-checkout-details><?php wc_form_token(); include __DIR__.'/includes/checkout-details.php'; ?><p class="fw-semibold">Total: <span data-basket-total data-subtotal="<?=wc_cart_subtotal($items)?>" data-delivery="<?=$delivery?>">£<?=wc_cart_decimal(wc_cart_subtotal($items)+($method==='delivery'?$delivery:0))?></span></p><button class="btn btn-primary w-100">Continue to Payment</button></form><p class="small mt-3 mb-0">Guest checkout — no account required.</p></div></div></aside></div>
<script src="/js/postcode-check.js?v=5"></script><script src="/js/checkout-details.js?v=2"></script>
<?php wc_page_end(); ?>
