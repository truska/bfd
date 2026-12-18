<?php
function wc_delivery_config(): array {return require __DIR__.'/delivery-config.php';}
function wc_multi_delivery(): bool {return PHP_SAPI==='cli'&&defined('WC_DELIVERY_TEST_MODE')?WC_DELIVERY_TEST_MODE:wc_delivery_config()['enabled'];}
function wc_delivery_fee(PDO $db): int {
    $value=wc_cart_query($db,"SELECT value_json FROM wc_settings WHERE site_key=? AND name='delivery.fixed_fee_pence'",[wc_delivery_config()['site_key']])->fetchColumn();
    $fee=$value!==false?json_decode($value,true):null;
    if(!is_int($fee)||$fee<0||$fee>99999)throw new RuntimeException('Delivery fee is not configured.');return $fee;
}
function wc_address_normalize(PDO $db,array $address): array {
    $result=[];
    foreach(['address1'=>200,'address2'=>200,'address3'=>200,'town'=>100,'postcode'=>20] as $field=>$max){
        $value=$address[$field]??'';
        if(!is_string($value)||mb_strlen($value)>$max)throw new InvalidArgumentException('Please check the delivery address.');
        $result[$field]=trim($value);
    }
    if($result['address1']===''||$result['town']==='')throw new InvalidArgumentException('Please select or enter a full delivery address.');
    $result['postcode']=wc_cart_postcode($db,$result['postcode']);$result['country']='GB';
    // Include every property/sub-building line, but not recipient names or instructions.
    $parts=array_map(static fn($value)=>mb_strtoupper(preg_replace('/\s+/u',' ',trim($value)),'UTF-8'),array_values($result));
    $result['address_key']=hash('sha256',implode('|',$parts));
    $result['source']=($address['source']??'')==='ideal'?'ideal':'manual';
    $result['provider_id']=is_string($address['provider_id']??null)?mb_substr($address['provider_id'],0,120):'';
    return $result;
}
function wc_address_label(array $address): string {return implode(', ',array_filter([$address['address1']??'',$address['address2']??'',$address['address3']??'',$address['town']??'',$address['postcode']??'']));}
function wc_item_delivery(PDO $db,array $input,int $cartId,?array $fallback=null): ?array {
    if(($input['fulfilment']??'delivery')==='collection')return null;
    $postcode=wc_cart_postcode($db,is_string($input['postcode']??null)?$input['postcode']:'');
    $token=$input['address_token']??'';if(!is_string($token))throw new InvalidArgumentException('Please select a delivery address.');
    if($token==='keep'&&$fallback&&($fallback['postcode']??'')===$postcode){$address=$fallback;}
    elseif(str_starts_with($token,'existing:')){
        $id=filter_var(substr($token,9),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $stored=$id?wc_cart_query($db,'SELECT delivery_json FROM wc_cart_items WHERE id=? AND cart_id=?',[$id,$cartId])->fetchColumn():false;
        $address=$stored?json_decode($stored,true):null;
        if(!is_array($address)||($address['postcode']??'')!==$postcode)throw new InvalidArgumentException('Please select a valid address from your basket.');
    }elseif($token==='manual'){
        $address=['postcode'=>$postcode];foreach(['address1','address2','address3','town'] as $field)$address[$field]=$input['delivery_'.$field]??'';
    }else{
        $choice=$_SESSION['wc_address_choices'][$token]??null;
        if(!is_array($choice)||($choice['expires']??0)<time()||($choice['address']['postcode']??'')!==$postcode)throw new InvalidArgumentException('Please find and select a delivery address again.');
        $address=$choice['address'];
    }
    $address=wc_address_normalize($db,$address);
    if($fallback&&($fallback['address_key']??'')===$address['address_key']&&isset($fallback['shared_instructions']))$address['shared_instructions']=$fallback['shared_instructions'];
    foreach(['recipient_name'=>200,'instructions'=>2000] as $key=>$max){
        $value=$input[$key]??($fallback[$key]??'');
        if(!is_string($value)||mb_strlen($value)>$max)throw new InvalidArgumentException('Please check the recipient or delivery instructions.');$address[$key]=trim($value);
    }
    if($address['recipient_name']==='')throw new InvalidArgumentException('Please enter the recipient’s name.');
    return $address;
}
function wc_delivery_groups(PDO $db,array $items,bool $strict=true): array {
    $groups=[];$fee=wc_delivery_fee($db);
    foreach($items as $item){
        $method=$item['fulfilment'];$date=$item['delivery_date'];
        $address=$item['delivery_json']?json_decode($item['delivery_json'],true):null;
        if($method==='delivery'){
            if(!is_array($address)){
                if($strict)throw new InvalidArgumentException('Please complete the delivery address for every item in your basket.');
                $key='incomplete-'.$item['id'];
            }else{try{$address=array_merge($address,wc_address_normalize($db,$address));$key=hash('sha256',$address['address_key'].'|'.$date.'|delivery');}catch(InvalidArgumentException $error){if($strict)throw $error;$address=null;$key='incomplete-'.$item['id'];}}
        }else{$key=hash('sha256','collection|'.$date);$address=null;}
        if(!isset($groups[$key]))$groups[$key]=['key'=>$key,'method'=>$method,'date'=>$date,'address'=>$address,'recipients'=>[],'instructions'=>'','shipping_pence'=>$method==='delivery'?$fee:0,'items'=>[]];
        if($address){
            if(($address['recipient_name']??'')!=='')$groups[$key]['recipients'][]=$address['recipient_name'];
            if(($address['shared_instructions']??'')!==''&&!str_contains("\n".$groups[$key]['instructions']."\n","\n".$address['shared_instructions']."\n"))$groups[$key]['instructions'].=($groups[$key]['instructions']!==''?"\n":'').$address['shared_instructions'];
        }
        $groups[$key]['items'][]=['id'=>(int)$item['id'],'product_name'=>$item['product_name'],'quantity'=>(int)$item['quantity'],'unit_pence'=>(int)$item['unit_pence'],'recipient_name'=>$address['recipient_name']??'','instructions'=>$address['instructions']??''];
    }
    foreach($groups as &$group)$group['recipients']=array_values(array_unique($group['recipients']));unset($group);
    return array_values($groups);
}
function wc_grouped_checkout_details(PDO $db,array $input,array $items): array {
    // Reuse worldwide billing validation without applying it as a delivery address.
    $buyer=array_merge($input,['method'=>'collection','separate_delivery'=>'0']);
    $details=wc_legacy_checkout_details($db,$buyer,[]);
    $reuse=$input['billing_delivery_key']??'';
    $groups=wc_delivery_groups($db,$items);
    if(!is_string($reuse))throw new InvalidArgumentException('Please select a billing address.');
    // Reuse is applied before billing validation by the caller helper below.
    $notes=$input['delivery_instructions']??[];
    if(!is_array($notes))throw new InvalidArgumentException('Please check delivery instructions.');
    $known=array_column($groups,'key');foreach($notes as $key=>$value)if(!in_array($key,$known,true)||!is_string($value)||mb_strlen($value)>2000)throw new InvalidArgumentException('Your delivery instructions need updating. Please reload the basket.');
    foreach($groups as &$group)if(array_key_exists($group['key'],$notes))$group['instructions']=trim($notes[$group['key']]);unset($group);
    $details['delivery_instructions']=array_column($groups,'instructions','key');
    $details['deliveries']=$groups;
    $deliveries=array_values(array_filter($groups,static fn($group)=>$group['method']==='delivery'));
    $details['method']=count($deliveries)===count($groups)?'delivery':($deliveries?'mixed':'collection');
    if(count($deliveries)===1){foreach(['address1','address2','town','postcode'] as $key)$details[$key]=$deliveries[0]['address'][$key];$details['recipient_name']=implode(', ',$deliveries[0]['recipients']);}
    $details['billing_delivery_key']=$reuse;
    return $details;
}
function wc_grouped_input(PDO $db,array $input,array $items): array {
    $key=$input['billing_delivery_key']??'';
    if(!is_string($key))throw new InvalidArgumentException('Please select your billing address.');
    if($key!==''){
        $found=null;foreach(wc_delivery_groups($db,$items) as $group)if($group['key']===$key&&$group['method']==='delivery')$found=$group['address'];
        if(!$found)throw new InvalidArgumentException('Please choose an address in this basket or enter a separate billing address.');
        foreach(['address1','address2','town','postcode'] as $field)$input['billing_'.$field]=$found[$field];
        $input['billing_country']='GB';$input['billing_state']='';
        if($found['address3']!=='')$input['billing_address2']=implode(', ',array_filter([$found['address2'],$found['address3']]));
    }
    return $input;
}
function wc_prepare_grouped_order(PDO $db,array $cart,array $input): array {
    $db->beginTransaction();
    try{
        $cart=wc_cart_query($db,'SELECT * FROM wc_carts WHERE id=? FOR UPDATE',[$cart['id']])->fetch(PDO::FETCH_ASSOC);
        if(!$cart||$cart['status']!=='active')throw new InvalidArgumentException('Your basket is no longer active.');
        $items=wc_items($db,(int)$cart['id']);if(!$items)throw new InvalidArgumentException('Your basket is empty.');
        $details=wc_grouped_checkout_details($db,wc_grouped_input($db,$input,$items),$items);
        foreach($items as $item){
            $quote=wc_cart_quote($db,(int)$item['product_id'],['quantity'=>$item['quantity'],'fulfilment'=>$item['fulfilment'],'postcode'=>$item['postcode'],'delivery_date'=>(new DateTimeImmutable($item['delivery_date']))->format('d-m-Y'),'options'=>json_decode($item['options_json'],true),'messages'=>json_decode($item['messages_json'],true)]);
            if($quote['unit_pence']!==(int)$item['unit_pence'])throw new InvalidArgumentException('A price has changed. Please update that item before paying.');
        }
        $existing=wc_cart_query($db,'SELECT * FROM wc_orders WHERE cart_id=? AND cart_version=?',[$cart['id'],$cart['version']])->fetch(PDO::FETCH_ASSOC);
        if($existing){if(!wc_checkout_pending_matches($existing,$details,wc_order_test_payment($existing)!==null))throw new InvalidArgumentException('Your checkout details have changed. Please reload checkout.');$db->commit();return wc_with_order_reference($db,$existing);}
        $subtotal=wc_cart_subtotal($items);$shipping=array_sum(array_column($details['deliveries'],'shipping_pence'));$public=bin2hex(random_bytes(16));
        wc_cart_query($db,'INSERT INTO wc_orders (public_id,cart_id,cart_version,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$public,$cart['id'],$cart['version'],$cart['currency'],$details['email'],$details['name'],$details['phone'],wc_json($details),$subtotal,$shipping,$subtotal+$shipping]);$orderId=(int)$db->lastInsertId();
        foreach($details['deliveries'] as $group){foreach($group['items'] as $reference){
            $item=current(array_filter($items,static fn($row)=>(int)$row['id']===$reference['id']));
            $lineAddress=$item['delivery_json']?json_decode($item['delivery_json'],true):null;
            $snapshot=['line_instructions'=>$lineAddress['instructions']??'','recipient_name'=>$lineAddress['recipient_name']??'','key'=>$group['key'],'address'=>$group['address'],'method'=>$group['method'],'date'=>$group['date'],'instructions'=>$group['instructions']];
            wc_cart_query($db,'INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json,delivery_json) VALUES (?,?,?,?,?,?,?,?,?)',[$orderId,$item['product_id'],$item['product_name'],$item['quantity'],$item['unit_pence'],$item['postcode'],$item['delivery_date'],$item['attributes_json'],wc_json($snapshot)]);
        }}
        wc_checkout_link_successor($db,$orderId);
        $db->commit();return wc_with_order_reference($db,wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=?',[$orderId])->fetch(PDO::FETCH_ASSOC));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
function wc_delivery_instructions(PDO $db,array $cart,string $key,string $instructions): void {
    if(mb_strlen($instructions)>2000)throw new InvalidArgumentException('Please limit delivery instructions to 2,000 characters.');
    wc_cancel_pending($db,(int)$cart['id']);$db->beginTransaction();
    try{
        $status=wc_cart_query($db,'SELECT status FROM wc_carts WHERE id=? FOR UPDATE',[$cart['id']])->fetchColumn();if($status!=='active')throw new InvalidArgumentException('Your basket has changed.');
        $items=wc_items($db,(int)$cart['id']);$found=null;foreach(wc_delivery_groups($db,$items,false) as $group)if($group['key']===$key&&$group['method']==='delivery'&&$group['address'])$found=$group;
        if(!$found)throw new InvalidArgumentException('Delivery group not found.');
        foreach($found['items'] as $reference){$item=current(array_filter($items,static fn($row)=>(int)$row['id']===$reference['id']));$address=json_decode($item['delivery_json'],true);$address['shared_instructions']=trim($instructions);wc_cart_query($db,'UPDATE wc_cart_items SET delivery_json=? WHERE id=? AND cart_id=?',[wc_json($address),$reference['id'],$cart['id']]);}
        wc_cart_query($db,'UPDATE wc_carts SET version=version+1 WHERE id=?',[$cart['id']]);wc_activity_record($db,(int)$cart['id'],'notes_updated');$db->commit();
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
