<?php
$pickerInitial=$picker['initial']??null;
$pickerToken=$picker['token']??($pickerInitial?'keep':'');
$pickerPostcode=$picker['postcode']??($pickerInitial['postcode']??'');
$pickerName=$picker['postcode_name']??'postcode';$pickerId=$picker['postcode_id']??('delivery-postcode-'.bin2hex(random_bytes(3)));
$pickerDialogId=$pickerId.'-manual-dialog';
$pickerExisting=[];$pickerCart=wc_current_cart($conn);
foreach(wc_items($conn,(int)$pickerCart['id']) as $saved){if($saved['delivery_json']){$a=json_decode($saved['delivery_json'],true);if(is_array($a))$pickerExisting['existing:'.$saved['id']]=$a;}}
?>
<?php if(empty($GLOBALS['wc_address_picker_styles'])): $GLOBALS['wc_address_picker_styles']=true; ?><link rel="stylesheet" href="/css/address-picker.css?v=3"><?php endif; ?>
<div class="<?=!empty($picker['split'])?'buy-address-grid':''?>" data-address-picker data-initial="<?=wc_e(wc_json($pickerInitial))?>" data-existing="<?=wc_e(wc_json($pickerExisting))?>">
<div class="address-search-panel"><label class="form-label d-block" for="<?=wc_e($pickerId)?>">Delivery Postcode</label>
<div class="input-group mb-2 postcode-input-group"><input class="form-control" id="<?=wc_e($pickerId)?>" name="<?=wc_e($pickerName)?>" data-address-postcode autocomplete="shipping postal-code" maxlength="12" required value="<?=wc_e($pickerPostcode)?>"><button type="button" class="btn btn-outline-secondary" data-find-address aria-label="Check delivery postcode and find addresses" title="Check Postcode"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="6"></circle><path d="m15 15 6 6"></path></svg></button></div>
</div><div class="address-entry-panel"><div data-address-results hidden><label class="form-label d-block" data-address-select-label>Select Delivery Address</label>
<select name="address_token" class="form-select mb-2" data-address-choice>
<option value="">Select an Address</option>
<?php if($pickerInitial): ?><option value="<?=wc_e($pickerToken)?>" selected><?=wc_e(wc_address_label($pickerInitial))?></option><?php endif; ?>
<?php foreach($pickerExisting as $token=>$address): ?><option value="<?=wc_e($token)?>">Use Basket Address: <?=wc_e(wc_address_label($address))?></option><?php endforeach; ?>
<option value="manual" <?=$pickerToken==='manual'?'selected':''?>>Enter Address Manually</option></select>
<button type="button" class="btn btn-link p-0 small mb-3" data-more-addresses hidden>More Addresses</button>
</div><button type="button" class="btn btn-outline-secondary btn-sm mb-3" data-enter-address-manually hidden>Enter Address Manually</button><p class="small text-muted" data-address-placeholder>Check your postcode to find an address or enter it manually.</p><div data-address-fields-home><fieldset data-selected-address hidden><legend class="h6">Delivery Address</legend>
<?php foreach(['address1'=>'Address Line 1','address2'=>'Address Line 2 (Optional)','address3'=>'Address Line 3 (Optional)','town'=>'Town'] as $field=>$label): ?>
<label class="form-label d-block"><?=$label?><input class="form-control mb-2" data-address-field="<?=$field?>" name="delivery_<?=$field?>" maxlength="<?=$field==='town'?100:200?>" value="<?=wc_e($pickerInitial[$field]??'')?>" autocomplete="off"></label>
<?php endforeach; ?>
<label class="form-label d-block">Postcode<input class="form-control mb-2" data-dialog-postcode autocomplete="shipping postal-code" maxlength="12" value="<?=wc_e($pickerPostcode)?>"></label>
<p class="small" data-dialog-postcode-status role="status" aria-live="polite"></p>
<?php if(empty($picker['external_recipient'])): ?><label class="form-label d-block">Recipient Name<input name="recipient_name" class="form-control mb-2" data-recipient maxlength="200" autocomplete="shipping name" value="<?=wc_e($pickerInitial['recipient_name']??'')?>"></label><?php endif; ?>
</fieldset></div>
<div data-line-notes hidden><label class="form-label d-block">Delivery Instructions for This Item (Optional)<textarea name="instructions" class="form-control" rows="3" maxlength="2000" data-line-instructions placeholder="Instructions for delivering this item, separate from the card message."><?=wc_e($pickerInitial['instructions']??'')?></textarea></label>
</div>
</div>
<div class="small address-summary-row" data-manual-summary hidden><p data-manual-summary-text></p><button type="button" class="btn btn-sm btn-outline-secondary" data-edit-manual aria-label="Edit delivery address">Edit</button></div>
<div class="address-area-info"><p class="small" data-address-status role="status" aria-live="polite"></p>
<p class="small text-muted" data-eligible-postcodes><strong>We Deliver To:</strong> <?=wc_e(implode(', ', wc_delivery_postcodes($conn)))?>.</p>
</div>
<dialog class="address-dialog" id="<?=wc_e($pickerDialogId)?>" aria-labelledby="<?=wc_e($pickerDialogId)?>-title" data-manual-dialog>
<div class="address-dialog-header"><h3 class="h5 mb-0" id="<?=wc_e($pickerDialogId)?>-title">Enter Delivery Address</h3><button class="btn-close" type="button" aria-label="Close manual address entry" data-cancel-manual></button></div>
<div class="address-dialog-body" data-manual-body><p class="alert alert-info small" data-address-lookup-message hidden>Sorry, we could not find your postcode. Please enter your address below.</p></div>
<div class="address-dialog-footer"><button type="button" class="btn btn-outline-secondary" data-cancel-manual>Cancel</button><button type="button" class="btn btn-primary" data-save-manual>Save Address</button></div>
</dialog>
</div>
