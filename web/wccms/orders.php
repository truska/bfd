<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'orders.view');
$checkoutHistoryReady=wc_checkout_history_ready($conn);
$includeSuperseded=($_GET['include_superseded']??'')==='1';
$canRefund=wc_admin_can($conn,(int)$admin['id'],'orders.refund');
$printView=($_GET['view']??'')==='delivery_notes';
$jobsReady=wc_fulfilment_ready($conn);
$jobStatusSql=$jobsReady?wc_order_job_status_sql():"'not_started'";
$refundView = ($_GET['view'] ?? '') === 'refunds';
if ($refundView) { wc_admin_require($conn, 'orders.refund'); }
$columns = ['order'=>'o.public_id', 'placed'=>'o.created_at', 'customer'=>'o.customer_name', 'email'=>'o.email', 'postcode'=>"CONCAT_WS(' ',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(o.delivery_json, '$.postcode')), ''),COALESCE(JSON_EXTRACT(o.delivery_json, '$.deliveries[*].address.postcode'),''))", 'status'=>'o.status', 'total'=>'o.total_pence', 'refunded'=>'o.refunded_pence'];
$salesJoin=$checkoutHistoryReady?' LEFT JOIN wc_sales_orders sales ON sales.cart_id=o.cart_id':'';
$referenceSql=$checkoutHistoryReady?'COALESCE(sales.reference,o.public_id)':'o.public_id';
$placedSql=$checkoutHistoryReady?'COALESCE(sales.created_at,o.created_at)':'o.created_at';
$columns['order']=$referenceSql;$columns['placed']=$placedSql;
$columns['progress']=$jobStatusSql;
$input = static fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$sort = array_key_exists($input('sort'), $columns) ? $input('sort') : 'placed';
$direction = $input('direction') === 'asc' ? 'asc' : 'desc';
$filters = [];
foreach (['order','placed','customer','email','postcode','status','progress','total','refunded'] as $key) { $filters[$key] = mb_substr($input($key),0,200); }
$dayBounds = wc_local_day_bounds($filters['placed']);
if (!$dayBounds) { $filters['placed']=''; }
$where = $refundView ? ['EXISTS (SELECT 1 FROM wc_refunds r WHERE r.order_id=o.id)'] : [];
$params = [];
if($checkoutHistoryReady&&!$includeSuperseded)$where[]=wc_checkout_representative_sql();
if($printView)$where[]="o.status IN ('paid','partially_refunded')";
if($filters['progress']!==''){$where[]="o.status IN ('paid','partially_refunded','refunded')";if(array_key_exists($filters['progress'],wc_job_statuses())){$where[]=$jobStatusSql.'=?';$params[]=$filters['progress'];}else{$where[]='1=0';}}
if($filters['order']!==''){$where[]='('.$referenceSql.' LIKE ? OR EXISTS (SELECT 1 FROM wc_orders alias_order WHERE alias_order.cart_id=o.cart_id AND alias_order.public_id LIKE ?))';array_push($params,'%'.$filters['order'].'%','%'.$filters['order'].'%');}
foreach (['customer','email'] as $key) {
    if ($filters[$key] !== '') { $where[] = $columns[$key].' LIKE ?'; $params[] = '%'.$filters[$key].'%'; }
}
if ($filters['postcode'] !== '') {
    $where[] = "REPLACE(UPPER(".$columns['postcode']."), ' ', '') LIKE ?";
    $params[] = '%'.str_replace(' ', '', strtoupper($filters['postcode'])).'%';
}
if ($dayBounds) { $where[] = $placedSql.' >= ? AND '.$placedSql.' < ?'; array_push($params, ...$dayBounds); }
if ($filters['status'] !== '') { $where[] = 'o.status=?'; $params[] = $filters['status']; }
foreach (['total','refunded'] as $key) {
    if ($filters[$key] !== '' && preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$filters[$key])) {
        $where[] = $columns[$key].'=?'; $params[] = wc_cart_money($filters[$key]);
    } else { $filters[$key] = ''; }
}
$condition = $where ? ' WHERE '.implode(' AND ',$where) : '';
$count = (int)wc_cart_query($conn,'SELECT COUNT(*) FROM wc_orders o'.$salesJoin.$condition,$params)->fetchColumn();
$perPage = 20;
$pageCount = max(1,(int)ceil($count/$perPage));
$page = min($pageCount,max(1,(int)$input('page')));
$offset = ($page-1)*$perPage;
$salesFields=$checkoutHistoryReady?'sales.reference AS order_reference,sales.created_at AS sales_created_at,':'o.public_id AS order_reference,o.created_at AS sales_created_at,';
$paidAttemptsSql="(SELECT COUNT(*) FROM wc_orders paid_order WHERE paid_order.cart_id=o.cart_id AND paid_order.status IN ('paid','partially_refunded','refunded'))";
$orders=wc_cart_query($conn,'SELECT o.*,'.$salesFields.$jobStatusSql.' AS job_status,'.wc_checkout_paid_successor_sql().' AS has_paid_successor,'.$paidAttemptsSql.' AS paid_attempt_count FROM wc_orders o'.$salesJoin.$condition.' ORDER BY '.$columns[$sort].' '.$direction.', o.id DESC LIMIT '.$perPage.' OFFSET '.$offset,$params)->fetchAll(PDO::FETCH_ASSOC);
$attemptHistories=$checkoutHistoryReady?wc_checkout_histories($conn,array_column($orders,'id')):[];
$statuses=wc_cart_query($conn,'SELECT DISTINCT status FROM wc_orders ORDER BY status')->fetchAll(PDO::FETCH_COLUMN);
$query = array_filter(array_merge($filters,['view'=>$refundView?'refunds':($printView?'delivery_notes':''),'sort'=>$sort,'direction'=>$direction,'include_superseded'=>$includeSuperseded?'1':'']),static fn($value)=>$value!=='');
$link = static fn(array $changes): string => '?'.http_build_query(array_merge($query,$changes));
$heading = static function(string $key,string $label) use($sort,$direction,$link): void {
    $next = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
    echo '<a class="cms-table-sort" href="'.wc_e($link(['sort'=>$key,'direction'=>$next])).'" aria-label="Sort by '.wc_e($label).' '.($next==='asc'?'ascending':'descending').'">'.wc_e($label).'<i class="fas fa-sort'.($sort===$key?($direction==='asc'?'-up':'-down'):'').'" aria-hidden="true"></i></a>';
};
wc_page_start($refundView ? 'Refunds' : ($printView?'Print Delivery Notes':'Orders'),true);
if(!$checkoutHistoryReady)echo '<p class="alert alert-warning">Checkout cancellation explanations require the checkout-history database update.</p>';
if(!$jobsReady)echo '<p class="alert alert-warning">Delivery note printing and job progress require the fulfilment database update.</p>';
?>
<div class="card cms-table-card">
<form method="get" id="orders-filters">
<?php if($refundView||$printView): ?><input type="hidden" name="view" value="<?=$refundView?'refunds':'delivery_notes'?>"><?php endif; ?>
<label class="form-check m-3"><input class="form-check-input" type="checkbox" name="include_superseded" value="1" <?=$includeSuperseded?'checked':''?>> <span class="form-check-label">Show All Checkout Attempts</span></label>
<input type="hidden" name="sort" value="<?=wc_e($sort)?>"><input type="hidden" name="direction" value="<?=wc_e($direction)?>">
<div class="cms-table-toolbar"><div class="d-flex gap-2 flex-wrap" role="group" aria-label="Select Orders on This Page"><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="all" title="Select All Orders on This Page">Select All</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="none" title="Deselect All Orders on This Page">Deselect All</button></div><span><strong><?=number_format($count)?></strong> <?=$refundView?'Refunded Orders':'Orders'?> <span class="cms-selection-count" aria-live="polite"></span></span><div class="d-flex gap-2"><a href="<?=$refundView?'?view=refunds':($printView?'?view=delivery_notes':'?')?>" class="btn btn-sm btn-outline-secondary">Clear Filters</a><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search" aria-hidden="true"></i> Search</button></div></div>
<div class="table-responsive"><table class="table align-middle cms-data-table cms-orders-table" data-cms-table><caption class="visually-hidden"><?=$refundView?'Refunded orders':'Orders'?> with column filters, sorting and row selection</caption><thead><tr>
<th scope="col" class="cms-selection-cell"><input class="form-check-input" type="checkbox" data-select-all aria-label="Select All Orders on This Page"></th>
<?php foreach(['order'=>'Order','placed'=>'Placed','customer'=>'Customer','email'=>'Email Address','postcode'=>'Postcode','status'=>'Payment Status','progress'=>'Job Progress','total'=>'Total','refunded'=>'Refunded'] as $key=>$label): ?>
<th scope="col" <?=$sort===$key?'aria-sort="'.($direction==='asc'?'ascending':'descending').'"':''?>>
<?php $heading($key,$label); ?>
<?php if($key==='progress'): ?><select name="progress" class="form-select form-select-sm cms-table-filter" aria-label="Filter by Job Progress"><option value="">All Job Progress</option><?php foreach(wc_job_statuses() as $code=>$label): ?><option value="<?=wc_e($code)?>" <?=$filters[$key]===$code?'selected':''?>><?=wc_e($label)?></option><?php endforeach; ?></select>
<?php elseif($key==='status'): ?><select name="status" class="form-select form-select-sm cms-table-filter" aria-label="Filter by Status"><option value="">All Statuses</option><?php foreach($statuses as $status): ?><option value="<?=wc_e($status)?>" <?=$filters[$key]===$status?'selected':''?>><?=wc_e(ucwords(str_replace('_',' ',$status)))?></option><?php endforeach; ?></select>
<?php else: ?><input class="form-control form-control-sm cms-table-filter" type="<?=in_array($key,['total','refunded'],true)?'number':'search'?>" name="<?=$key?>" value="<?=wc_e($filters[$key])?>" aria-label="Filter by <?=$label?>" placeholder="<?=$key==='placed'?'DD/MM/YYYY':(in_array($key,['total','refunded'],true)?'Amount (£)':'Search…')?>" <?=in_array($key,['total','refunded'],true)?'min="0" step="0.01"':''?>><?php endif; ?>
</th><?php endforeach; ?>
</tr></thead>
<?php foreach($orders as $order): $reference=wc_order_reference($order);$attemptHistory=$attemptHistories[$order['id']]??[]; ?><tbody class="cms-order-group" data-cms-row-group><tr class="cms-order-data">
<td class="cms-selection-cell"><input class="form-check-input" type="checkbox" data-select-row value="<?=(int)$order['id']?>" aria-label="Select Order <?=wc_e($reference)?>"></td>
<td><?php if((int)$order['paid_attempt_count']>1): ?><span class="badge text-bg-warning mb-1">Multiple Paid Transactions — Review</span><br><?php endif; ?><a class="order-reference" href="order.php?id=<?=(int)$order['id']?>"><?=wc_e($reference)?></a></td>
<td class="text-nowrap"><?=wc_e(wc_local_date($order['sales_created_at']??$order['created_at']))?></td><td><?=wc_e($order['customer_name'])?></td><td><?=wc_e($order['email'])?></td><td class="text-nowrap"><?=wc_e(wc_order_postcodes(json_decode($order['delivery_json'],true)))?></td><td><span class="cms-order-status"><?=wc_e(wc_checkout_status_label($order,$attemptHistory))?></span></td><td><?=in_array($order['status'],['paid','partially_refunded','refunded'],true)&&$jobsReady?wc_e(wc_job_statuses()[$order['job_status']]):'—'?></td><td class="money text-nowrap">£<?=wc_cart_decimal((int)$order['total_pence'])?></td><td class="money text-nowrap">£<?=wc_cart_decimal((int)$order['refunded_pence'])?></td>
</tr><tr class="cms-order-actions"><td colspan="10"><div class="cms-order-actions-bar" role="group" aria-label="Actions for Order <?=wc_e($reference)?>"><?php if($order['status']==='cancelled'): ?><span class="small text-muted me-auto text-start"><?=wc_e(wc_checkout_reason_label($attemptHistory['reason_code']??null))?></span><?php elseif($order['status']==='pending'&&!empty($attemptHistory['last_payment_failed_at'])): ?><span class="small text-muted me-auto text-start">Payment attempt failed · <?=wc_e(wc_local_date($attemptHistory['last_payment_failed_at']))?></span><?php endif; ?><a class="btn btn-sm btn-outline-secondary cms-action-button" href="order.php?id=<?=(int)$order['id']?>" title="View Order" aria-label="View Order <?=wc_e($reference)?>"><i class="fas fa-eye" aria-hidden="true"></i></a><?php if($jobsReady&&in_array($order['status'],['paid','partially_refunded','refunded'],true)): ?> <a class="btn btn-sm btn-outline-secondary cms-action-button" href="delivery-notes.php?order=<?=(int)$order['id']?>" title="Print Delivery Notes" aria-label="Print Delivery Notes <?=wc_e($reference)?>"><i class="fas fa-print" aria-hidden="true"></i></a><?php endif; ?><?php if($canRefund&&in_array($order['status'],['paid','partially_refunded'],true)): ?> <a class="btn btn-sm btn-outline-danger cms-action-button" href="refund-order.php?id=<?=(int)$order['id']?>" title="Refund Order" aria-label="Refund Order <?=wc_e($reference)?>"><i class="fas fa-undo" aria-hidden="true"></i></a><?php endif; ?><?php if(in_array($order['status'],['paid','partially_refunded','refunded'],true)): ?> <a class="btn btn-sm btn-outline-secondary cms-action-button" href="resend-receipt.php?id=<?=(int)$order['id']?>" title="Resend Receipt" aria-label="Resend Receipt <?=wc_e($reference)?>"><i class="fas fa-envelope" aria-hidden="true"></i></a><?php endif; ?></div></td></tr></tbody><?php endforeach; ?>
<?php if(!$orders): ?><tbody><tr><td colspan="10" class="cms-table-empty"><?=$query!==['sort'=>$sort,'direction'=>$direction]?'No Orders Match These Filters.':'No Orders Yet.'?></td></tr></tbody><?php endif; ?>
</table></div>
<div class="cms-table-footer"><div class="d-flex gap-2 flex-wrap" role="group" aria-label="Select Orders on This Page"><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="all" title="Select All Orders on This Page">Select All</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cms-select="none" title="Deselect All Orders on This Page">Deselect All</button></div><span><?=$count?'Showing '.($offset+1).'–'.min($offset+$perPage,$count).' of '.number_format($count):'0 Orders'?></span><nav aria-label="Order Pages" class="d-flex align-items-center gap-3"><?php if($page>1): ?><a class="btn btn-sm btn-outline-secondary" href="<?=wc_e($link(['page'=>$page-1]))?>">Previous</a><?php endif; ?><span>Page <?=$page?> of <?=$pageCount?></span><?php if($page<$pageCount): ?><a class="btn btn-sm btn-outline-secondary" href="<?=wc_e($link(['page'=>$page+1]))?>">Next</a><?php endif; ?></nav></div>
</form></div>
<?php wc_page_end(); ?>
