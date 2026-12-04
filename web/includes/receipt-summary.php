<?php
$details=json_decode($order['delivery_json'],true);
$receiptItems=wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);
$receiptGroups=$details['deliveries']??[['key'=>'legacy','method'=>$details['method']??'delivery','date'=>$receiptItems[0]['delivery_date']??null,'address'=>($details['method']??'delivery')==='collection'?null:['address1'=>$details['address1']??'','address2'=>$details['address2']??'','town'=>$details['town']??'','postcode'=>$details['postcode']??''],'recipients'=>[$details['recipient_name']??$order['customer_name']],'instructions'=>'','shipping_pence'=>(int)$order['shipping_pence']]];
?>
<link rel="stylesheet" href="/css/basket.css?v=1">
<link rel="stylesheet" href="/css/receipt-print.css?v=1">
<script src="/js/receipt-print.js?v=1" defer></script>
<?php if($order['status']==='pending'): ?><p class="alert alert-info">We are waiting for Stripe to confirm your payment. Please refresh this page shortly.</p><?php endif; ?>
<?php if(wc_order_test_payment($order)): ?><p class="alert alert-warning">Admin payment test — not a customer order. The complete payment was reduced to £1.00.</p><?php endif; ?>
<div class="row g-4" data-receipt-layout>
<aside class="col-lg-5" data-receipt-billing><section class="card"><div class="card-body p-4">
<h2 class="h5">Cardholder’s Details</h2>
<p class="mb-2"><strong><?=wc_e($order['customer_name'])?></strong><br><?=wc_e($order['email'])?><br><?=wc_e($order['phone'])?></p>
<h3 class="h6 mt-3">Billing Address</h3><address class="small"><?php
$billing=isset($details['billing_country'])?array_filter([$details['billing_address1']??'',$details['billing_address2']??'',$details['billing_town']??'',$details['billing_state']??'',$details['billing_postcode']??'',$details['billing_country']]):['Not recorded for this order.'];
echo implode('<br>',array_map('wc_e',$billing)); ?></address>
<hr><h2 class="h5">Payment Summary</h2>
<p class="small">Order reference:<br><strong class="order-reference"><?=wc_e(wc_order_reference($order))?></strong></p>
<p class="small">Status: <strong><?=wc_e(ucwords(str_replace('_',' ',$order['status'])))?></strong><?php if($order['paid_at']): ?><br>Paid: <?=wc_e(wc_local_date($order['paid_at']))?><?php endif; ?></p>
<dl class="row mb-0"><dt class="col-7 fw-normal">Items</dt><dd class="col-5 text-end">£<?=wc_cart_decimal((int)$order['subtotal_pence'])?></dd><dt class="col-7 fw-normal">Carriage Cost</dt><dd class="col-5 text-end">£<?=wc_cart_decimal((int)$order['shipping_pence'])?></dd><?php if($test=wc_order_test_payment($order)): ?><dt class="col-7 fw-normal">Admin Test Adjustment</dt><dd class="col-5 text-end">−£<?=wc_cart_decimal($test['original_total_pence']-100)?></dd><?php endif; ?><dt class="col-7"><?=$order['status']==='pending'?'Total':'Total Paid'?></dt><dd class="col-5 text-end fw-bold">£<?=wc_cart_decimal((int)$order['total_pence'])?></dd>
<?php if((int)$order['refunded_pence']>0): ?><dt class="col-7 fw-normal">Refunded</dt><dd class="col-5 text-end">£<?=wc_cart_decimal((int)$order['refunded_pence'])?></dd><?php endif; ?></dl>
</div></section></aside>
<div class="col-lg-7" data-receipt-deliveries>
<?php foreach($receiptGroups as $index=>$group): ?>
<section class="card mb-3" data-receipt-delivery><div class="card-header p-3">
<h2 class="h5 mb-1"><?=$group['method']==='delivery'?'Delivery':'Collection'?> <?=$index+1?><?php if($group['date']): ?> · <?=wc_e(wc_local_date($group['date'],false))?><?php endif; ?></h2>
<?php if($group['address']): ?><p class="small mb-0"><?=wc_e(implode(', ',$group['recipients']))?><br><?=wc_e(wc_address_label($group['address']))?></p><?php endif; ?></div>
<div class="card-body p-3">
<?php foreach($receiptItems as $item): $snapshot=json_decode($item['delivery_json']??'null',true);if(isset($details['deliveries'])&&($snapshot['key']??'')!==$group['key'])continue;$attributes=json_decode($item['attributes_json'],true)??[]; ?>
<article class="border rounded p-3 mb-2" data-receipt-item><div class="d-flex justify-content-between gap-3"><h3 class="h5 mb-1"><?=wc_e($item['product_name'])?></h3><strong class="money">£<?=wc_cart_decimal((int)$item['quantity']*(int)$item['unit_pence'])?></strong></div>
<p class="small text-muted mb-2">Quantity <?=(int)$item['quantity']?> · £<?=wc_cart_decimal((int)$item['unit_pence'])?> each</p>
<div class="basket-option-grid mb-2"><?php foreach($attributes as $attribute): ?><div class="small"><strong><?=wc_e($attribute['name'])?></strong><br><?=wc_e($attribute['value'])?></div><?php endforeach; ?></div>
<?php foreach($attributes as $attribute): if(($attribute['message']??'')!==''): ?><div class="small mb-2"><strong>Card Message</strong><p class="basket-message mb-0"><?=wc_e($attribute['message'])?></p></div><?php endif; endforeach; ?>
<?php if(!empty($snapshot['line_instructions'])): ?><p class="small mb-0"><strong>Delivery Instructions<?=!empty($snapshot['recipient_name'])?' — '.wc_e($snapshot['recipient_name']):''?>:</strong><br><?=nl2br(wc_e($snapshot['line_instructions']))?></p><?php endif; ?>
</article><?php endforeach; ?>
<?php if(($group['instructions']??'')!==''): ?><p class="small mb-0"><strong>Shared Delivery Notes</strong><br><?=nl2br(wc_e($group['instructions']))?></p><?php endif; ?>
</div><div class="card-footer d-flex justify-content-between small"><strong>Carriage Cost</strong><strong>£<?=wc_cart_decimal((int)$group['shipping_pence'])?></strong></div>
</section><?php endforeach; ?>
</div></div>

<?php require_once dirname(__DIR__,2).'/private/commerce/receipt-company.php';$receiptCompanyLines=wc_receipt_company_lines($conn); ?>
<?php if($receiptCompanyLines): ?><footer class="border-top mt-4 pt-3 small text-muted" data-receipt-company><?=implode('<br>',array_map('wc_e',$receiptCompanyLines))?></footer><?php endif; ?>
