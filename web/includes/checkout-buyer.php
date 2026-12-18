<?php
$buyerGroups=wc_delivery_groups($conn,$items,false);
$buyerDeliveryGroups=array_values(array_filter($buyerGroups,static fn($group)=>$group['method']==='delivery'&&$group['address']));
$reuse=$values['billing_delivery_key']??(!isset($values['billing_country'])&&count($buyerDeliveryGroups)===1?$buyerDeliveryGroups[0]['key']:'');
?>
<h2 class="h5">Cardholder’s Details</h2>
<p class="small text-muted">We save your name and contact details as you complete these fields, so we can help if checkout fails. Basket activity, including IP addresses, is retained for 90 days. Card details go directly to Stripe.</p>
<?php foreach(['name'=>['Name','name','text',200],'email'=>['Email Address','email','email',254],'phone'=>['Telephone Number','tel','tel',40]] as $key=>$field): ?><label class="form-label" for="buyer-<?=$key?>"><?=$field[0]?></label><input class="form-control mb-3" id="buyer-<?=$key?>" name="<?=$key?>" type="<?=$field[2]?>" autocomplete="<?=$field[1]?>" required maxlength="<?=$field[3]?>" value="<?=wc_e($values[$key]??'')?>"><?php endforeach; ?>
<label class="form-label" for="billing-delivery-key">Use an Address from This Basket</label><select id="billing-delivery-key" name="billing_delivery_key" class="form-select mb-3" data-billing-reuse><option value="">Enter a Different Billing Address</option><?php foreach($buyerDeliveryGroups as $group): ?><option value="<?=wc_e($group['key'])?>" <?=$reuse===$group['key']?'selected':''?>><?=wc_e(wc_address_label($group['address']))?></option><?php endforeach; ?></select>
<div data-billing-fields data-compact-billing>
<label class="form-label" for="buyer-billing_postcode">Postcode / ZIP Code</label><div class="input-group mb-2"><input class="form-control" id="buyer-billing_postcode" name="billing_postcode" maxlength="20" autocomplete="billing postal-code" value="<?=wc_e($values['billing_postcode']??'')?>"><button type="button" class="btn btn-outline-secondary" data-billing-search aria-label="Find billing address">⌕</button></div>
<p class="small mb-2" data-billing-status role="status" aria-live="polite"></p>
<select class="form-select mb-2" data-billing-choices aria-label="Select billing address" hidden></select>
<button type="button" class="btn btn-link p-0 small mb-2" data-billing-manual>Enter Address Manually / Overseas Address</button>
<div class="small mb-2 d-flex align-items-center gap-2"><span data-billing-summary class="flex-grow-1"></span><button type="button" class="btn btn-sm btn-outline-secondary" data-billing-edit hidden>Edit</button></div>
<dialog class="address-dialog" data-billing-dialog aria-labelledby="billing-dialog-title"><div class="address-dialog-header"><h3 id="billing-dialog-title">Cardholder’s Billing Address</h3><button type="button" class="btn-close" data-billing-cancel aria-label="Close billing address"></button></div><div class="address-dialog-body">
<label class="form-label" for="buyer-country">Country</label><select name="billing_country" id="buyer-country" class="form-select mb-3" autocomplete="billing country" required><?php foreach(wc_billing_countries($conn) as $code=>$label): ?><option value="<?=wc_e($code)?>" <?=($values['billing_country']??'GB')===$code?'selected':''?>><?=wc_e($label)?></option><?php endforeach; ?></select>
<?php foreach(['billing_address1'=>['Address Line 1','address-line1',200,true],'billing_address2'=>['Address Line 2 (Optional)','address-line2',200,false],'billing_town'=>['Town or City','address-level2',100,true],'billing_state'=>['County / State / Region (Optional)','address-level1',100,false]] as $key=>$field): ?><label class="form-label d-block" for="buyer-<?=$key?>"><?=$field[0]?><input class="form-control mb-3" id="buyer-<?=$key?>" name="<?=$key?>" autocomplete="billing <?=$field[1]?>" maxlength="<?=$field[2]?>" <?=$field[3]?'required':''?> value="<?=wc_e($values[$key]??'')?>"></label><?php endforeach; ?>
</div><div class="address-dialog-footer"><button type="button" class="btn btn-outline-secondary" data-billing-cancel>Cancel</button><button type="button" class="btn btn-primary" data-billing-save>Save Address</button></div></dialog>
</div>
<?php // Keep submitted checkout notes across payment retries, without duplicating their editor.
foreach($buyerGroups as $group): if($group['method']!=='delivery'||!$group['address'])continue; ?><input type="hidden" name="delivery_instructions[<?=wc_e($group['key'])?>]" value="<?=wc_e($values['delivery_instructions'][$group['key']]??$group['instructions'])?>"><?php endforeach; ?>
<link rel="stylesheet" href="/css/address-picker.css?v=3">
