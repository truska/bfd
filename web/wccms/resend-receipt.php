<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/mail/bootstrap.php';
$admin=wc_admin_require($conn,'orders.view');
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$order=$id?wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC):false;
if(!$order){http_response_code(404);exit('Order not found.');}
$eligible=in_array($order['status'],['paid','partially_refunded','refunded'],true);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check('admin');
    try{
        $key=$_POST['request_key']??null;
        if(!is_string($key))throw new InvalidArgumentException('Please reload the resend form.');
        $queueId=wc_mail_resend_receipt($conn,(int)$order['id'],(int)$admin['id'],$key);
        wc_mail_try_flush($conn,$queueId);
        $sent=wc_cart_query($conn,'SELECT status FROM wc_mail_outbox WHERE id=?',[$queueId])->fetchColumn()==='sent';
        wc_flash($sent?'Receipt email sent.':'Receipt email queued for delivery.','success');
        wc_redirect('/wccms/order.php?id='.(int)$order['id']);
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){error_log('Receipt resend failed ('.get_class($error).').');wc_flash('The receipt could not be resent. Please try again.','danger');}
}
wc_page_start('Resend Receipt',true);
$policy=require dirname(__DIR__,2).'/private/mail/policy.php';
?>
<section class="card" style="max-width:700px"><div class="card-body p-4"><p>Order: <strong class="order-reference"><?=wc_e($order['public_id'])?></strong></p><p>Customer: <?=wc_e($order['customer_name'])?> · <?=wc_e($order['email'])?></p>
<p>The receipt uses the latest email layout and includes a new secure link to this order’s receipt.</p>
<?php if($policy['development']): ?><p class="alert alert-info">Development email routing: this receipt will be sent only to <?=wc_e($policy['recipient'])?>.</p><?php endif; ?>
<?php if($eligible): ?><form method="post"><?php wc_form_token('admin'); ?><input type="hidden" name="request_key" value="<?=bin2hex(random_bytes(16))?>"><button type="submit" class="btn btn-primary">Resend Receipt</button></form><?php else: ?><p>No receipt is available until payment has been received.</p><?php endif; ?>
<a class="d-inline-block mt-3" href="order.php?id=<?=(int)$order['id']?>">Back to Order</a></div></section>
<?php wc_page_end(); ?>
