<?php
/** Price-free job sheet. All content originates in immutable order/item snapshots. */
function wc_delivery_note(array $order,array $group,array $job=[]): void {
    $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    $title=$group['method']==='collection'?'Collection':'Delivery';
    $recipients=array_filter($group['recipients']??[]);
    ?>
<article class="delivery-note" data-delivery-note="<?=wc_e($group['key'])?>">
<header class="note-heading"><div><p class="note-brand">Flowers by Reids</p><h2>Picking / <?=$title?> Note</h2></div><div class="note-reference"><strong>Job <?=(int)$group['number']?></strong><br>Order <?=wc_e(wc_order_reference($order))?><br>Placed <?=wc_e(wc_local_date($order['created_at']))?></div></header>
<?php if(wc_order_test_payment($order)): ?><p class="note-warning">ADMIN PAYMENT TEST — NOT A CUSTOMER ORDER</p><?php endif; ?>
<?php if($order['status']==='refunded'): ?><p class="note-warning">FULLY REFUNDED ORDER — CHECK BEFORE FULFILMENT</p><?php endif; ?>
<div class="note-columns"><section><h3>Buyer / Ordered By</h3><p><strong><?=wc_e($order['customer_name'])?></strong><br><?=wc_e($order['phone'])?><br><?=wc_e($order['email'])?></p><?php $billing=array_filter([$details['billing_address1']??'',$details['billing_address2']??'',$details['billing_town']??'',$details['billing_state']??'',$details['billing_postcode']??'',$details['billing_country']??'']);if($billing): ?><p class="note-small">Billing: <?=wc_e(implode(', ',$billing))?></p><?php endif; ?></section>
<section><h3><?=$title?> Details</h3><p class="note-date"><?=wc_e(wc_local_date($group['date']??null,false))?></p><p><strong><?=wc_e(implode(', ',$recipients)?:$order['customer_name'])?></strong><br><?php if($group['address']): ?><?=implode('<br>',array_map('wc_e',array_filter([$group['address']['address1']??'',$group['address']['address2']??'',$group['address']['address3']??'',$group['address']['town']??'',$group['address']['postcode']??''])))?><?php else: ?>Collect From Shop<?php endif; ?></p></section></div>
<section><h3>Products to Prepare</h3>
<?php foreach($group['items'] as $item): $attributes=json_decode($item['attributes_json'],true,512,JSON_THROW_ON_ERROR); ?>
<div class="note-item"><div class="note-item-heading"><span class="note-tick" aria-hidden="true"></span><h4><?=(int)$item['quantity']?> × <?=wc_e($item['product_name'])?></h4></div>
<?php if($item['note_recipient']??''): ?><p class="note-small"><strong>For:</strong> <?=wc_e($item['note_recipient'])?></p><?php endif; ?>
<?php foreach($attributes as $attribute): ?><p class="note-option"><strong><?=wc_e($attribute['name'])?>:</strong> <?=wc_e($attribute['value'])?></p><?php if(($attribute['message']??'')!==''): ?><div class="note-message"><strong>Card Message</strong><p><?=nl2br(wc_e($attribute['message']))?></p></div><?php endif; endforeach; ?>
<?php if($item['note_instructions']??''): ?><p class="note-instructions"><strong>Item Delivery Instructions:</strong><br><?=nl2br(wc_e($item['note_instructions']))?></p><?php endif; ?></div>
<?php endforeach; ?></section>
<?php if($group['instructions']??''): ?><section class="note-shared"><h3>Shared Delivery Instructions</h3><p><?=nl2br(wc_e($group['instructions']))?></p></section><?php endif; ?>
<footer class="note-signoff"><p>Prepared By: ____________________ &nbsp; Checked By: ____________________</p><p><?=$title==='Collection'?'Collected':'Delivered'?> By: ____________________ &nbsp; Date / Time: ____________________</p></footer>
</article>
<?php
}
