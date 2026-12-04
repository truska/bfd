<?php
/** Read-only log queries. Never select mail bodies, attachments or access-link payloads. */
function wc_logs_definition(string $kind): array
{
    if ($kind === 'actions') return [
        'title'=>'Action Log','singular'=>'action','from'=>' FROM wc_audit_log a LEFT JOIN wc_admin_users u ON u.id=a.actor_id',
        'columns'=>['id'=>['ID','a.id','number'],'date'=>['Date','a.created_at','date'],
            'actor'=>['Account',"COALESCE(u.email,IF(a.actor_id IS NULL,'System',CONCAT('Former Account #',a.actor_id)))",'text'],
            'action'=>['Action','a.action','text'],'type'=>['Record Type','a.target_type','text'],'reference'=>['Reference','a.target_id','text']],
        'select'=>"a.id,a.created_at,a.action,a.target_type,a.target_id,COALESCE(u.email,IF(a.actor_id IS NULL,'System',CONCAT('Former Account #',a.actor_id))) AS actor",
        'sort'=>'date','id'=>'a.id',
    ];
    if ($kind !== 'emails') throw new InvalidArgumentException('Unknown log.');
    $json=static fn(string $path)=>"CASE WHEN JSON_VALID(m.payload_json) THEN JSON_EXTRACT(m.payload_json,'$.".$path."') ELSE NULL END";
    $subject='JSON_UNQUOTE('.$json('subject').')';
    return [
        'title'=>'Email Log','singular'=>'email','from'=>' FROM wc_mail_outbox m',
        'columns'=>['id'=>['ID','m.id','number'],'created'=>['Queued','m.created_at','date'],'sent'=>['Sent','m.sent_at','date'],
            'category'=>['Category','m.category','text'],'subject'=>['Subject',$subject,'text'],
            'recipient'=>['Requested To','CAST('.$json('to[*].email').' AS CHAR)','text'],
            'status'=>['Status','m.status','status'],'attempts'=>['Attempts','m.attempts','number']],
        'select'=>'m.id,m.category,m.status,m.attempts,m.created_at,m.sent_at,m.available_at,m.last_error,'.$subject.' AS subject,'.$json('to').' AS to_json,'.$json('cc').' AS cc_json,'.$json('bcc').' AS bcc_json,'.$json('reply_to').' AS reply_to_json',
        'sort'=>'sent','id'=>'m.id',
    ];
}
function wc_logs_list(PDO $db,string $kind,array $input): array
{
    $definition=wc_logs_definition($kind);
    $get=static fn(string $key)=>is_string($input[$key]??null)?mb_substr(trim($input[$key]),0,200):'';
    $sort=isset($definition['columns'][$get('sort')])?$get('sort'):$definition['sort'];
    $direction=$get('direction')==='asc'?'asc':'desc';$filters=[];$where=[];$params=[];$errors=[];
    foreach($definition['columns'] as $key=>[$label,$sql,$type]){
        $value=$get($key);
        if($kind==='emails'&&$key==='status'&&!array_key_exists('status',$input))$value='sent';
        $filters[$key]=$value;
        if($value==='')continue;
        if($type==='date'){
            $bounds=wc_local_day_bounds($value);
            if($bounds){$where[]=$sql.'>=? AND '.$sql.'<?';array_push($params,...$bounds);}
            else{$where[]='1=0';$errors[]=$label.': enter a date as DD/MM/YYYY.';}
        }elseif($type==='number'){
            if(!preg_match('/^\d{1,18}$/D',$value)){$where[]='1=0';$errors[]=$label.': enter a whole number.';}
            else{$where[]=$sql.'=?';$params[]=$value;}
        }elseif($type==='status'){
            if(!in_array($value,['sent','pending','sending','failed'],true)){$where[]='1=0';$errors[]='Select a valid email status.';}
            else{$where[]=$sql.'=?';$params[]=$value;}
        }else{$where[]=$sql.' LIKE ?';$params[]='%'.$value.'%';}
    }
    $from=$definition['from'].($where?' WHERE '.implode(' AND ',$where):'');
    $count=(int)wc_cart_query($db,'SELECT COUNT(*)'.$from,$params)->fetchColumn();
    $pages=max(1,(int)ceil($count/20));$page=min($pages,max(1,(int)$get('page')));
    $rows=wc_cart_query($db,'SELECT '.$definition['select'].$from.' ORDER BY '.$definition['columns'][$sort][1].' '.$direction.','.$definition['id'].' DESC LIMIT 20 OFFSET '.(($page-1)*20),$params)->fetchAll(PDO::FETCH_ASSOC);
    return compact('definition','rows','count','pages','page','filters','sort','direction','errors');
}
function wc_logs_detail(PDO $db,string $kind,int $id): ?array
{
    $definition=wc_logs_definition($kind);
    $extra=$kind==='actions'?',a.details_json':'';
    return wc_cart_query($db,'SELECT '.$definition['select'].$extra.$definition['from'].' WHERE '.$definition['id'].'=?',[$id])->fetch(PDO::FETCH_ASSOC)?:null;
}
function wc_logs_addresses(mixed $json): string
{
    $addresses=is_string($json)?json_decode($json,true):null;
    if(!is_array($addresses))return '—';
    $result=[];
    foreach($addresses as $address){
        if(is_array($address)&&is_string($address['email']??null))$result[]=mb_substr($address['email'],0,254);
    }
    return $result?implode(', ',$result):'—';
}
function wc_logs_action_details(mixed $json): array
{
    $details=is_string($json)?json_decode($json,true):null;
    if(!is_array($details))return [];
    $allowed=['amount_pence','before_pence','after_pence','refund_id','queue_id','media_id','fields','sections','images','ratio','fit','widths','available','reason','code','stripe_refund_id','delivery_key','previous_job_status','job_status','indexing_before','indexing_after','cancellation_kind','reason_code','successor_order','failure_code','decline_code','stripe_event_id'];
    $result=[];
    foreach($allowed as $key){
        if(!array_key_exists($key,$details))continue;
        $value=$details[$key];
        if(is_array($value)){
            $value=array_slice(array_filter($value,static fn($v)=>is_scalar($v)||$v===null),0,40);
            $value=implode(', ',array_map(static fn($v)=>mb_substr((string)$v,0,200),$value));
        }elseif(is_bool($value))$value=$value?'Yes':'No';
        elseif(!is_scalar($value)&&$value!==null)continue;
        $result[ucwords(str_replace('_',' ',$key))]=mb_substr((string)$value,0,2000);
    }
    return $result;
}
function wc_logs_cell(string $kind,string $key,array $row): string
{
    if(in_array($key,['date','created','sent'],true))return wc_local_date($row[match($key){'date','created'=>'created_at',default=>'sent_at'}]??null);
    if($kind==='emails'&&$key==='recipient')return wc_logs_addresses($row['to_json']??null);
    if($kind==='actions')$key=match($key){'type'=>'target_type','reference'=>'target_id',default=>$key};
    return (string)($row[$key]??'—');
}
