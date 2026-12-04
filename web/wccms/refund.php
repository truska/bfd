<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'orders.refund');$review=$_SESSION['wc_refund_review']??null;
if(!$review||$review['actor']!==(int)$admin['id'])wc_redirect('/wccms/orders.php');
$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$review['order_id']])->fetch(PDO::FETCH_ASSOC);
if(!$order){http_response_code(404);exit;}
$order=wc_with_order_reference($conn,$order);
if($_SERVER['REQUEST_METHOD']==='POST'){
    wc_csrf_check('admin');
    try{
        $refund=wc_refund($conn,(int)$admin['id'],(int)$order['id'],$review['amount'],$review['reason'],$review['key']);
        unset($_SESSION['wc_refund_review']);wc_flash('Refund status: '.$refund['status'].'.','success');wc_redirect('/wccms/refund-order.php?id='.$order['id']);
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){
        error_log('Refund attempt failed ('.get_class($error).', '.$error->getCode().').');
        $status=wc_cart_query($conn,'SELECT status FROM wc_refunds WHERE request_key=?',[$review['key']])->fetchColumn();
        if($status==='failed'){unset($_SESSION['wc_refund_review']);wc_flash('The refund was unsuccessful. Review the order before trying again.','danger');wc_redirect('/wccms/refund-order.php?id='.$order['id']);}
        wc_flash('Stripe has not confirmed this refund. Retry here with the same request; do not create another refund for the same amount.','danger');
    }
}
wc_page_start('Confirm test refund',true);
?>
<div class="card" style="max-width:650px"><div class="card-body p-4"><p>Order: <span class="order-reference"><?=wc_e(wc_order_reference($order))?></span></p><p>Customer: <?=wc_e($order['customer_name'])?></p><p class="h3">Refund £<?=wc_cart_decimal($review['amount'])?></p><p class="message mt-3"><?=wc_e($review['reason'])?></p><p>This sends a refund request to Stripe for this test payment.</p><form method="post"><?php wc_form_token('admin'); ?><button class="btn btn-danger">Confirm refund</button> <a class="btn btn-outline-secondary" href="/wccms/refund-order.php?id=<?=(int)$order['id']?>">Go back</a></form></div></div>
<?php wc_page_end(); ?>
