<?php
require_once dirname(__DIR__,2).'/private/commerce/logs.php';
$log=wc_logs_list($conn,$logKind,$_GET);
$detail=null;
if(isset($_GET['view'])){
    $id=filter_var($_GET['view'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $detail=$id?wc_logs_detail($conn,$logKind,$id):null;
    if(!$detail){http_response_code(404);exit('Log entry not found.');}
}
wc_page_start($log['definition']['title'],true);
if($logKind==='actions'){
    echo '<p class="text-muted">Actions currently recorded by the CMS. This log will be developed further as more activity is covered.</p>';
}else{
    $policy=require dirname(__DIR__,2).'/private/mail/policy.php';
    echo '<p class="text-muted">Sent emails are shown by default. Sent means accepted by the mail transport; inbox delivery is not tracked. Select another status to inspect queued or failed emails.</p>';
    if($policy['development'])echo '<p class="alert alert-info">Test email routing is active: outgoing recipients and Reply-To are redirected to '.wc_e($policy['recipient']).'. This log shows the requested recipients stored with each email.</p>';
}
require __DIR__.'/cms-logs-table.php';
wc_page_end();
