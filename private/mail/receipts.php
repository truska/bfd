<?php
require_once dirname(__DIR__).'/order-reference.php';
require_once dirname(__DIR__).'/commerce/receipt-access.php';
require_once __DIR__.'/receipt-body.php';
require_once dirname(__DIR__).'/commerce/receipt-company.php';
function wc_mail_order_receipt(PDO $db,int $orderId,?string $resendKey=null): int {
    if($resendKey!==null&&!preg_match('/^[a-f0-9]{32}$/D',$resendKey))throw new InvalidArgumentException('Invalid resend request.');
    $query=$db->prepare('SELECT * FROM wc_orders WHERE id=?');$query->execute([$orderId]);$order=$query->fetch(PDO::FETCH_ASSOC);
    if(!$order||!in_array($order['status'],['paid','partially_refunded','refunded'],true))throw new InvalidArgumentException('A paid order is required for a receipt.');
    $order=wc_with_order_reference($db,$order);
    $query=$db->prepare('SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id');$query->execute([$orderId]);$items=$query->fetchAll(PDO::FETCH_ASSOC);
    $site=wc_mail_site($db);
    $body=wc_mail_receipt_body($order,$items,wc_receipt_url($order['public_id']));
    $company=wc_receipt_company_lines($db);
    if($company){$body['text'].="\n".implode("\n",$company)."\n";$body['html'].='<div style="border-top:1px solid #e6dfe3;margin-top:24px;padding-top:16px;font-size:12px;line-height:1.5">'.implode('<br>',array_map('wc_mail_escape',$company)).'</div>';}
    return wc_mail_enqueue($db,['to'=>[['email'=>$order['email'],'name'=>$order['customer_name']]],'cc'=>$site['owner']!==''?[$site['owner']]:[],'bcc'=>['bfd@truska.com'],'subject'=>'Payment Receipt — '.wc_order_reference($order),'text'=>$body['text'],'html'=>wc_mail_layout('Payment Receipt',$body['html'],$site['name'])],($resendKey===null?'order-receipt:':'receipt-resend:'.$resendKey.':').$order['public_id'],'receipt');
}

/** A deliberate resend is separate from the automatic, once-only payment receipt. */
function wc_mail_resend_receipt(PDO $db,int $orderId,int $actor,string $requestKey): int {
    if(!preg_match('/^[a-f0-9]{32}$/D',$requestKey))throw new InvalidArgumentException('Invalid resend request.');
    $db->beginTransaction();
    try{
        $order=wc_cart_query($db,'SELECT public_id,status FROM wc_orders WHERE id=? FOR UPDATE',[$orderId])->fetch(PDO::FETCH_ASSOC);
        if(!$order||!in_array($order['status'],['paid','partially_refunded','refunded'],true))throw new InvalidArgumentException('Only paid orders have a receipt to resend.');
        $key='receipt-resend:'.$requestKey.':'.$order['public_id'];
        $existing=wc_cart_query($db,'SELECT id FROM wc_mail_outbox WHERE dedupe_key=?',[$key])->fetchColumn();
        if($existing){$db->commit();return (int)$existing;}
        $id=wc_mail_order_receipt($db,$orderId,$requestKey);
        wc_audit($db,$actor,'order.receipt_resent','order',$order['public_id'],['queue_id'=>$id]);
        $db->commit();return $id;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}

/** One notification per successful Stripe refund, using the receipt's routing policy. */
function wc_mail_refund_notice(PDO $db,int $refundId): int {
    $query=$db->prepare('SELECT r.id AS refund_id,r.status AS refund_status,r.stripe_refund_id,r.amount_pence,o.* FROM wc_refunds r INNER JOIN wc_orders o ON o.id=r.order_id WHERE r.id=?');
    $query->execute([$refundId]);$refund=$query->fetch(PDO::FETCH_ASSOC);
    if(!$refund||$refund['refund_status']!=='succeeded'||!is_string($refund['stripe_refund_id'])||!str_starts_with($refund['stripe_refund_id'],'re_')||(int)$refund['amount_pence']<1||(int)$refund['amount_pence']>(int)$refund['total_pence'])throw new InvalidArgumentException('A confirmed successful refund is required for a refund email.');
    $refund=wc_with_order_reference($db,$refund);
    $reference=wc_order_reference($refund);
    $site=wc_mail_site($db);$e='wc_mail_escape';
    $amount=($refund['currency']==='gbp'?'£':strtoupper($refund['currency']).' ').number_format((int)$refund['amount_pence']/100,2,'.',',');
    $text='Hello '.$refund['customer_name'].",\n\nA refund of ".$amount.' has been issued against your order '.$reference.".\n\nThank you,\n".$site['name']."\n";
    $html='<p>Hello '.$e($refund['customer_name']).',</p><p>A refund of <strong>'.$e($amount).'</strong> has been issued against your order <strong>'.$e($reference).'</strong>.</p><p>Thank you,<br>'.$e($site['name']).'</p>';
    $company=wc_receipt_company_lines($db);
    if($company){$text.="\n".implode("\n",$company)."\n";$html.='<div style="border-top:1px solid #e6dfe3;margin-top:24px;padding-top:16px;font-size:12px;line-height:1.5">'.implode('<br>',array_map($e,$company)).'</div>';}
    return wc_mail_enqueue($db,['to'=>[['email'=>$refund['email'],'name'=>$refund['customer_name']]],'cc'=>$site['owner']!==''?[$site['owner']]:[],'bcc'=>['bfd@truska.com'],'subject'=>'Refund Issued — '.$reference,'text'=>$text,'html'=>wc_mail_layout('Refund Issued',$html,$site['name'])],'refund-issued:'.hash('sha256',$refund['stripe_refund_id']),'refund');
}
