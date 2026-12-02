<?php $attributes=json_decode($item['attributes_json'],true);$selected=json_decode($item['options_json'],true);$messages=json_decode($item['messages_json'],true);$editorId='basket-edit-'.(int)$item['id']; ?>
<article class="card mb-2" data-cart-item="<?=(int)$item['id']?>"><div class="card-body p-3">
<div class="d-flex justify-content-between gap-3"><h2 class="h5 mb-1"><?=wc_e($item['product_name'])?></h2><strong class="money">£<?=wc_cart_decimal((int)$item['unit_pence']*(int)$item['quantity'])?></strong></div>
<p class="text-muted small mb-2">Quantity <?=(int)$item['quantity']?> · £<?=wc_cart_decimal((int)$item['unit_pence'])?> each</p>
<div class="basket-option-grid mb-2"><?php foreach($attributes as $attribute): ?><div class="small"><strong><?=wc_e($attribute['name'])?></strong><br><?=wc_e($attribute['value'])?></div><?php endforeach; ?></div>
<?php foreach($attributes as $attribute): if($attribute['message']!==''): ?><div class="small mb-2"><strong>Card Message</strong><p class="basket-message mb-0"><?=wc_e($attribute['message'])?></p></div><?php endif; endforeach; ?>
<?php $lineAddress=$item['delivery_json']?json_decode($item['delivery_json'],true):null;if(!empty($lineAddress['instructions'])): ?><p class="small mb-2"><strong>Delivery Instructions:</strong> <?=wc_e($lineAddress['instructions'])?></p><?php endif; ?>
<div class="d-flex align-items-center gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" data-basket-edit="<?=$editorId?>">Edit Item</button>
<form method="post"><?php wc_form_token(); ?><input type="hidden" name="action" value="remove"><input type="hidden" name="item_id" value="<?=(int)$item['id']?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form>
<a class="small ms-auto" href="/product/item/<?=(int)$item['product_id']?>">Send Another</a></div>
<dialog class="basket-edit-dialog" id="<?=$editorId?>" aria-labelledby="<?=$editorId?>-title">
<div class="basket-edit-heading"><h2 class="h5 mb-0" id="<?=$editorId?>-title">Edit <?=wc_e($item['product_name'])?></h2><button type="button" class="btn-close" data-basket-close aria-label="Close item editor"></button></div>
<form method="post" class="basket-edit-body">
<?php wc_form_token(); ?><input type="hidden" name="action" value="update"><input type="hidden" name="item_id" value="<?=(int)$item['id']?>">
<div class="row g-3 mb-3"><div class="col-4"><label class="form-label d-block">Quantity<input class="form-control" type="number" name="quantity" min="1" max="99" value="<?=(int)$item['quantity']?>" required></label></div><div class="col-8"><label class="form-label d-block">Delivery / Collection Date<input class="form-control" name="delivery_date" placeholder="dd-mm-yyyy" value="<?=wc_e((new DateTimeImmutable($item['delivery_date']))->format('d-m-Y'))?>" required></label></div></div>
<label class="form-label d-block">Delivery or Collection<select name="fulfilment" class="form-select mb-3"><option value="delivery" <?=$item['fulfilment']==='delivery'?'selected':''?>>Delivery</option><option value="collection" <?=$item['fulfilment']==='collection'?'selected':''?>>Collection</option></select></label>
<?php $picker=['initial'=>$lineAddress,'postcode'=>$item['postcode'],'postcode_name'=>'postcode','split'=>true];include __DIR__.'/address-picker.php'; ?>
<?php try{$groups=wc_cart_options($conn,wc_cart_product($conn,(int)$item['product_id']));}catch(InvalidArgumentException $error){$groups=[];echo '<p class="text-danger">This product is no longer available. Please remove it.</p>';} ?>
<div class="basket-option-grid mb-3">
<?php foreach($groups as $groupId=>$group): if(!in_array($group['attr_type'],['A','C'],true))continue; ?><label class="form-label d-block small"><?=wc_e($group['name'])?><select name="options[<?=$groupId?>]" class="form-select mt-1" required><?php foreach($group['choices'] as $choice): ?><option value="<?=(int)$choice['id']?>" <?=(int)($selected[$groupId]??0)===(int)$choice['id']?'selected':''?>><?=wc_e($choice['name'])?> (+£<?=wc_cart_decimal(wc_cart_money((string)($choice['price']??'0.00')))?>)</option><?php endforeach; ?></select></label><?php endforeach; ?>
</div>
<?php foreach($groups as $groupId=>$group): if($group['showtextbox']==='Yes'||!in_array($group['attr_type'],['A','C'],true)): ?><label class="form-label d-block">Card Message<textarea name="messages[<?=$groupId?>]" class="form-control mb-3" maxlength="2000" rows="3"><?=wc_e($messages[$groupId]??'')?></textarea></label><?php endif; endforeach; ?>
<div class="d-flex justify-content-end gap-2"><button type="button" class="btn btn-outline-secondary" data-basket-close>Cancel</button><button class="btn btn-primary">Save Changes</button></div>
</form></dialog>
</div></article>
