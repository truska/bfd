<?php
function wc_current_cart(PDO $db): array {
    $token = $_COOKIE['wc_basket'] ?? '';
    if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token)) {
        $cart=wc_cart_query($db,"SELECT * FROM wc_carts WHERE token_hash=? AND status='active' AND expires_at>NOW()",[hash('sha256',$token)])->fetch(PDO::FETCH_ASSOC);
        if ($cart) { return $cart; }
    }
    $token=bin2hex(random_bytes(32));wc_cookie($token);
    wc_cart_query($db,'INSERT INTO wc_carts (token_hash,currency,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))',[hash('sha256',$token),wc_config()['currency']]);
    return wc_cart_query($db,'SELECT * FROM wc_carts WHERE id=?',[$db->lastInsertId()])->fetch(PDO::FETCH_ASSOC);
}
function wc_items(PDO $db, int $cartId): array { return wc_cart_query($db,'SELECT * FROM wc_cart_items WHERE cart_id=? ORDER BY id',[$cartId])->fetchAll(PDO::FETCH_ASSOC); }
function wc_store_add(PDO $db, array $cart, int $productId, array $input, ?int $itemId = null): int {
    wc_activity_record($db,(int)($cart['id']??0),'buy_attempt',['product_id'=>$productId,'quantity'=>(int)($input['quantity']??0)]);
    $quote=wc_cart_quote($db,$productId,$input);
    $product=wc_cart_product($db,$productId);
    $activityUpdating=$itemId!==null;
    $activityBefore=$activityUpdating?wc_cart_query($db,'SELECT * FROM wc_cart_items WHERE id=? AND cart_id=?',[$itemId,$cart['id']])->fetch():null;
    $fallback=null;
    if($itemId!==null){$raw=wc_cart_query($db,'SELECT delivery_json FROM wc_cart_items WHERE id=? AND cart_id=?',[$itemId,$cart['id']])->fetchColumn();$fallback=$raw?json_decode($raw,true):null;}
    $delivery=wc_multi_delivery()?wc_item_delivery($db,$input,(int)$cart['id'],$fallback):null;
    wc_cancel_pending($db,(int)$cart['id']);
    $db->beginTransaction();
    try {
        $lock=wc_cart_query($db,'SELECT status FROM wc_carts WHERE id=? FOR UPDATE',[$cart['id']])->fetchColumn();
        if ($lock!=='active') { throw new InvalidArgumentException('Your basket has changed. Please reload it.'); }
        $parameters=[$productId,$product['name'],$quote['quantity'],$quote['unit_pence'],$quote['weight'],$quote['fulfilment'],$quote['postcode'],DateTimeImmutable::createFromFormat('!d-m-Y',$quote['delivery_date'])->format('Y-m-d'),wc_json($input['options']??[]),wc_json($input['messages']??[]),wc_json($quote['attributes'])];
        if ($itemId===null) {
            wc_cart_query($db,'INSERT INTO wc_cart_items (product_id,product_name,quantity,unit_pence,weight,fulfilment,postcode,delivery_date,options_json,messages_json,attributes_json,cart_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',[...$parameters,$cart['id']]);
            $itemId=(int)$db->lastInsertId();
        } else {
            $owned=wc_cart_query($db,'SELECT id FROM wc_cart_items WHERE id=? AND cart_id=? FOR UPDATE',[$itemId,$cart['id']])->fetchColumn();
            if (!$owned) {throw new InvalidArgumentException('Basket item not found.');}
            wc_cart_query($db,'UPDATE wc_cart_items SET product_id=?,product_name=?,quantity=?,unit_pence=?,weight=?,fulfilment=?,postcode=?,delivery_date=?,options_json=?,messages_json=?,attributes_json=? WHERE id=? AND cart_id=?',[...$parameters,$itemId,$cart['id']]);
        }
        if(wc_multi_delivery())wc_cart_query($db,'UPDATE wc_cart_items SET delivery_json=? WHERE id=? AND cart_id=?',[$delivery?wc_json($delivery):null,$itemId,$cart['id']]);
        wc_cart_query($db,'UPDATE wc_carts SET version=version+1 WHERE id=?',[$cart['id']]);
        wc_activity_record($db,(int)$cart['id'],$activityUpdating?'item_updated':'item_added',['product_id'=>$productId,'item_id'=>$itemId]+($activityBefore?['item'=>$activityBefore]:[]));
        $db->commit();return $itemId;
    }catch(Throwable $error){$db->rollBack();throw $error;}
}
function wc_store_remove(PDO $db, array $cart, int $itemId): void {
    wc_cancel_pending($db,(int)$cart['id']);
    $db->beginTransaction();
    try {
        wc_cart_query($db,'SELECT id FROM wc_carts WHERE id=? FOR UPDATE',[$cart['id']]);
        $activityRemoved=wc_cart_query($db,'SELECT * FROM wc_cart_items WHERE id=? AND cart_id=?',[$itemId,$cart['id']])->fetch();
        $delete=wc_cart_query($db,'DELETE FROM wc_cart_items WHERE id=? AND cart_id=?',[$itemId,$cart['id']]);
        if (!$delete->rowCount()) {throw new InvalidArgumentException('Basket item not found.');}
        wc_cart_query($db,'UPDATE wc_carts SET version=version+1 WHERE id=?',[$cart['id']]);
        wc_activity_record($db,(int)$cart['id'],'item_removed',['item_id'=>$itemId,'item'=>$activityRemoved]);
        $db->commit();
    }catch(Throwable $error){$db->rollBack();throw $error;}
}
function wc_cart_subtotal(array $items): int { return array_sum(array_map(static fn($item)=>(int)$item['unit_pence']*(int)$item['quantity'],$items)); }
function wc_shipping(PDO $db, array $items, string $method): int {
    if(wc_multi_delivery())return array_sum(array_column(wc_delivery_groups($db,$items,false),'shipping_pence'));
    if ($method==='collection') {return 0;}
    if ($method!=='delivery') {throw new InvalidArgumentException('Please choose delivery or collection.');}
    $country=wc_cart_query($db,"SELECT region FROM country WHERE code='GB' AND shipping='Yes' AND showonweb='Yes' LIMIT 1")->fetchColumn();
    $weight=array_sum(array_map(static fn($item)=>(int)$item['weight']*(int)$item['quantity'],$items));
    $rates=wc_cart_query($db,'SELECT * FROM shippingrates WHERE region=? ORDER BY str_weight,id',[$country])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rates as $rate) {
        if ($weight >= (int)$rate['str_weight'] && ((int)$rate['end_weight']===0 || $weight <= (int)$rate['end_weight'])) {return wc_cart_money($rate['shippingfee']);}
    }
    throw new InvalidArgumentException('A delivery rate is not available for this basket. Please contact us.');
}
/** Billing is worldwide; delivery always resolves to one validated local address. */
function wc_billing_countries(PDO $db): array {
    return wc_cart_query($db,"SELECT DISTINCT UPPER(code) code,name FROM country WHERE code REGEXP '^[A-Za-z]{2}$' ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
}
function wc_checkout_billing(array $details): array {
    return ['name'=>$details['name'],'address'=>[
        'line1'=>$details['billing_address1'],'line2'=>$details['billing_address2'],
        'city'=>$details['billing_town'],'state'=>$details['billing_state'],
        'postal_code'=>$details['billing_postcode'],'country'=>$details['billing_country'],
    ]];
}
function wc_checkout_details(PDO $db,array $input,array $items): array {
    if(wc_multi_delivery()&&$items)return wc_grouped_checkout_details($db,wc_grouped_input($db,$input,$items),$items);
    return wc_legacy_checkout_details($db,$input,$items);
}
function wc_legacy_checkout_details(PDO $db, array $input, array $items): array {
    $details=[];
    $limits=['name'=>200,'email'=>254,'phone'=>40,'method'=>20,'separate_delivery'=>1,'recipient_name'=>200,
        'address1'=>200,'address2'=>200,'town'=>100,'postcode'=>20,
        'billing_address1'=>200,'billing_address2'=>200,'billing_town'=>100,'billing_state'=>100,'billing_postcode'=>20,'billing_country'=>2];
    foreach($limits as $key=>$limit){
        $value=$input[$key]??($key==='separate_delivery'?'0':'');
        if(!is_string($value)||mb_strlen($value)>$limit){throw new InvalidArgumentException('Please check your contact and address details.');}
        $details[$key]=trim($value);
    }
    if($details['name']===''||!filter_var($details['email'],FILTER_VALIDATE_EMAIL)||$details['phone']===''){throw new InvalidArgumentException('Your name, email and telephone number are required.');}
    if(!in_array($details['method'],['delivery','collection'],true)){throw new InvalidArgumentException('Please choose delivery or collection.');}
    if(!in_array($details['separate_delivery'],['0','1'],true)){throw new InvalidArgumentException('Please choose whether to use a separate delivery address.');}
    $details['billing_postcode']=mb_strtoupper($details['billing_postcode'],'UTF-8');
    $details['billing_country']=strtoupper($details['billing_country']);
    if(!array_key_exists($details['billing_country'],wc_billing_countries($db)))throw new InvalidArgumentException('Please select a valid billing country.');
    if($details['billing_address1']===''||$details['billing_town']==='')throw new InvalidArgumentException('Your billing address and town or city are required.');
    if(in_array($details['billing_country'],['GB','US','CA'],true)&&$details['billing_postcode']==='')throw new InvalidArgumentException('Please enter your billing postcode or ZIP code.');
    if($details['method']==='delivery'){
        if($details['separate_delivery']==='0'){
            if($details['billing_country']!=='GB')throw new InvalidArgumentException('Delivery is available only in our local UK postcode area. Please select a separate delivery address.');
            $details['address1']=$details['billing_address1'];$details['address2']=$details['billing_address2'];
            $details['town']=$details['billing_town'];$details['postcode']=$details['billing_postcode'];
            $details['recipient_name']=$details['name'];
        }
        if($details['address1']===''||$details['town']==='')throw new InvalidArgumentException('A delivery address and town are required.');
        $details['postcode']=wc_cart_postcode($db,$details['postcode']);
        if($details['recipient_name']==='')$details['recipient_name']=$details['name'];
    }else{
        $details['separate_delivery']='0';
        foreach(['address1','address2','town','postcode','recipient_name'] as $key)$details[$key]='';
    }
    $details['country']='GB';
    return $details;
}
function wc_prepare_order(PDO $db,array $cart,array $input): array {
    if(wc_multi_delivery())return wc_prepare_grouped_order($db,$cart,$input);
    $db->beginTransaction();
    try {
        $cart=wc_cart_query($db,'SELECT * FROM wc_carts WHERE id=? FOR UPDATE',[$cart['id']])->fetch(PDO::FETCH_ASSOC);
        if($cart['status']!=='active'){throw new InvalidArgumentException('Your basket is no longer active.');}
        $items=wc_items($db,(int)$cart['id']);if(!$items){throw new InvalidArgumentException('Your basket is empty.');}
        $details=wc_checkout_details($db,$input,$items);
        // Revalidate live catalog prices and delivery rules before taking payment.
        foreach($items as $item){
            $quote=wc_cart_quote($db,(int)$item['product_id'],['quantity'=>$item['quantity'],'fulfilment'=>$item['fulfilment'],'postcode'=>$item['postcode'],'delivery_date'=>(new DateTimeImmutable($item['delivery_date']))->format('d-m-Y'),'options'=>json_decode($item['options_json'],true),'messages'=>json_decode($item['messages_json'],true)]);
            if($quote['unit_pence']!==(int)$item['unit_pence']){throw new InvalidArgumentException('A price has changed. Please update the affected basket item before checking out.');}
        }
        $existing=wc_cart_query($db,'SELECT * FROM wc_orders WHERE cart_id=? AND cart_version=?',[$cart['id'],$cart['version']])->fetch(PDO::FETCH_ASSOC);
        if($existing){$db->commit();return wc_with_order_reference($db,$existing);}
        $subtotal=wc_cart_subtotal($items);$shipping=wc_shipping($db,$items,$details['method']);$public=bin2hex(random_bytes(16));
        wc_cart_query($db,'INSERT INTO wc_orders (public_id,cart_id,cart_version,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$public,$cart['id'],$cart['version'],$cart['currency'],$details['email'],$details['name'],$details['phone'],wc_json($details),$subtotal,$shipping,$subtotal+$shipping]);
        $orderId=(int)$db->lastInsertId();
        foreach($items as $item){wc_cart_query($db,'INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json) VALUES (?,?,?,?,?,?,?,?)',[$orderId,$item['product_id'],$item['product_name'],$item['quantity'],$item['unit_pence'],$details['postcode'],$item['delivery_date'],$item['attributes_json']]);}
        wc_checkout_link_successor($db,$orderId);
        $db->commit();return wc_with_order_reference($db,wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=?',[$orderId])->fetch(PDO::FETCH_ASSOC));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
