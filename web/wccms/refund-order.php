<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'orders.refund');
wc_admin_require($conn,'orders.view');
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$order=$id?wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC):false;
if(!$order){http_response_code(404);exit('Order not found.');}
$order=wc_with_order_reference($conn,$order);
$refunds=wc_cart_query($conn,'SELECT * FROM wc_refunds WHERE order_id=? ORDER BY id DESC',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);
$reserved=array_sum(array_map(static fn($refund)=>in_array($refund['status'],['failed','canceled'],true)?0:(int)$refund['amount_pence'],$refunds));
$remaining=max(0,(int)$order['total_pence']-$reserved);
if(($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST'){
    wc_csrf_check('admin');wc_admin_require($conn,'orders.refund');
    try{
        if(($_POST['action']??'')==='retry_refund'){
            $refund=wc_cart_query($conn,"SELECT * FROM wc_refunds WHERE id=? AND order_id=? AND status='requested' AND stripe_refund_id IS NULL",[(int)($_POST['refund_id']??0),$order['id']])->fetch(PDO::FETCH_ASSOC);
            if(!$refund)throw new InvalidArgumentException('This refund is not waiting for confirmation.');
            $_SESSION['wc_refund_review']=['actor'=>(int)$admin['id'],'order_id'=>(int)$order['id'],'amount'=>(int)$refund['amount_pence'],'reason'=>$refund['reason'],'key'=>$refund['request_key']];
            wc_redirect('/wccms/refund.php');
        }
        if(!in_array($order['status'],['paid','partially_refunded'],true)||$remaining<1)throw new InvalidArgumentException('This order has no amount available to refund.');
        $amount=is_string($_POST['amount']??null)?wc_cart_money($_POST['amount']):0;
        $reason=$_POST['reason']??'';
        if(!is_string($reason)||trim($reason)===''||mb_strlen($reason)>500||$amount<1)throw new InvalidArgumentException('Enter a positive amount and a reason for the refund.');
        if($amount>$remaining)throw new InvalidArgumentException('The amount exceeds the available refund balance.');
        $_SESSION['wc_refund_review']=['actor'=>(int)$admin['id'],'order_id'=>(int)$order['id'],'amount'=>$amount,'reason'=>trim($reason),'key'=>bin2hex(random_bytes(32))];
        wc_redirect('/wccms/refund.php');
    }catch(InvalidArgumentException|RuntimeException $error){wc_flash($error instanceof InvalidArgumentException?$error->getMessage():'Enter a valid refund amount, such as 10.00.','danger');}
}
wc_page_start('Refund Order',true);
?>
<div class="d-flex gap-2 mb-4"><a class="btn btn-sm btn-outline-secondary" href="/wccms/orders.php">Back to Orders</a><a class="btn btn-sm btn-outline-secondary" href="order.php?id=<?=(int)$order['id']?>">View Order</a></div>
<div class="card" style="max-width:700px"><div class="card-body p-4">
<h2 class="h5">Full or Partial Refund</h2><p class="order-reference"><?=wc_e(wc_order_reference($order))?></p><p>Customer: <strong><?=wc_e($order['customer_name'])?></strong></p>
<div class="d-flex gap-4 flex-wrap mb-4"><span>Order Total: <strong>£<?=wc_cart_decimal((int)$order['total_pence'])?></strong></span><span>Refunded: <strong>£<?=wc_cart_decimal((int)$order['refunded_pence'])?></strong></span><span>Available: <strong>£<?=wc_cart_decimal($remaining)?></strong></span></div>
<?php if(in_array($order['status'],['paid','partially_refunded'],true)&&$remaining>0): ?>
<form method="post"><?php wc_form_token('admin'); ?><div class="mb-3"><label class="form-label" for="refund-amount">Amount (£)</label><input id="refund-amount" class="form-control" type="number" name="amount" min="0.01" max="<?=wc_cart_decimal($remaining)?>" step="0.01" required value="<?=wc_cart_decimal($remaining)?>"></div><div class="mb-3"><label class="form-label" for="refund-reason">Reason</label><textarea id="refund-reason" class="form-control" name="reason" maxlength="500" required></textarea></div><button class="btn btn-outline-danger">Review Refund</button></form>
<?php else: ?><p class="mb-0">No further refund is currently available for this order.</p><?php endif; ?>
</div></div>
<?php foreach($refunds as $refund): if($refund['status']==='requested'&&!$refund['stripe_refund_id']): ?>
<div class="card mt-3" style="max-width:700px"><div class="card-body p-4"><h2 class="h6">Refund Awaiting Confirmation</h2><p>£<?=wc_cart_decimal((int)$refund['amount_pence'])?> · <?=wc_e(wc_local_date($refund['created_at']))?></p><p class="message"><?=wc_e($refund['reason'])?></p><form method="post"><?php wc_form_token('admin'); ?><input type="hidden" name="action" value="retry_refund"><input type="hidden" name="refund_id" value="<?=(int)$refund['id']?>"><button class="btn btn-outline-danger">Retry Confirmation</button></form></div></div>
<?php endif; endforeach; ?>
<?php wc_page_end(); ?>
