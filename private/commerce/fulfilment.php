<?php
function wc_job_statuses(): array {return ['not_started'=>'Not Started','in_progress'=>'In Progress','completed'=>'Completed'];}
function wc_fulfilment_ready(PDO $db): bool {
    try{wc_cart_query($db,'SELECT order_id FROM wc_order_jobs LIMIT 0');return true;}
    catch(PDOException $error){if($error->getCode()==='42S02')return false;throw $error;}
}
/** Read immutable order snapshots only. Never regroup against current delivery settings. */
function wc_order_deliveries(array $order,array $items): array {
    $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    $groups=[];
    if(isset($details['deliveries'])){
        foreach($details['deliveries'] as $index=>$group){
            if(!is_string($group['key']??null)||!preg_match('/^[a-f0-9]{64}$/D',$group['key'])||isset($groups[$group['key']]))throw new RuntimeException('Invalid delivery snapshot.');
            $group['number']=$index+1;$group['items']=[];$groups[$group['key']]=$group;
        }
        foreach($items as $item){
            $snapshot=json_decode($item['delivery_json']??'null',true,512,JSON_THROW_ON_ERROR);
            $key=$snapshot['key']??'';
            if(!isset($groups[$key]))throw new RuntimeException('An order item has no matching delivery snapshot.');
            $item['note_recipient']=$snapshot['recipient_name']??'';$item['note_instructions']=$snapshot['line_instructions']??'';
            $groups[$key]['items'][]=$item;
        }
    }else{
        $method=$details['method']??'delivery';
        $address=$method==='collection'?null:['address1'=>$details['address1']??'','address2'=>$details['address2']??'','address3'=>'','town'=>$details['town']??'','postcode'=>$details['postcode']??''];
        foreach($items as $item){
            $key=hash('sha256','legacy|'.$method.'|'.$item['delivery_date'].'|'.wc_address_label($address??[]));
            if(!isset($groups[$key]))$groups[$key]=['key'=>$key,'number'=>count($groups)+1,'method'=>$method,'date'=>$item['delivery_date'],'address'=>$address,'recipients'=>[($details['recipient_name']??'')?:$order['customer_name']],'instructions'=>'','items'=>[]];
            $item['note_recipient']=($details['recipient_name']??'')?:$order['customer_name'];$item['note_instructions']='';$groups[$key]['items'][]=$item;
        }
    }
    foreach($groups as $group)if(!$group['items'])throw new RuntimeException('A delivery snapshot has no order items.');
    return array_values($groups);
}
function wc_order_jobs(PDO $db,int $orderId): array {
    $rows=wc_cart_query($db,'SELECT * FROM wc_order_jobs WHERE order_id=?',[$orderId])->fetchAll(PDO::FETCH_ASSOC);
    return array_column($rows,null,'delivery_key');
}
/** Missing rows are Not Started; GET/printing previews never mutate jobs. */
function wc_job_change(PDO $db,int $actor,int $orderId,string $key,string $action,int $expectedVersion): void {
    if(!wc_admin_can($db,$actor,'orders.process'))throw new InvalidArgumentException('You do not have permission to process orders.');
    if(!in_array($action,['confirm_printed','start','complete'],true))throw new InvalidArgumentException('Choose a valid job action.');
    $db->beginTransaction();
    try{
        $order=wc_cart_query($db,'SELECT * FROM wc_orders WHERE id=? FOR UPDATE',[$orderId])->fetch(PDO::FETCH_ASSOC);
        if(!$order||!in_array($order['status'],['paid','partially_refunded'],true))throw new InvalidArgumentException('Only paid, non-fully-refunded orders can be processed.');
        $items=wc_cart_query($db,'SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id',[$orderId])->fetchAll(PDO::FETCH_ASSOC);
        if(!in_array($key,array_column(wc_order_deliveries($order,$items),'key'),true))throw new InvalidArgumentException('This delivery does not belong to the order.');
        $job=wc_cart_query($db,'SELECT * FROM wc_order_jobs WHERE order_id=? AND delivery_key=? FOR UPDATE',[$orderId,$key])->fetch(PDO::FETCH_ASSOC);
        if(($job?(int)$job['version']:0)!==$expectedVersion)throw new InvalidArgumentException('This job has changed. Reload the page before trying again.');
        $before=$job['status']??'not_started';
        if($action==='complete'&&$before!=='in_progress')throw new InvalidArgumentException('Start this job before marking it completed.');
        if($action==='start'&&$before!=='not_started')throw new InvalidArgumentException('This job has already started.');
        if(!$job)wc_cart_query($db,'INSERT INTO wc_order_jobs (order_id,delivery_key) VALUES (?,?)',[$orderId,$key]);
        $after=$action==='complete'?'completed':($before==='not_started'?'in_progress':$before);
        if($action==='confirm_printed'){
            wc_cart_query($db,'UPDATE wc_order_jobs SET status=?,print_count=print_count+1,first_printed_at=COALESCE(first_printed_at,UTC_TIMESTAMP()),last_printed_at=UTC_TIMESTAMP(),started_at=COALESCE(started_at,UTC_TIMESTAMP()),updated_by=?,version=version+1 WHERE order_id=? AND delivery_key=?',[$after,$actor,$orderId,$key]);
        }else{
            wc_cart_query($db,'UPDATE wc_order_jobs SET status=?,started_at=COALESCE(started_at,UTC_TIMESTAMP()),completed_at=IF(?=\'completed\',UTC_TIMESTAMP(),completed_at),updated_by=?,version=version+1 WHERE order_id=? AND delivery_key=?',[$after,$after,$actor,$orderId,$key]);
        }
        wc_audit($db,$actor,$action==='confirm_printed'?'fulfilment.print_confirmed':'fulfilment.status_changed','order',$order['public_id'],['delivery_key'=>$key,'previous_job_status'=>$before,'job_status'=>$after]);
        $db->commit();
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
/** Aggregate reflects every delivery, including those without a saved job row. */
function wc_order_job_status_sql(string $alias='o'): string {
    if($alias!=='o')throw new InvalidArgumentException('Invalid order alias.');
    $count="COALESCE(NULLIF(JSON_LENGTH(JSON_EXTRACT(o.delivery_json,'$.deliveries')),0),(SELECT COUNT(DISTINCT oi.delivery_date) FROM wc_order_items oi WHERE oi.order_id=o.id),1)";
    return "CASE WHEN (SELECT COUNT(*) FROM wc_order_jobs j WHERE j.order_id=o.id AND j.status='completed') >= GREATEST(1,$count) THEN 'completed' WHEN EXISTS (SELECT 1 FROM wc_order_jobs j WHERE j.order_id=o.id AND j.status IN ('in_progress','completed')) THEN 'in_progress' ELSE 'not_started' END";
}
