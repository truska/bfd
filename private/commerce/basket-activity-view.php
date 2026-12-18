<?php
function wc_activity_status_sql(): string {
    return "CASE WHEN EXISTS (SELECT 1 FROM wc_orders o WHERE o.cart_id=a.cart_id AND o.status IN ('paid','partially_refunded','refunded')) THEN 'paid' WHEN a.last_stage='checkout_paused' THEN 'paused' WHEN a.item_count=0 AND EXISTS (SELECT 1 FROM wc_basket_events e WHERE e.cart_id=a.cart_id AND e.event_code='item_removed') THEN 'emptied' WHEN a.last_stage IN ('payment_error','payment_failed','buy_rejected','checkout_invalid') THEN 'failed' WHEN a.last_stage='checkout_closed' THEN 'closed' WHEN a.last_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 MINUTE) THEN 'inactive' WHEN a.last_stage IN ('payment_started','payment_ready','pay_clicked') THEN 'payment' WHEN a.last_stage='checkout_started' THEN 'checkout' ELSE 'active' END";
}
function wc_activity_statuses(): array {return ['active'=>'Active','checkout'=>'Checkout Started','payment'=>'Payment Started','paid'=>'Paid','paused'=>'Checkout Paused','failed'=>'Failed Attempt','closed'=>'Checkout Closed','emptied'=>'Emptied','inactive'=>'Inactive'];}
function wc_activity_columns(): array {
    return ['basket'=>['Basket','a.cart_id','number'],'first'=>['First Activity','a.first_at','date'],'last'=>['Last Activity','a.last_at','date'],'buyer'=>['Buyer','a.buyer_name','text'],'email'=>['Email','a.buyer_email','text'],'phone'=>['Telephone','a.buyer_phone','text'],'ip'=>['IP Address','a.last_ip','ip'],'products'=>['Products','a.products','text'],'status'=>['Stage',wc_activity_status_sql(),'status'],'value'=>['Items Value','a.total_pence','money'],'errors'=>['Errors','a.error_count','number']];
}
function wc_activity_list(PDO $db,array $input): array {
    $get=static fn($k)=>is_string($input[$k]??null)?mb_substr(trim($input[$k]),0,200):'';
    $columns=wc_activity_columns();$filters=[];$errors=[];
    $sort=isset($columns[$get('sort')])?$get('sort'):'last';$direction=$get('direction')==='asc'?'asc':'desc';
    $tests=$get('tests')==='1';$onlyErrors=$get('only_errors')==='1';
    $where=['a.last_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY)'];$params=[];
    if(!$tests)$where[]='a.is_test=0';if($onlyErrors)$where[]='a.error_count>0';
    foreach($columns as $key=>[$label,$sql,$type]){
        $v=$get($key);$filters[$key]=$v;if($v==='')continue;
        if($type==='ip'){
            $ip=wc_activity_normalize_ip($v);
            if($ip===null){$where[]='1=0';$errors[]='Enter a complete IPv4 or IPv6 address.';}
            else{$where[]="EXISTS (SELECT 1 FROM wc_basket_events ip_event WHERE ip_event.cart_id=a.cart_id AND ip_event.ip_address=? AND ip_event.created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY))";$params[]=$ip;$filters[$key]=$ip;}
        }
        elseif($type==='date'){$bounds=wc_local_day_bounds($v);if($bounds){$where[]=$sql.'>=? AND '.$sql.'<?';array_push($params,...$bounds);}else{$where[]='1=0';$errors[]=$label.': use DD/MM/YYYY.';}}
        elseif($type==='number'){if(ctype_digit($v)){$where[]=$sql.'=?';$params[]=$v;}else{$where[]='1=0';$errors[]=$label.': use a whole number.';}}
        elseif($type==='money'){if(preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$v)){$where[]=$sql.'=?';$params[]=wc_cart_money($v);}else{$where[]='1=0';$errors[]='Enter an amount in pounds.';}}
        elseif($type==='status'){if(isset(wc_activity_statuses()[$v])){$where[]='('.$sql.')=?';$params[]=$v;}else $where[]='1=0';}
        else{$where[]=$sql.' LIKE ?';$params[]='%'.$v.'%';}
    }
    $from=' FROM wc_basket_activity a WHERE '.implode(' AND ',$where);
    $count=(int)wc_cart_query($db,'SELECT COUNT(*)'.$from,$params)->fetchColumn();$pages=max(1,(int)ceil($count/20));$page=min($pages,max(1,(int)$get('page')));
    $rows=wc_cart_query($db,'SELECT a.*,('.wc_activity_status_sql().') AS status'.$from.' ORDER BY '.$columns[$sort][1].' '.$direction.',a.cart_id DESC LIMIT 20 OFFSET '.(($page-1)*20),$params)->fetchAll();
    return compact('columns','filters','errors','sort','direction','tests','onlyErrors','count','pages','page','rows');
}
function wc_activity_cell(string $key,array $row): string {
    if($key==='first'||$key==='last')return wc_local_date($row[$key.'_at']);
    if($key==='status')return wc_activity_statuses()[$row['status']]??$row['status'];
    if($key==='value')return '£'.wc_cart_decimal((int)$row['total_pence']);
    $field=['basket'=>'cart_id','buyer'=>'buyer_name','email'=>'buyer_email','phone'=>'buyer_phone','ip'=>'last_ip','errors'=>'error_count'][$key]??$key;
    return (string)(($row[$field]??'')!==''?$row[$field]:'—');
}
function wc_activity_today(PDO $db,bool $tests): array {
    $bounds=wc_local_day_bounds(date('d/m/Y'));
    return wc_cart_query($db,"SELECT COUNT(DISTINCT e.cart_id) AS baskets,COUNT(DISTINCT CASE WHEN e.event_code='checkout_started' THEN e.cart_id END) AS checkouts,COUNT(DISTINCT CASE WHEN e.event_code='payment_confirmed' AND e.source='server' THEN e.cart_id END) AS paid,COUNT(DISTINCT CASE WHEN e.event_code IN ('buy_rejected','checkout_invalid','payment_error','payment_failed','browser_error','validation_failed','address_error','server_error') THEN e.cart_id END) AS errors FROM wc_basket_events e INNER JOIN wc_basket_activity a ON a.cart_id=e.cart_id WHERE e.created_at>=? AND e.created_at<?".($tests?'':' AND a.is_test=0'),$bounds)->fetch();
}
