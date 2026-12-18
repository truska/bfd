<?php
if(wc_multi_delivery()){include __DIR__.'/checkout-buyer.php';return;}
$method=$values['method']??$items[0]['fulfilment'];
$delivery=wc_shipping($conn,$items,'delivery');
$separate=($values['separate_delivery']??(!empty($values['address1'])?'1':'0'))==='1';
$billingCountry=$values['billing_country']??'GB';
?>
<h2 class="h5">Your Contact Details</h2>
<p class="small text-muted">We save your name and contact details as you complete these fields, so we can help if checkout fails. Basket activity, including IP addresses, is retained for 90 days. Card details go directly to Stripe.</p>
<?php foreach(['name'=>['Your Full Name','billing name','text',200],'email'=>['Email Address','email','email',254],'phone'=>['Telephone','tel','tel',40]] as $key=>$field): ?>
<label class="form-label" for="checkout-<?=$key?>"><?=$field[0]?></label><input class="form-control mb-3" id="checkout-<?=$key?>" name="<?=$key?>" type="<?=$field[2]?>" autocomplete="<?=$field[1]?>" required maxlength="<?=$field[3]?>" value="<?=wc_e($values[$key]??'')?>">
<?php endforeach; ?>
<fieldset><legend class="h5 mt-4">Your Billing Address</legend><p class="small text-muted">The buyer’s address. You can buy from anywhere in the world.</p>
<label class="form-label" for="checkout-billing-country">Country</label><select id="checkout-billing-country" class="form-select mb-3" name="billing_country" autocomplete="billing country" required><?php foreach(wc_billing_countries($conn) as $code=>$country): ?><option value="<?=wc_e($code)?>" <?=$billingCountry===$code?'selected':''?>><?=wc_e($country)?></option><?php endforeach; ?></select>
<?php foreach(['billing_address1'=>['Address Line 1','address-line1',200,true],'billing_address2'=>['Address Line 2 (Optional)','address-line2',200,false],'billing_town'=>['Town or City','address-level2',100,true],'billing_state'=>['County / State / Region (Optional)','address-level1',100,false],'billing_postcode'=>['Postcode / ZIP Code','postal-code',20,false]] as $key=>$field): ?>
<label class="form-label" for="checkout-<?=$key?>"><?=$field[0]?></label><input class="form-control mb-3" id="checkout-<?=$key?>" name="<?=$key?>" autocomplete="billing <?=$field[1]?>" maxlength="<?=$field[2]?>" <?=$field[3]?'required':''?> value="<?=wc_e($values[$key]??'')?>" <?=$key==='billing_postcode'?'aria-describedby="billing-delivery-status"':''?>>
<?php endforeach; ?><p id="billing-delivery-status" class="small" role="status" aria-live="polite"></p></fieldset>
<fieldset><legend class="h5 mt-4">Delivery or Collection</legend>
<label class="visually-hidden" for="checkout-method">Delivery Method</label><select id="checkout-method" name="method" class="form-select mb-3"><option value="delivery" <?=$method==='delivery'?'selected':''?>>Delivery — £<?=wc_cart_decimal($delivery)?></option><option value="collection" <?=$method==='collection'?'selected':''?>>Collection — Free</option></select>
<div data-delivery-options><input type="hidden" name="separate_delivery" value="0"><div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="separate_delivery" value="1" id="checkout-separate-delivery" <?=$separate?'checked':''?>><label class="form-check-label" for="checkout-separate-delivery">Deliver to a Different Address</label></div>
<p class="small text-muted" data-same-address-note>We’ll deliver to your billing address. Its postcode must be in our delivery area.</p>
<div data-delivery-fields <?=$separate?'':'hidden'?>>
<label class="form-label" for="checkout-recipient">Recipient Name (If Different)</label><input class="form-control mb-3" id="checkout-recipient" name="recipient_name" maxlength="200" value="<?=wc_e($values['recipient_name']??'')?>" autocomplete="shipping name">
<p class="small text-muted">Delivery is available only to our allowed local UK postcodes.</p>
<?php foreach(['address1'=>['Address Line 1','shipping address-line1'],'address2'=>['Address Line 2 (Optional)','shipping address-line2'],'town'=>['Town','shipping address-level2'],'postcode'=>['Delivery Postcode','shipping postal-code']] as $key=>$field): ?>
<label class="form-label" for="checkout-<?=$key?>"><?=$field[0]?></label><input class="form-control mb-3" id="checkout-<?=$key?>" name="<?=$key?>" autocomplete="<?=$field[1]?>" maxlength="<?=$key==='postcode'?12:200?>" <?=in_array($key,['address1','town','postcode'],true)?'data-delivery-required':''?> value="<?=wc_e($values[$key]??($key==='postcode'?$items[0]['postcode']:''))?>" <?=$key==='postcode'?'aria-describedby="delivery-postcode-status"':''?>>
<?php endforeach; ?><p id="delivery-postcode-status" class="small" role="status" aria-live="polite"></p>
</div></div></fieldset>
