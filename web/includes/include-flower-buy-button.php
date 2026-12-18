<?php
require_once dirname(__DIR__, 2) . '/private/commerce/bootstrap.php';
if (($rowproduct['instock'] ?? '') !== 'Yes') { echo '<p>This product is currently unavailable.</p>'; return; }
$cartProduct = wc_cart_product($conn, (int) $rowproduct['id']);
$cartGroups = wc_cart_options($conn, $cartProduct);
$cartBasePence = wc_cart_base_price($conn, $cartProduct);
wc_csrf_token();
$cartFlash = $_SESSION['cart_form'] ?? null;
$cartValues = [];
$cartError = '';
if (is_array($cartFlash) && ($cartFlash['product_id'] ?? 0) === (int) $rowproduct['id']) {
    $cartValues = $cartFlash['values'];
    $cartError = $cartFlash['error'];
    unset($_SESSION['cart_form']);
}
$escapeCart = static fn($value) => htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cartExcluded = wc_cart_query($conn, "SELECT no_del_date FROM excluded_deliverydates WHERE no_del_date >= CURDATE() AND showonweb = 'Yes'")->fetchAll(PDO::FETCH_COLUMN);
$cartExcluded = array_map(static fn($date) => (new DateTimeImmutable($date))->format('d-m-Y'), $cartExcluded);
?>
<?php if ($cartError !== ''): ?>
<div class="alert alert-danger" role="alert"><?= $escapeCart($cartError) ?></div>
<?php endif; ?>
<script src="/js/basket-activity.js?v=1" defer></script>
<form method="post" action="<?= $escapeCart($baseURL) ?>/cart-add.php" id="product-cart-form" data-base-pence="<?= $cartBasePence ?>" data-excluded-dates="<?= $escapeCart(json_encode($cartExcluded)) ?>">
    <input type="hidden" name="csrf_token" value="<?= $escapeCart(wc_csrf_token()) ?>">
    <input type="hidden" name="product_id" value="<?= (int) $rowproduct['id'] ?>">
    <h3><?= $escapeCart($rowproduct['name']) ?></h3>
    <div class="row mb-3">
        <div class="col-6">From: <strong>£<?= wc_cart_decimal($cartBasePence) ?></strong></div>
        <div class="col-6">You pay: <strong>£<output id="product-unit-price"><?= wc_cart_decimal($cartBasePence) ?></output></strong> each</div>
    </div>
    <div class="buy-options-grid" aria-label="Product Choices">
    <?php foreach($cartGroups as $groupId=>$group): if(!in_array($group['attr_type'],['A','C'],true))continue;
        $optionLabel=['TeddyBear'=>'Teddy Bear','Cards'=>'Card Choice'][$group['name']]??$group['name'];
        $optionImage=parse_url($group['img']??'',PHP_URL_PATH)?:'';
        if(!str_starts_with($optionImage,'/filestore/'))$optionImage='';
    ?>
        <div class="buy-option-card">
            <label class="form-label" for="cart-option-<?=$groupId?>"><?=$escapeCart($optionLabel)?></label>
            <?php if($optionImage): ?><?=wc_product_image_tag($conn,basename($optionImage),$optionLabel,'buy-option-image','120px')?><?php endif; ?>
            <select class="form-select" name="options[<?=$groupId?>]" id="cart-option-<?=$groupId?>" required>
            <?php foreach($group['choices'] as $choice): ?><option value="<?=(int)$choice['id']?>" data-price-pence="<?=wc_cart_money((string)($choice['price']??'0.00'))?>" <?=(string)($cartValues['options'][$groupId]??'')===(string)$choice['id']?'selected':''?>><?=$escapeCart($choice['name'])?><?=(float)$choice['price']>0?' (+£'.wc_cart_decimal(wc_cart_money((string)$choice['price'])).')':''?></option><?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="mb-3"><label class="form-label d-block" for="product-recipient">Recipient Name</label><input id="product-recipient" name="recipient_name" data-product-recipient class="form-control" maxlength="200" autocomplete="shipping name" required value="<?=$escapeCart($cartValues['recipient_name']??'')?>"></div>
    <div class="buy-card-messages">
    <?php foreach($cartGroups as $groupId=>$group): if($group['showtextbox']!=='Yes'&&in_array($group['attr_type'],['A','C'],true))continue; ?>
        <div class="mb-3"><label class="form-label" for="cart-message-<?=$groupId?>"><?=$escapeCart($group['description_txtbox']?:$group['name'])?></label><textarea class="form-control" name="messages[<?=$groupId?>]" id="cart-message-<?=$groupId?>" maxlength="2000" rows="3"><?=$escapeCart($cartValues['messages'][$groupId]??'')?></textarea></div>
    <?php endforeach; ?>
    <?php if(!empty($cardtext)): ?><p class="small"><?=$escapeCart(strip_tags($cardtext))?></p><?php endif; ?>
    </div>
    <div class="row g-3 buy-delivery-row">
        <div class="col-6"><label class="form-label" for="fulfilment">Delivery or Collection</label><select id="fulfilment" name="fulfilment" class="form-select"><option value="delivery" <?=($cartValues['fulfilment']??'delivery')==='delivery'?'selected':''?>>Delivery</option><option value="collection" <?=($cartValues['fulfilment']??'')==='collection'?'selected':''?>>Collection</option></select></div>
        <div class="col-6"><label class="form-label" for="devdate">Delivery / Collection Date</label><input type="text" name="devdate" class="form-control datepicker" id="devdate" aria-describedby="delivery-date-help" placeholder="dd-mm-yyyy" autocomplete="off" required value="<?=$escapeCart($cartValues['delivery_date']??'')?>"></div>
        <div class="col-12"><div class="small mb-0" style="font-size:12px;line-height:1.4;clear:both" id="delivery-date-help"><?=$escapeCart(strip_tags($preftext['product_date_message']??''))?></div></div>
    </div>
    <?php if(wc_multi_delivery()):
        $initial=null;
        if(!empty($cartValues['delivery_address1']))$initial=['address1'=>$cartValues['delivery_address1'],'address2'=>$cartValues['delivery_address2']??'','address3'=>$cartValues['delivery_address3']??'','town'=>$cartValues['delivery_town']??'','postcode'=>$cartValues['postcode']??'','recipient_name'=>$cartValues['recipient_name']??'','instructions'=>$cartValues['instructions']??''];
        $picker=['postcode_name'=>'postcodecheck','postcode_id'=>'postcodecheck','postcode'=>$cartValues['postcode']??'','initial'=>$initial,'token'=>$cartValues['address_token']??'','split'=>true,'external_recipient'=>true];include __DIR__.'/address-picker.php';
    else: ?><label class="form-label" for="postcodecheck">Delivery Postcode</label><input type="text" name="postcodecheck" class="form-control" id="postcodecheck" autocomplete="shipping postal-code" required maxlength="12" value="<?=$escapeCart($cartValues['postcode']??'')?>"><p id="postcodelabel" class="small" role="status"></p><?php endif; ?>
    <?php if (!empty($preftext['product_shipping_message'])): ?><p><?= $escapeCart(strip_tags($preftext['product_shipping_message'])) ?></p><?php endif; ?>
    <div class="row align-items-end">
        <div class="col-5 col-md-3 mb-3">
            <label class="form-label" for="cart-quantity">Quantity</label>
            <input type="number" class="form-control" name="proquan" id="cart-quantity" min="1" max="99" value="<?= $escapeCart($cartValues['quantity'] ?? 1) ?>" required>
        </div>
        <div class="col-7 col-md-6 mb-3"><button id="sbtbtn" type="submit" class="btn btn-info"><i class="fas fa-cart-plus"></i> Add to basket</button></div>
    </div>
</form>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
<script src="<?= $escapeCart($baseURL) ?>/js/postcode-check.js?v=5"></script>
<script src="<?= $escapeCart($baseURL) ?>/js/address-picker.js?v=10"></script>
<script src="<?= $escapeCart($baseURL) ?>/js/product-cart.js?v=3"></script>
