<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'orders.view');
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$order=$id?wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC):false;
if(!$order){http_response_code(404);exit('Order not found.');}
$details=json_decode($order['delivery_json'],true);
$refunds=wc_cart_query($conn,'SELECT * FROM wc_refunds WHERE order_id=? ORDER BY id DESC',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);
wc_page_start('Order '.substr($order['public_id'],0,12),true);
?>
<div class="row g-4"><div class="col-lg-8"><section class="card mb-3"><div class="card-body p-4"><p class="order-reference"><?=wc_e($order['public_id'])?></p><p>Status: <strong><?=wc_e(str_replace('_',' ',$order['status']))?></strong></p><h2 class="h5"><?=wc_e($order['customer_name'])?></h2><p><?=wc_e($order['email'])?><br><?=wc_e($order['phone'])?></p><?php wc_order_address_blocks($details); ?></div></section>
<?php foreach(wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=?',[$order['id']])->fetchAll(PDO::FETCH_ASSOC) as $item): ?><section class="card mb-3"><div class="card-body p-4"><h2 class="h5"><?=wc_e($item['product_name'])?> × <?=(int)$item['quantity']?></h2><p>£<?=wc_cart_decimal((int)$item['unit_pence'])?> each · <?=wc_e(wc_local_date($item['delivery_date'],false))?> · <?=wc_e($item['postcode'])?></p><?php foreach(json_decode($item['attributes_json'],true) as $attribute): ?><p class="small"><?=wc_e($attribute['name'])?>: <?=wc_e($attribute['value'])?></p><?php if($attribute['message']!==''): ?><p class="message small"><?=wc_e($attribute['message'])?></p><?php endif; endforeach; ?></div></section><?php endforeach; ?>
</div><aside class="col-lg-4"><div class="card"><div class="card-body p-4"><p>Items: £<?=wc_cart_decimal((int)$order['subtotal_pence'])?></p><p>Delivery: £<?=wc_cart_decimal((int)$order['shipping_pence'])?></p><h2 class="h4">Total £<?=wc_cart_decimal((int)$order['total_pence'])?></h2><p>Refunded: £<?=wc_cart_decimal((int)$order['refunded_pence'])?></p><?php if(in_array($order['status'],['paid','partially_refunded','refunded'],true)): ?><a class="btn btn-sm btn-outline-secondary cms-action-button" href="resend-receipt.php?id=<?=(int)$order['id']?>" title="Resend Receipt" aria-label="Resend Receipt"><i class="fas fa-envelope" aria-hidden="true"></i></a><?php endif; ?>
</div></div></aside></div>
<h2 class="h4 mt-4">Refund history</h2><?php if(!$refunds): ?><p>No refunds requested.</p><?php else: ?><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Amount</th><th>Status</th><th>Reason</th></tr></thead><tbody><?php foreach($refunds as $refund): ?><tr><td><?=wc_e(wc_local_date($refund['created_at']))?></td><td>£<?=wc_cart_decimal((int)$refund['amount_pence'])?></td><td><?=wc_e($refund['status'])?></td><td><?=wc_e($refund['reason'])?>
</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<h2 class="h4 mt-4">Audit trail</h2><ul class="small"><?php foreach(wc_cart_query($conn,'SELECT action,created_at FROM wc_audit_log WHERE target_type=? AND target_id=? ORDER BY id DESC LIMIT 50',['order',$order['public_id']])->fetchAll(PDO::FETCH_ASSOC) as $entry): ?><li><?=wc_e(wc_local_date($entry['created_at']))?> · <?=wc_e($entry['action'])?></li><?php endforeach; ?></ul>
<?php wc_page_end(); ?>
