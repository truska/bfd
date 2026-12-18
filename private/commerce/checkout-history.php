<?php
function wc_checkout_history_ready(PDO $db): bool {
    try{wc_cart_query($db,'SELECT order_id FROM wc_order_checkout_history LIMIT 0');wc_cart_query($db,'SELECT id FROM wc_sales_orders LIMIT 0');return true;}
    catch(PDOException $error){if($error->getCode()==='42S02')return false;throw $error;}
}
function wc_checkout_reasons(): array {
    return [
        'billing_changed'=>['superseded','Replaced after billing details changed'],
        'contact_changed'=>['superseded','Replaced after buyer contact details changed'],
        'delivery_changed'=>['superseded','Replaced after delivery details changed'],
        'checkout_changed'=>['superseded','Replaced after checkout details changed'],
        'basket_updated'=>['superseded','Basket updated'],
        'test_mode_changed'=>['superseded','Admin test payment setting changed'],
        'session_replaced'=>['superseded','Replaced with a new payment session'],
        'session_expired'=>['expired','Session expired'],
        'payment_failed'=>['payment_failed','Payment failed'],
        'customer_cancelled'=>['customer_cancelled','Cancelled by the customer'],
    ];
}
function wc_checkout_reason_label(?string $code): string {return wc_checkout_reasons()[$code??''][1]??'Reason not recorded';}
function wc_checkout_detail_changes(array $before,array $after): array {
    unset($before['_admin_test_payment'],$after['_admin_test_payment']);$changes=[];
    foreach(['billing'=>'Billing details','contact'=>'Buyer contact details','delivery'=>'Delivery details'] as $group=>$label){
        $keys=match($group){'billing'=>['billing_address1','billing_address2','billing_town','billing_state','billing_postcode','billing_country','billing_delivery_key'],'contact'=>['name','email','phone'],default=>['method','recipient_name','address1','address2','town','postcode','deliveries']};
        foreach($keys as $key)if(($before[$key]??null)!==($after[$key]??null)){$changes[]=$label;break;}
    }
    return $changes;
}
function wc_checkout_replacement_reason(array $order,array $details,bool $testPayment): string {
    $changes=wc_checkout_detail_changes(json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR),$details);
    if(in_array('Billing details',$changes,true))return 'billing_changed';
    if(in_array('Buyer contact details',$changes,true))return 'contact_changed';
    if(in_array('Delivery details',$changes,true))return 'delivery_changed';
    if((wc_order_test_payment($order)!==null)!==$testPayment)return 'test_mode_changed';
    return 'checkout_changed';
}
/** Called while the order row is locked. A delayed expiry event cannot replace this reason. */
function wc_checkout_record_cancellation(PDO $db,array $order,string $reason): bool {
    if(!$db->inTransaction())throw new LogicException('Cancellation history must be transactional.');
    $definition=wc_checkout_reasons()[$reason]??null;if(!$definition)throw new InvalidArgumentException('Unknown cancellation reason.');
    $updated=wc_cart_query($db,"UPDATE wc_orders SET status='cancelled' WHERE id=? AND status='pending'",[$order['id']])->rowCount();
    if(!$updated)return false;
    wc_cart_query($db,'INSERT INTO wc_order_checkout_history (order_id,cancellation_kind,reason_code,cancelled_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE cancellation_kind=COALESCE(cancellation_kind,VALUES(cancellation_kind)),reason_code=COALESCE(reason_code,VALUES(reason_code)),cancelled_at=COALESCE(cancelled_at,VALUES(cancelled_at))',[$order['id'],$definition[0],$reason]);
    $paymentStatus=match($definition[0]){'expired'=>'expired','payment_failed'=>'failed',default=>'cancelled'};
    wc_cart_query($db,"UPDATE wc_payments SET status=? WHERE order_id=? AND status='pending'",[$paymentStatus,$order['id']]);
    wc_cart_query($db,'UPDATE wc_carts SET version=version+1 WHERE id=? AND version=?',[$order['cart_id'],$order['cart_version']]);
    wc_activity_record($db,(int)$order['cart_id'],'checkout_closed',['order_id'=>$order['id'],'reason'=>$reason]);
    wc_audit($db,null,'checkout.cancelled','order',$order['public_id'],['cancellation_kind'=>$definition[0],'reason_code'=>$reason]);
    return true;
}
/** Keep immutable snapshots/references, linking only a strictly later version of the same basket. */
function wc_checkout_link_successor(PDO $db,int $orderId): void {
    if(!$db->inTransaction())throw new LogicException('Checkout linking must be transactional.');
    $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=?',[$orderId])->fetch(PDO::FETCH_ASSOC);
    if(!$order)return;
    wc_register_sales_order($db,$order);
    $previous=wc_cart_query($db,"SELECT p.*,h.reason_code FROM wc_orders p INNER JOIN wc_order_checkout_history h ON h.order_id=p.id WHERE p.cart_id=? AND p.cart_version<? AND p.status='cancelled' AND h.cancelled_at IS NOT NULL AND h.cancellation_kind<>'customer_cancelled' AND h.successor_order_id IS NULL ORDER BY p.cart_version DESC,p.id DESC LIMIT 1 FOR UPDATE",[$order['cart_id'],$order['cart_version']])->fetch(PDO::FETCH_ASSOC);
    if(!$previous)return;
    wc_cart_query($db,'UPDATE wc_order_checkout_history SET successor_order_id=? WHERE order_id=? AND successor_order_id IS NULL',[$orderId,$previous['id']]);
    wc_audit($db,null,'checkout.replaced','order',$previous['public_id'],['successor_order'=>$order['public_id'],'reason_code'=>$previous['reason_code']]);
}
function wc_checkout_session_closed(PDO $db,array $session,string $reason): void {
    $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE stripe_session_id=? FOR UPDATE',[$session['id']??''])->fetch(PDO::FETCH_ASSOC);
    if($order&&$order['status']==='pending')wc_checkout_record_cancellation($db,$order,$reason);
}
/** A declined card can be retried on the same open order; do not cancel it. */
function wc_checkout_payment_failed(PDO $db,array $intent,string $eventId,int $created): void {
    $reference=$intent['metadata']['wc_order']??null;$intentId=$intent['id']??null;
    if(!is_string($reference)||!preg_match('/^[a-f0-9]{32}$/D',$reference)||!is_string($intentId)||!str_starts_with($intentId,'pi_'))return;
    $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE public_id=? FOR UPDATE',[$reference])->fetch(PDO::FETCH_ASSOC);
    if(!$order||($order['stripe_payment_intent']&&$order['stripe_payment_intent']!==$intentId)||(int)$order['total_pence']!==($intent['amount']??null)||$order['currency']!==($intent['currency']??null))return;
    $safe=static fn($value)=>is_string($value)&&preg_match('/^[a-z0-9_]{1,80}$/D',$value)?$value:null;
    $code=$safe($intent['last_payment_error']['code']??null);$decline=$safe($intent['last_payment_error']['decline_code']??null);
    $when=gmdate('Y-m-d H:i:s',$created>0?$created:time());
    $previous=wc_cart_query($db,'SELECT last_payment_failed_at FROM wc_order_checkout_history WHERE order_id=?',[$order['id']])->fetchColumn();
    if($previous!==false&&$previous!==null&&$previous>$when)return;
    wc_cart_query($db,'INSERT INTO wc_order_checkout_history (order_id,last_failure_code,last_decline_code,last_payment_failed_at,last_failure_event_id) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE last_failure_code=VALUES(last_failure_code),last_decline_code=VALUES(last_decline_code),last_payment_failed_at=VALUES(last_payment_failed_at),last_failure_event_id=VALUES(last_failure_event_id)',[$order['id'],$code,$decline,$when,$eventId]);
    wc_activity_record($db,(int)$order['cart_id'],'payment_failed',['order_id'=>$order['id'],'code'=>$code??'payment_failed'],'server',substr('failed_'.$eventId,0,80));
    wc_audit($db,null,'checkout.payment_failed','order',$order['public_id'],['failure_code'=>$code,'decline_code'=>$decline,'stripe_event_id'=>$eventId]);
}
function wc_checkout_histories(PDO $db,array $ids): array {
    if(!$ids)return [];$ids=array_map('intval',$ids);
    return array_column(wc_cart_query($db,'SELECT * FROM wc_order_checkout_history WHERE order_id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll(PDO::FETCH_ASSOC),null,'order_id');
}
/** Historical relationship is limited to the same basket, never matched by customer/email. */
function wc_checkout_paid_successor_sql(): string {
    return "EXISTS (SELECT 1 FROM wc_orders successor WHERE successor.cart_id=o.cart_id AND successor.cart_version>o.cart_version AND successor.status IN ('paid','partially_refunded','refunded'))";
}
function wc_checkout_default_visible_sql(): string {
    return "NOT (o.status='cancelled' AND NOT EXISTS (SELECT 1 FROM wc_order_checkout_history h WHERE h.order_id=o.id AND h.cancellation_kind='customer_cancelled') AND ".wc_checkout_paid_successor_sql().')';
}
function wc_checkout_status_label(array $order,array $history=[]): string {
    if($order['status']!=='cancelled')return ucwords(str_replace('_',' ',$order['status']));
    return match($history['cancellation_kind']??null){'superseded'=>'Superseded Checkout','expired'=>'Expired Checkout','payment_failed'=>'Payment Failed','customer_cancelled'=>'Customer Cancelled',default=>!empty($order['has_paid_successor'])?'Earlier Checkout (Replaced)':'Cancelled'};
}

/** Explicit operator reconciliation only; never infer historical cancellation intent. */
function wc_checkout_reconcile(PDO $db,string $previousReference,string $successorReference,string $reason,bool $apply=false): array {
    if(!preg_match('/^[a-f0-9]{32}$/D',$previousReference)||!preg_match('/^[a-f0-9]{32}$/D',$successorReference)||$previousReference===$successorReference)throw new InvalidArgumentException('Supply two distinct order references.');
    $definition=wc_checkout_reasons()[$reason]??null;
    if(!$definition||$definition[0]!=='superseded')throw new InvalidArgumentException('Choose a verified replacement reason.');
    $db->beginTransaction();
    try{
        $rows=wc_cart_query($db,'SELECT * FROM wc_orders WHERE public_id IN (?,?) ORDER BY id'.($apply?' FOR UPDATE':''),[$previousReference,$successorReference])->fetchAll(PDO::FETCH_ASSOC);
        $byReference=array_column($rows,null,'public_id');$previous=$byReference[$previousReference]??null;$successor=$byReference[$successorReference]??null;
        if(!$previous||!$successor||$previous['status']!=='cancelled'||!in_array($successor['status'],['paid','partially_refunded','refunded'],true)||(int)$previous['cart_id']!==(int)$successor['cart_id']||(int)$previous['cart_version']>=(int)$successor['cart_version'])throw new InvalidArgumentException('The cancelled attempt and later paid order must belong to the same basket.');
        $changes=wc_checkout_detail_changes(json_decode($previous['delivery_json'],true),json_decode($successor['delivery_json'],true));
        if($reason==='billing_changed'&&!in_array('Billing details',$changes,true))throw new InvalidArgumentException('The stored snapshots do not show a billing-details change.');
        $history=wc_cart_query($db,'SELECT * FROM wc_order_checkout_history WHERE order_id=?',[$previous['id']])->fetch(PDO::FETCH_ASSOC);
        if($history&&(($history['reason_code']&&$history['reason_code']!==$reason)||($history['successor_order_id']&&(int)$history['successor_order_id']!==(int)$successor['id'])))throw new InvalidArgumentException('Existing history conflicts with this reconciliation; no record was changed.');
        $changed=!$history||!$history['reason_code']||!$history['successor_order_id'];
        if($apply&&$changed){
            wc_cart_query($db,'INSERT INTO wc_order_checkout_history (order_id,cancellation_kind,reason_code,cancelled_at,successor_order_id) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE cancellation_kind=VALUES(cancellation_kind),reason_code=VALUES(reason_code),cancelled_at=COALESCE(cancelled_at,VALUES(cancelled_at)),successor_order_id=VALUES(successor_order_id)',[$previous['id'],$definition[0],$reason,$previous['updated_at'],$successor['id']]);
            wc_audit($db,null,'checkout.history_reconciled','order',$previousReference,['reason_code'=>$reason,'successor_order'=>$successorReference,'evidence'=>'operator_confirmed']);
        }
        $db->commit();return ['previous'=>$previousReference,'successor'=>$successorReference,'cart_id'=>(int)$previous['cart_id'],'reason'=>$definition[1],'changes'=>$changes,'applied'=>$apply&&$changed];
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}

/** One default row per sales order: paid attempt first, otherwise the latest attempt. */
function wc_checkout_representative_sql(): string {
    $paid="status IN ('paid','partially_refunded','refunded')";
    return "NOT EXISTS (SELECT 1 FROM wc_orders chosen WHERE chosen.cart_id=o.cart_id AND ((chosen.$paid AND NOT (o.$paid)) OR ((chosen.$paid)=(o.$paid) AND chosen.cart_version>o.cart_version)))";
}
