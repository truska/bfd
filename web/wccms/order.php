<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'orders.view');
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$order=$id?wc_cart_query($conn,'SELECT o.*,' . wc_checkout_paid_successor_sql() . ' AS has_paid_successor FROM wc_orders o WHERE o.id=?',[$id])->fetch(PDO::FETCH_ASSOC):false;
if(!$order){http_response_code(404);exit('Order not found.');}
$order=wc_with_order_reference($conn,$order);
$details=json_decode($order['delivery_json'],true);
$historyReady=wc_checkout_history_ready($conn);
$attempts=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE cart_id=? ORDER BY cart_version,id',[$order['cart_id']])->fetchAll(PDO::FETCH_ASSOC);
$histories=$historyReady?wc_checkout_histories($conn,array_column($attempts,'id')):[];
require_once dirname(__DIR__,2).'/private/commerce/checkout-history-view.php';
$refunds=wc_cart_query($conn,'SELECT * FROM wc_refunds WHERE order_id=? ORDER BY id DESC',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);
wc_page_start('Order '.wc_order_reference($order),true);
?>
<div class="row g-4"><div class="col-lg-8"><section class="card mb-3"><div class="card-body p-4"><p class="order-reference"><?=wc_e(wc_order_reference($order))?></p><p>Payment Status: <strong><?=wc_e(wc_checkout_status_label($order,$histories[$order['id']]??[]))?></strong></p><h2 class="h5"><?=wc_e($order['customer_name'])?></h2><p><?=wc_e($order['email'])?><br><?=wc_e($order['phone'])?></p><?php wc_order_address_blocks($details); ?></div></section>
<?php foreach(wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=?',[$order['id']])->fetchAll(PDO::FETCH_ASSOC) as $item): ?><section class="card mb-3"><div class="card-body p-4"><h2 class="h5"><?=wc_e($item['product_name'])?> × <?=(int)$item['quantity']?></h2><p>£<?=wc_cart_decimal((int)$item['unit_pence'])?> each · <?=wc_e(wc_local_date($item['delivery_date'],false))?> · <?=wc_e($item['postcode'])?></p><?php foreach(json_decode($item['attributes_json'],true) as $attribute): ?><p class="small"><?=wc_e($attribute['name'])?>: <?=wc_e($attribute['value'])?></p><?php if($attribute['message']!==''): ?><p class="message small"><?=wc_e($attribute['message'])?></p><?php endif; endforeach; ?></div></section><?php endforeach; ?>
</div><aside class="col-lg-4"><div class="card"><div class="card-body p-4"><p>Items: £<?=wc_cart_decimal((int)$order['subtotal_pence'])?></p><p>Delivery: £<?=wc_cart_decimal((int)$order['shipping_pence'])?></p><?php if($test=wc_order_test_payment($order)): ?><p class="alert alert-warning">Admin payment test — not a customer order.<br>Test adjustment: −£<?=wc_cart_decimal($test['original_total_pence']-100)?></p><?php endif; ?><h2 class="h4">Total £<?=wc_cart_decimal((int)$order['total_pence'])?></h2><p>Refunded: £<?=wc_cart_decimal((int)$order['refunded_pence'])?></p><?php if(in_array($order['status'],['paid','partially_refunded','refunded'],true)): ?><a class="btn btn-sm btn-outline-secondary cms-action-button" href="resend-receipt.php?id=<?=(int)$order['id']?>" title="Resend Receipt" aria-label="Resend Receipt"><i class="fas fa-envelope" aria-hidden="true"></i></a><?php endif; ?>
</div></div></aside></div>
<?php if(in_array($order['status'],['paid','partially_refunded','refunded'],true)): ?>
<section class="card mt-4"><div class="card-body p-4"><h2 class="h4">Delivery Jobs</h2>
<?php if(wc_fulfilment_ready($conn)): $deliveryItems=wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);$deliveryGroups=wc_order_deliveries($order,$deliveryItems);$deliveryJobs=wc_order_jobs($conn,(int)$order['id']); ?>
<p><a class="btn btn-primary" href="delivery-notes.php?order=<?=(int)$order['id']?>">Print Delivery Notes / Manage Progress</a></p>
<?php foreach($deliveryGroups as $group): $job=$deliveryJobs[$group['key']]??[]; ?><div class="border rounded p-3 mb-2"><div class="d-flex justify-content-between gap-2 flex-wrap"><strong><?=$group['method']==='collection'?'Collection':'Delivery'?> <?=(int)$group['number']?> · <?=wc_e(wc_local_date($group['date'],false))?></strong><span><?=wc_e(wc_job_statuses()[$job['status']??'not_started'])?></span></div><p class="small my-2"><?=wc_e($group['address']?wc_address_label($group['address']):'Collect From Shop')?></p><a href="delivery-notes.php?order=<?=(int)$order['id']?>&amp;delivery=<?=wc_e($group['key'])?>">Open Job / Print This Note</a><?php if($job['completed_at']??null): ?><p class="small mt-2 mb-0">Completed <?=wc_e(wc_local_date($job['completed_at']))?></p><?php endif; ?></div><?php endforeach; ?>
<?php else: ?><p class="alert alert-warning">Delivery jobs require the fulfilment database update.</p><?php endif; ?>
</div></section><?php endif; ?>
<?php wc_render_checkout_history($order,$attempts,$histories);if(!$historyReady)echo '<p class="alert alert-warning">Checkout cancellation tracking requires its database update.</p>'; ?>
<h2 class="h4 mt-4">Refund history</h2><?php if(!$refunds): ?><p>No refunds requested.</p><?php else: ?><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Amount</th><th>Status</th><th>Reason</th></tr></thead><tbody><?php foreach($refunds as $refund): ?><tr><td><?=wc_e(wc_local_date($refund['created_at']))?></td><td>£<?=wc_cart_decimal((int)$refund['amount_pence'])?></td><td><?=wc_e($refund['status'])?></td><td><?=wc_e($refund['reason'])?>
</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<h2 class="h4 mt-4">Audit trail</h2><ul class="small"><?php foreach(wc_cart_query($conn,'SELECT action,created_at FROM wc_audit_log WHERE target_type=? AND target_id IN (SELECT public_id FROM wc_orders WHERE cart_id=?) ORDER BY id DESC LIMIT 100',['order',$order['cart_id']])->fetchAll(PDO::FETCH_ASSOC) as $entry): ?><li><?=wc_e(wc_local_date($entry['created_at']))?> · <?=wc_e($entry['action'])?></li><?php endforeach; ?></ul>
<?php wc_page_end(); ?>
