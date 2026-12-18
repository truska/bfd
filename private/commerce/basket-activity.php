<?php
/** Allowlisted diagnostics only. Never pass request bodies, URLs, Stripe objects or error messages here. */
function wc_activity_events(): array {
    return ['buy_attempt'=>'Buy Attempt','buy_rejected'=>'Buy Validation Failed','item_added'=>'Item Added','item_updated'=>'Item Updated','item_removed'=>'Item Removed','notes_updated'=>'Delivery Notes Updated','basket_viewed'=>'Basket Viewed','contact_completed'=>'Buyer Field Completed','checkout_started'=>'Checkout Started','checkout_paused'=>'Checkout Paused','checkout_invalid'=>'Checkout Validation Failed','payment_started'=>'Payment Session Started','payment_ready'=>'Payment Form Ready','pay_clicked'=>'Pay Clicked','payment_error'=>'Payment Error','payment_failed'=>'Payment Declined','payment_confirmed'=>'Payment Confirmed','checkout_closed'=>'Checkout Closed','browser_error'=>'Browser Error','validation_failed'=>'Form Validation Failed','address_error'=>'Address Lookup Failed','server_error'=>'Server Error'];
}
function wc_activity_enabled(): bool {return PHP_SAPI!=='cli'||(defined('WC_ACTIVITY_TEST_MODE')&&WC_ACTIVITY_TEST_MODE);}
function wc_activity_normalize_ip(mixed $value): ?string {
    if(!is_string($value)||!filter_var($value,FILTER_VALIDATE_IP))return null;
    return inet_ntop(inet_pton($value))?:null;
}
/** Only a request owning this basket can supply a visitor IP. Webhook/worker peers are excluded. */
function wc_activity_visitor_ip(array $server,mixed $token,string $expectedHash): ?string {
    if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!hash_equals($expectedHash,hash('sha256',$token)))return null;
    // Forwarded headers and request fields are never accepted as an IP source.
    return wc_activity_normalize_ip($server['REMOTE_ADDR']??null);
}
function wc_activity_item(array $row): array {
    $safe=[];
    foreach(['id','product_id','quantity','unit_pence'] as $key)$safe[$key]=(int)($row[$key]??0);
    foreach(['product_name'=>255,'fulfilment'=>20,'postcode'=>20,'delivery_date'=>10] as $key=>$max)$safe[$key]=mb_substr((string)($row[$key]??''),0,$max);
    $safe['postcode']=strtoupper($safe['postcode']);
    // Only numeric catalogue option IDs; free-text card messages are deliberately excluded.
    $options=json_decode($row['options_json']??'[]',true);$safe['options']=[];
    if(is_array($options))foreach(array_slice($options,0,40,true) as $key=>$value)if(ctype_digit((string)$key)&&is_scalar($value)&&ctype_digit((string)$value))$safe['options'][(string)$key]=(int)$value;
    return $safe;
}
function wc_activity_validation_code(Throwable $error): string {
    $message=strtolower($error->getMessage());
    foreach(['cannot deliver'=>'postcode_outside_area','complete delivery postcode'=>'postcode_incomplete','delivery date'=>'delivery_date_invalid','on that date'=>'delivery_date_unavailable','quantity'=>'quantity_invalid','option'=>'product_option_invalid','email'=>'buyer_email_invalid','phone'=>'buyer_phone_invalid','telephone'=>'buyer_phone_invalid','billing'=>'billing_invalid','address'=>'address_invalid','price'=>'price_changed','unavailable'=>'product_unavailable','name'=>'buyer_name_invalid'] as $text=>$code)if(str_contains($message,$text))return $code;
    return 'form_validation_failed';
}
function wc_activity_code_label(string $code): string {
    return ['postcode_outside_area'=>'Postcode Outside Delivery Area','postcode_incomplete'=>'Incomplete Delivery Postcode','postcode_service_failed'=>'Postcode Check Unavailable','delivery_date_invalid'=>'Invalid Delivery Date','delivery_date_unavailable'=>'Unavailable Delivery Date','quantity_invalid'=>'Invalid Quantity','product_option_invalid'=>'Invalid Product Option','buyer_email_invalid'=>'Invalid Buyer Email','buyer_phone_invalid'=>'Invalid Buyer Telephone','buyer_name_invalid'=>'Invalid Buyer Name','billing_invalid'=>'Billing Details Incomplete','address_invalid'=>'Delivery Address Incomplete','price_changed'=>'Product Price Changed','product_unavailable'=>'Product Unavailable','form_validation_failed'=>'Form Validation Failed','payment_confirmation_failed'=>'Payment Confirmation Failed','payment_load_failed'=>'Payment Form Could Not Load','payment_element_failed'=>'Stripe Payment Form Load Error','script_error'=>'Browser Script Error','promise_error'=>'Browser Asynchronous Error','invalid_field'=>'Invalid or Missing Form Field','address_provider_failed'=>'Address Provider Unavailable','checkout_session_failed'=>'Server Could Not Start Payment','basket_add_failed'=>'Server Could Not Add Item','basket_update_failed'=>'Server Could Not Update Basket'][$code]??ucwords(str_replace('_',' ',$code));
}
function wc_activity_contact(string $field,mixed $value): string {
    $limits=['name'=>200,'email'=>254,'phone'=>40];
    if(!isset($limits[$field])||!is_string($value)||mb_strlen($value)>$limits[$field]||preg_match('/[\x00-\x1f\x7f<>]/u',$value))throw new InvalidArgumentException('Invalid buyer field.');
    $value=trim($value);
    if($value!==''&&$field==='email'&&!filter_var($value,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Invalid email.');
    if($value!==''&&$field==='phone'&&!preg_match('/^[+0-9() .-]{3,40}$/D',$value))throw new InvalidArgumentException('Invalid telephone.');
    return $value;
}
/** A logging failure must never fail a purchase. Savepoints preserve the surrounding transaction. */
function wc_activity_record(PDO $db,int $cartId,string $event,array $details=[],string $source='server',?string $key=null,?array $contact=null): bool {
    if(!wc_activity_enabled()||$cartId<1||!isset(wc_activity_events()[$event]))return false;
    $own=!$db->inTransaction();$started=false;
    try {
        $safe=[];
        foreach(['product_id','item_id','order_id','quantity'] as $field)if(isset($details[$field]))$safe[$field]=max(0,(int)$details[$field]);
        foreach(['field','code','reason'] as $field)if(is_string($details[$field]??null)&&preg_match('/^[a-z0-9_]{1,80}$/D',$details[$field]))$safe[$field]=$details[$field];
        if(isset($details['item'])&&is_array($details['item']))$safe['item']=wc_activity_item($details['item']);
        $cleanContact=null;
        if($contact!==null){$cleanContact=[];foreach(['name','email','phone'] as $field)if(array_key_exists($field,$contact))$cleanContact['buyer_'.$field]=wc_activity_contact($field,$contact[$field]);}
        if($own)$db->beginTransaction();else $db->exec('SAVEPOINT wc_activity_write');$started=true;
        // Same lock order as basket mutations: cart, then activity summary.
        $activityCart=wc_cart_query($db,'SELECT id,token_hash FROM wc_carts WHERE id=? FOR UPDATE',[$cartId])->fetch();
        $requestIp=wc_activity_visitor_ip($_SERVER,$_COOKIE['wc_basket']??null,(string)($activityCart['token_hash']??''));
        $items=array_map('wc_activity_item',wc_items($db,$cartId));
        $isTest=count(array_filter($items,static fn($i)=>$i['product_id']===44))>0||($details['product_id']??0)==44||($details['item']['product_id']??0)==44||!empty($_SESSION['wc_checkout_admin_bypass']['pound_test']);
        wc_cart_query($db,"INSERT IGNORE INTO wc_basket_activity (cart_id,first_at,last_at,last_event,products,snapshot_json,is_test) VALUES (?,UTC_TIMESTAMP(),UTC_TIMESTAMP(),?,'','[]',?)",[$cartId,$event,(int)$isTest]);
        $previous=wc_cart_query($db,'SELECT * FROM wc_basket_activity WHERE cart_id=? FOR UPDATE',[$cartId])->fetch();
        // Suppress duplicate blur/change/autofill captures without copying contact values into every event.
        $changed=false;if($cleanContact!==null)foreach($cleanContact as $field=>$value)if($previous[$field]!==$value)$changed=true;
        if($contact!==null&&!$changed&&($requestIp===null||$requestIp===$previous['last_ip'])){if($own)$db->commit();else $db->exec('RELEASE SAVEPOINT wc_activity_write');return true;}
        $insert=wc_cart_query($db,'INSERT IGNORE INTO wc_basket_events (cart_id,event_key,event_code,source,details_json,created_at,ip_address) VALUES (?,?,?,?,?,UTC_TIMESTAMP(),?)',[$cartId,$key??bin2hex(random_bytes(16)),$event,$source==='browser'?'browser':'server',wc_json($safe+['items'=>$items]),$requestIp]);
        if($insert->rowCount()){
            $errors=['buy_rejected','checkout_invalid','payment_error','payment_failed','browser_error','validation_failed','address_error','server_error'];
            $isError=in_array($event,$errors,true);
            $stage=in_array($event,['contact_completed','browser_error','validation_failed','address_error','server_error'],true)?$previous['last_stage']:$event;
            // Keep removed/previous product names searchable from the overview.
            $products=$previous['products'];
            $names=array_column($items,'product_name');
            if(isset($safe['item']['product_name']))$names[]=$safe['item']['product_name'];
            foreach(array_unique($names) as $name)if($name!==''&&!str_contains($products,$name))$products.=($products!==''?', ':'').$name;
            $products=mb_substr($products,0,16000);
            $sets='last_at=UTC_TIMESTAMP(),last_event=?,last_stage=?,error_count=error_count+?,last_error=?,item_count=?,total_pence=?,products=?,snapshot_json=?,is_test=GREATEST(is_test,?),first_ip=COALESCE(first_ip,?),last_ip=COALESCE(?,last_ip)';
            $params=[$event,$stage,(int)$isError,$isError?($safe['code']??$event):$previous['last_error'],array_sum(array_column($items,'quantity')),wc_cart_subtotal($items),$products,wc_json($items),(int)$isTest,$requestIp,$requestIp];
            foreach($cleanContact??[] as $field=>$value){$sets.=','.$field.'=?';$params[]=$value;}
            $params[]=$cartId;wc_cart_query($db,'UPDATE wc_basket_activity SET '.$sets.' WHERE cart_id=?',$params);
        }
        if($own)$db->commit();else $db->exec('RELEASE SAVEPOINT wc_activity_write');return true;
    }catch(Throwable $error){
        if($started&&$db->inTransaction()){try{if($own)$db->rollBack();else{$db->exec('ROLLBACK TO SAVEPOINT wc_activity_write');$db->exec('RELEASE SAVEPOINT wc_activity_write');}}catch(Throwable $ignored){}}
        error_log('Basket activity recording unavailable ('.get_class($error).').');return false;
    }
}
function wc_activity_owned_cart(PDO $db): ?array {
    $token=$_COOKIE['wc_basket']??null;
    if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
    return wc_cart_query($db,"SELECT * FROM wc_carts WHERE token_hash=? AND status='active' AND expires_at>UTC_TIMESTAMP()",[hash('sha256',$token)])->fetch()?:null;
}
function wc_activity_capture(PDO $db,array $cart,array $input): bool {
    // No arbitrary field names or payloads can reach storage.
    $event=$input['event']??'';$key=$input['event_key']??'';
    $allowed=['contact_completed','buy_attempt','payment_ready','pay_clicked','payment_error','browser_error','validation_failed'];
    if(!is_string($event)||!in_array($event,$allowed,true)||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new InvalidArgumentException('Invalid activity.');
    $cartId=(int)$cart['id'];
    if((int)wc_cart_query($db,'SELECT COUNT(*) FROM wc_basket_events WHERE cart_id=? AND created_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)',[$cartId])->fetchColumn()>=120)throw new OverflowException('Activity limit reached.');
    $details=[];$contact=null;
    if($event==='contact_completed'){
        $field=$input['field']??'';
        if(!is_string($field)||!in_array($field,['name','email','phone'],true))throw new InvalidArgumentException('Invalid buyer field.');
        $contact=[$field=>wc_activity_contact($field,$input['value']??null)];$details=['field'=>$field];
    }elseif($event==='buy_attempt'){
        $id=filter_var($input['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)throw new InvalidArgumentException('Invalid product.');
        wc_cart_product($db,$id);$details=['product_id'=>$id];
    }else{
        $codes=['payment_ready','pay_clicked','payment_confirmation_failed','payment_load_failed','payment_element_failed','script_error','promise_error','required_field','invalid_field','postcode_outside_area','postcode_service_failed'];
        $code=$input['code']??'';
        if(!is_string($code)||!in_array($code,$codes,true))throw new InvalidArgumentException('Invalid diagnostic code.');
        $details=['code'=>$code];
    }
    return wc_activity_record($db,$cartId,$event,$details,'browser',$key,$contact);
}
function wc_activity_purge(PDO $db,int $batch=1000): int {
    $batch=max(1,min(10000,$batch));
    $removed=$db->exec('DELETE FROM wc_basket_events WHERE created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY) LIMIT '.$batch);
    $removed+=$db->exec('DELETE FROM wc_basket_activity WHERE last_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY) LIMIT '.$batch);
    return $removed;
}
