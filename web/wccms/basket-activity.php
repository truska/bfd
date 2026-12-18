<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
wc_admin_require($conn,'orders.view');
require_once dirname(__DIR__,2).'/private/commerce/basket-activity-view.php';
$log=wc_activity_list($conn,$_GET);
$query=array_filter($log['filters']+['sort'=>$log['sort'],'direction'=>$log['direction'],'tests'=>$log['tests']?'1':'','only_errors'=>$log['onlyErrors']?'1':''],static fn($v)=>$v!=='');
$link=static fn(array $changes)=>'?'.http_build_query(array_merge($query,$changes));
$detail=null;$events=[];$attempts=[];$eventPage=1;$eventPages=1;
if(isset($_GET['view'])){
    $id=filter_var($_GET['view'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $detail=$id?wc_cart_query($conn,'SELECT a.*,('.wc_activity_status_sql().') AS status FROM wc_basket_activity a WHERE a.cart_id=? AND a.last_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY)',[$id])->fetch():null;
    if(!$detail){http_response_code(404);exit('Basket activity not found.');}
    $n=(int)wc_cart_query($conn,'SELECT COUNT(*) FROM wc_basket_events WHERE cart_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY)',[$id])->fetchColumn();
    $eventPages=max(1,(int)ceil($n/20));$eventPage=min($eventPages,max(1,(int)($_GET['event_page']??1)));
    $events=wc_cart_query($conn,'SELECT id,event_code,source,details_json,created_at,ip_address FROM wc_basket_events WHERE cart_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 DAY) ORDER BY id DESC LIMIT 20 OFFSET '.(($eventPage-1)*20),[$id])->fetchAll();
    $attempts=wc_cart_query($conn,'SELECT id,public_id,status,created_at FROM wc_orders WHERE cart_id=? ORDER BY id DESC',[$id])->fetchAll();
}
$today=wc_activity_today($conn,$log['tests']);
wc_page_start('Basket Activity',true);
require dirname(__DIR__).'/includes/cms-basket-activity.php';
wc_page_end();
