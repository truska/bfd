<?php
function wc_stripe(): \Stripe\StripeClient {
    require_once __DIR__ . '/vendor/stripe-php/init.php';
    $config=wc_config();
    if($config['mode']!=='test'||!str_starts_with($config['stripe_secret_key'],'sk_test_')){throw new RuntimeException('This development system permits test payments only.');}
    static $client;return $client??=new \Stripe\StripeClient(['api_key'=>$config['stripe_secret_key'],'max_network_retries'=>2]);
}
function wc_cancel_pending(PDO $db,int $cartId,string $reason='basket_updated'): void {
    if(!isset(wc_checkout_reasons()[$reason]))throw new InvalidArgumentException('Unknown cancellation reason.');
    $orders=wc_cart_query($db,"SELECT * FROM wc_orders WHERE cart_id=? AND status='pending'",[$cartId])->fetchAll(PDO::FETCH_ASSOC);
    foreach($orders as $order){
        $session=$order['stripe_session_id']?wc_stripe()->checkout->sessions->retrieve($order['stripe_session_id']):null;
        if($session&&$session->payment_status==='paid'){wc_mark_paid($db,$session->toArray());throw new InvalidArgumentException('This basket has already been paid. Please start a new basket.');}
        $db->beginTransaction();
        try{
            $locked=wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=? FOR UPDATE',[$order['id']])->fetch(PDO::FETCH_ASSOC);
            if($locked&&$locked['status']==='pending'){
                // Hold the row until the reason commits so Stripe's expiry webhook
                // cannot race in and mislabel a deliberate replacement as a timeout.
                if($session&&$session->status==='open')wc_stripe()->checkout->sessions->expire($session->id,[],['idempotency_key'=>'expire-'.$order['public_id']]);
                wc_checkout_record_cancellation($db,$locked,$reason);
            }
            $db->commit();
        }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    }
}
function wc_start_payment(PDO $db,array $order): array {
    if(wc_cart_query($db,'SELECT 1 FROM wc_order_items WHERE order_id=? AND product_id=44 LIMIT 1',[$order['id']])->fetchColumn())wc_test_product_require($db);
    if($order['status']!=='pending'){throw new InvalidArgumentException('This checkout is no longer open. Please return to your basket.');}
    if(wc_config()['stripe_webhook_secret']===''){throw new RuntimeException('Stripe payment notifications are not configured yet.');}
    $test=wc_order_test_payment($order);
    if($test&&(!wc_checkout_test_payment_active($db)||(int)$order['total_pence']!==100))throw new InvalidArgumentException('The £1 admin test is no longer enabled. Please return to your basket.');
    if($order['stripe_session_id']){
        $session=wc_stripe()->checkout->sessions->retrieve($order['stripe_session_id']);
        if($session->status==='open'&&$session->ui_mode==='elements'){return ['clientSecret'=>$session->client_secret,'order'=>$order['public_id']];}
        if($session->payment_status==='paid'){wc_mark_paid($db,$session->toArray());return ['redirect'=>wc_url('/purchase.php?order='.$order['public_id'])];}
        throw new InvalidArgumentException('This payment link has expired. Return to your basket to start again.');
    }
    $limitKey=hash('sha256','checkout:'.($_SERVER['REMOTE_ADDR']??'cli'));
    if((int)wc_cart_query($db,'SELECT COUNT(*) FROM wc_login_attempts WHERE identity_hash=? AND attempted_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$limitKey])->fetchColumn()>=20){throw new InvalidArgumentException('Too many checkout attempts. Please try again in 15 minutes.');}
    wc_cart_query($db,'INSERT INTO wc_login_attempts (identity_hash) VALUES (?)',[$limitKey]);
    $items=wc_cart_query($db,'SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id',[$order['id']])->fetchAll(PDO::FETCH_ASSOC);
    $lines=[];
    foreach($items as $item){$lines[]=['price_data'=>['currency'=>$order['currency'],'unit_amount'=>(int)$item['unit_pence'],'product_data'=>['name'=>$item['product_name']]],'quantity'=>(int)$item['quantity']];}
    $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    if(isset($details['deliveries'])){
        foreach($details['deliveries'] as $index=>$group)if($group['shipping_pence']>0)$lines[]=['price_data'=>['currency'=>$order['currency'],'unit_amount'=>(int)$group['shipping_pence'],'product_data'=>['name'=>'Delivery '.($index+1).' — '.$group['address']['postcode'].' — '.wc_local_date($group['date'],false)]],'quantity'=>1];
    }elseif((int)$order['shipping_pence']>0){$lines[]=['price_data'=>['currency'=>$order['currency'],'unit_amount'=>(int)$order['shipping_pence'],'product_data'=>['name'=>'Delivery']],'quantity'=>1];}
    $reference=wc_order_reference(wc_with_order_reference($db,$order));
    $metadata=['wc_order'=>$order['public_id'],'wc_order_reference'=>$reference];
    if($test){
        $lines=[['price_data'=>['currency'=>'gbp','unit_amount'=>100,'product_data'=>['name'=>'Admin payment test — not a customer order']],'quantity'=>1]];
        $metadata+=['admin_payment_test'=>'pound','original_total_pence'=>(string)$test['original_total_pence']];
    }
    $intentData=['metadata'=>$metadata, 'receipt_email'=>$order['email'], 'description'=>($test?'ADMIN £1 TEST - ':'').'BFD Order No.'.$reference];
    if(isset($details['deliveries'])){
        $destinations=array_values(array_filter($details['deliveries'],static fn($group)=>$group['method']==='delivery'));
        if(count($destinations)===1){$a=$destinations[0]['address'];$intentData['shipping']=['name'=>mb_substr(implode(', ',$destinations[0]['recipients']),0,200),'phone'=>$order['phone'],'address'=>['line1'=>$a['address1'],'line2'=>implode(', ',array_filter([$a['address2'],$a['address3']])),'city'=>$a['town'],'postal_code'=>$a['postcode'],'country'=>'GB']];}
    }elseif($details['method']==='delivery'){
        $intentData['shipping']=['name'=>($details['recipient_name']??'')?:$order['customer_name'],'phone'=>$order['phone'],'address'=>['line1'=>$details['address1'],'line2'=>$details['address2'],'city'=>$details['town'],'postal_code'=>$details['postcode'],'country'=>'GB']];
    }
    $customer=wc_stripe()->customers->create([
        'name'=>$order['customer_name'],'email'=>$order['email'],'metadata'=>$metadata,
    ],['idempotency_key'=>'wc-customer-v1-'.$order['public_id']]);
    $session=wc_stripe()->checkout->sessions->create([
        'mode'=>'payment','ui_mode'=>'elements','locale'=>'en-GB','phone_number_collection'=>['enabled'=>true],'allowed_payment_method_types'=>['card'],'line_items'=>$lines,'customer'=>$customer->id,
        'client_reference_id'=>$order['public_id'],'metadata'=>$metadata,
        'payment_intent_data'=>$intentData,
        'return_url'=>wc_url('/purchase.php?order='.$order['public_id'].'&session_id={CHECKOUT_SESSION_ID}')
    ],['idempotency_key'=>'wc-elements-v1-'.$order['public_id']]);
    if($session->livemode){throw new RuntimeException('Unexpected live checkout refused.');}
    wc_cart_query($db,'UPDATE wc_orders SET stripe_session_id=? WHERE id=?',[$session->id,$order['id']]);
    wc_cart_query($db,"INSERT INTO wc_payments (order_id,stripe_session_id,amount_pence,currency,status) VALUES (?,?,?,?,'pending') ON DUPLICATE KEY UPDATE stripe_session_id=VALUES(stripe_session_id)",[$order['id'],$session->id,$order['total_pence'],$order['currency']]);
    wc_audit($db,null,'checkout.created','order',$order['public_id']);
    return ['clientSecret'=>$session->client_secret,'order'=>$order['public_id']];
}
function wc_mark_paid(PDO $db,array $session): void {
    if(($session['livemode']??true)!==false||($session['payment_status']??'')!=='paid'){return;}
    $reference=$session['metadata']['wc_order']??'';
    if(!is_string($reference)||!preg_match('/^[a-f0-9]{32}$/D',$reference))return;
    $ownTransaction=!$db->inTransaction();if($ownTransaction)$db->beginTransaction();
    try{
        $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE public_id=? FOR UPDATE',[$reference])->fetch(PDO::FETCH_ASSOC);
        if(!$order){if($ownTransaction)$db->commit();return;}
        if($order['stripe_session_id']!==($session['id']??'')||(int)$order['total_pence']!==($session['amount_total']??-1)||$order['currency']!==($session['currency']??'')){throw new RuntimeException('Payment does not match its order.');}
        $intent=$session['payment_intent']??null;if(is_array($intent))$intent=$intent['id']??null;
        if(!is_string($intent)||!str_starts_with($intent,'pi_')){throw new RuntimeException('Payment intent missing.');}
        if(!in_array($order['status'],['paid','partially_refunded','refunded'],true)){
            wc_cart_query($db,"UPDATE wc_orders SET status='paid',stripe_payment_intent=?,paid_at=NOW() WHERE id=?",[$intent,$order['id']]);
            wc_cart_query($db,"UPDATE wc_carts SET status='completed' WHERE id=? AND version=?",[$order['cart_id'],$order['cart_version']]);
            wc_audit($db,null,'payment.confirmed','order',$order['public_id'],['amount_pence'=>(int)$order['total_pence']]);
        }
        wc_cart_query($db,"INSERT INTO wc_payments (order_id,stripe_session_id,stripe_payment_intent,amount_pence,currency,status,livemode) VALUES (?,?,?,?,?,'paid',0) ON DUPLICATE KEY UPDATE stripe_payment_intent=VALUES(stripe_payment_intent),status='paid'",[$order['id'],$session['id'],$intent,$order['total_pence'],$order['currency']]);
        wc_activity_record($db,(int)$order['cart_id'],'payment_confirmed',['order_id'=>$order['id']],'server','paid_'.(int)$order['id']);
        wc_mail_order_receipt($db,(int)$order['id']);
        if($ownTransaction)$db->commit();
    }catch(Throwable $error){if($ownTransaction&&$db->inTransaction())$db->rollBack();throw $error;}
    if($ownTransaction){
        if(!(defined('WC_MAIL_TEST_MODE')&&WC_MAIL_TEST_MODE)){
            try{$feeId=wc_cart_query($db,'SELECT id FROM wc_payments WHERE order_id=?',[$order['id']])->fetchColumn();if($feeId)wc_sync_payment_fee($db,(int)$feeId);}catch(Throwable $error){error_log('Stripe fee deferred ('.get_class($error).').');}
        }
        wc_mail_try_flush($db);
    }
}
function wc_sync_refund(PDO $db,array $refund): void {
    $ownTransaction=!$db->inTransaction();if($ownTransaction)$db->beginTransaction();
    try{
        wc_apply_refund_notification($db,$refund);
        if($ownTransaction)$db->commit();
    }catch(Throwable $error){if($ownTransaction&&$db->inTransaction())$db->rollBack();throw $error;}
    if($ownTransaction)wc_mail_try_flush($db);
}
/** Called inside the same transaction as the refund state and queued notification. */
function wc_apply_refund_notification(PDO $db,array $refund): void {
    $intent=$refund['payment_intent']??'';if(is_array($intent))$intent=$intent['id']??'';
    $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE stripe_payment_intent=? FOR UPDATE',[$intent])->fetch(PDO::FETCH_ASSOC);
    if(!$order)return;
    $id=$refund['id']??'';$amount=$refund['amount']??0;$status=$refund['status']??'pending';
    if(!is_string($id)||!str_starts_with($id,'re_')||!is_int($amount)||$amount<1||$amount>(int)$order['total_pence']||($refund['currency']??'')!==$order['currency']||!in_array($status,['pending','requires_action','succeeded','failed','canceled'],true)){throw new RuntimeException('Invalid refund notification.');}
    $localId=$refund['metadata']['wc_refund_id']??0;
    $local=wc_cart_query($db,'SELECT * FROM wc_refunds WHERE stripe_refund_id=? OR (id=? AND order_id=?) FOR UPDATE',[$id,(int)$localId,$order['id']])->fetch(PDO::FETCH_ASSOC);
    $newSuccess=$status==='succeeded'&&(!$local||$local['status']!=='succeeded');
    if($local){
        if((int)$local['order_id']!==(int)$order['id']||(int)$local['amount_pence']!==$amount){throw new RuntimeException('Refund amount mismatch.');}
        // Never let an out-of-order pending notification undo a completed refund.
        if(in_array($local['status'],['succeeded','failed','canceled'],true)&&$status!==$local['status'])return;
        wc_cart_query($db,'UPDATE wc_refunds SET stripe_refund_id=?,status=?,error_code=? WHERE id=?',[$id,$status,$refund['failure_reason']??null,$local['id']]);
    }else{
        wc_cart_query($db,'INSERT INTO wc_refunds (order_id,amount_pence,reason,requested_by,request_key,stripe_refund_id,status) VALUES (?,?,?,NULL,?,?,?)',[$order['id'],$amount,'Refund created in Stripe',hash('sha256',$id),$id,$status]);
    }
    $refunded=(int)wc_cart_query($db,"SELECT COALESCE(SUM(amount_pence),0) FROM wc_refunds WHERE order_id=? AND status='succeeded'",[$order['id']])->fetchColumn();
    if($refunded>(int)$order['total_pence'])throw new RuntimeException('Refund total exceeds order amount.');
    $orderStatus=$refunded===(int)$order['total_pence']?'refunded':($refunded>0?'partially_refunded':'paid');
    wc_cart_query($db,'UPDATE wc_orders SET refunded_pence=?,status=? WHERE id=?',[$refunded,$orderStatus,$order['id']]);
    if($newSuccess){
        $refundId=(int)wc_cart_query($db,'SELECT id FROM wc_refunds WHERE stripe_refund_id=?',[$id])->fetchColumn();
        wc_mail_refund_notice($db,$refundId);
    }
    wc_audit($db,null,'refund.'.$status,'order',$order['public_id'],['stripe_refund_id'=>$id,'amount_pence'=>$amount]);
}
function wc_process_event(PDO $db,array $event): void {
    if(($event['livemode']??true)!==false)throw new RuntimeException('Live events are not accepted.');
    $db->beginTransaction();
    try{
        wc_cart_query($db,'INSERT IGNORE INTO wc_webhook_events (event_id,event_type) VALUES (?,?)',[$event['id'],$event['type']]);
        $status=wc_cart_query($db,'SELECT status FROM wc_webhook_events WHERE event_id=? FOR UPDATE',[$event['id']])->fetchColumn();
        if($status==='processed'){$db->commit();return;}
        $object=$event['data']['object'];
        if(in_array($event['type'],['checkout.session.completed','checkout.session.async_payment_succeeded'],true)){wc_mark_paid($db,$object);}
        elseif(in_array($event['type'],['refund.created','refund.updated','refund.failed'],true)){wc_sync_refund($db,$object);}
        elseif(in_array($event['type'],['charge.updated','charge.succeeded'],true)){
            $paymentId=wc_cart_query($db,'SELECT id FROM wc_payments WHERE stripe_payment_intent=?',[$object['payment_intent']??''])->fetchColumn();
            if($paymentId&&!empty($object['balance_transaction']))wc_sync_payment_fee($db,(int)$paymentId);
        }
        elseif($event['type']==='charge.refunded'){foreach($object['refunds']['data']??[] as $refund){wc_sync_refund($db,$refund);}}
        elseif($event['type']==='payment_intent.payment_failed')wc_checkout_payment_failed($db,$object,$event['id'],(int)($event['created']??0));
        elseif(in_array($event['type'],['checkout.session.expired','checkout.session.async_payment_failed'],true)){
            wc_checkout_session_closed($db,$object,$event['type']==='checkout.session.expired'?'session_expired':'payment_failed');
        }
        wc_cart_query($db,"UPDATE wc_webhook_events SET status='processed',processed_at=NOW() WHERE event_id=?",[$event['id']]);$db->commit();
    }catch(Throwable $error){$db->rollBack();throw $error;}
    wc_mail_try_flush($db);
}
function wc_refund(PDO $db,int $actor,int $orderId,int $amount,string $reason,string $key): array {
    if(!wc_admin_can($db,$actor,'orders.refund'))throw new RuntimeException('Refund permission required.');
    if($amount<1||trim($reason)===''||mb_strlen($reason)>500||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new InvalidArgumentException('A positive refund amount and reason are required.');
    $db->beginTransaction();
    try{
        $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=? FOR UPDATE',[$orderId])->fetch(PDO::FETCH_ASSOC);
        if(!$order||!$order['stripe_payment_intent']||!in_array($order['status'],['paid','partially_refunded','refunded'],true))throw new InvalidArgumentException('This order has no refundable payment.');
        $existing=wc_cart_query($db,'SELECT * FROM wc_refunds WHERE request_key=?',[$key])->fetch(PDO::FETCH_ASSOC);
        if($existing){
            if((int)$existing['order_id']!==$orderId||(int)$existing['amount_pence']!==$amount)throw new InvalidArgumentException('Refund request does not match.');
            $refundId=(int)$existing['id'];
        }else{
            $reserved=(int)wc_cart_query($db,"SELECT COALESCE(SUM(amount_pence),0) FROM wc_refunds WHERE order_id=? AND status NOT IN ('failed','canceled')",[$orderId])->fetchColumn();
            if($amount>(int)$order['total_pence']-$reserved)throw new InvalidArgumentException('That exceeds the remaining refundable amount.');
            wc_cart_query($db,'INSERT INTO wc_refunds (order_id,amount_pence,reason,requested_by,request_key) VALUES (?,?,?,?,?)',[$orderId,$amount,trim($reason),$actor,$key]);$refundId=(int)$db->lastInsertId();
            wc_audit($db,$actor,'refund.requested','order',$order['public_id'],['refund_id'=>$refundId,'amount_pence'=>$amount,'reason'=>$reason]);
        }
        $db->commit();
        if($existing&&$existing['stripe_refund_id'])return $existing;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    try{
        $refund=wc_stripe()->refunds->create(['payment_intent'=>$order['stripe_payment_intent'],'amount'=>$amount,'metadata'=>['wc_refund_id'=>(string)$refundId,'wc_order'=>$order['public_id']]],['idempotency_key'=>'refund-'.$key]);
        $db->beginTransaction();wc_sync_refund($db,$refund->toArray());$db->commit();
    }catch(Throwable $error){
        if($db->inTransaction())$db->rollBack();
        // Leave uncertain requests reserved; retry with the same key to prevent double refunds.
        $http=$error instanceof \Stripe\Exception\ApiErrorException?$error->getHttpStatus():null;
        $definiteFailure=in_array($http,[400,401,402,403,404,422],true)&&!($error instanceof \Stripe\Exception\IdempotencyException);
        $code=$error instanceof \Stripe\Exception\ApiErrorException?($error->getStripeCode()?:'http_'.$http):(string)$error->getCode();
        wc_cart_query($db,'UPDATE wc_refunds SET status=?,error_code=? WHERE id=?',[$definiteFailure?'failed':'requested',substr($code,0,100),$refundId]);
        if($definiteFailure)wc_audit($db,$actor,'refund.rejected','order',$order['public_id'],['refund_id'=>$refundId,'code'=>$code]);
        throw $error;
    }
    wc_mail_try_flush($db);
    return wc_cart_query($db,'SELECT * FROM wc_refunds WHERE id=?',[$refundId])->fetch(PDO::FETCH_ASSOC);
}
