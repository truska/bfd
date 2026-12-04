<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/commerce/delivery-note-view.php';
$admin=wc_admin_require($conn,'orders.view');
$id=filter_var($_GET['order']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$order=$id?wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC):false;
if(!$order){http_response_code(404);exit('Order not found.');}
$order=wc_with_order_reference($conn,$order);
if(!in_array($order['status'],['paid','partially_refunded','refunded'],true)){http_response_code(409);exit('Delivery notes are available after payment is confirmed.');}
if(!wc_fulfilment_ready($conn)){http_response_code(503);wc_page_start('Delivery Notes',true);echo '<p class="alert alert-warning">Delivery job tracking needs its database update before notes can be printed.</p>';wc_page_end();exit;}
$items=wc_cart_query($conn,'SELECT * FROM wc_order_items WHERE order_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
$groups=wc_order_deliveries($order,$items);
$selected=$_GET['delivery']??'';
if(!is_string($selected)||($selected!==''&&!in_array($selected,array_column($groups,'key'),true))){http_response_code(404);exit('Delivery not found.');}
$canProcess=wc_admin_can($conn,(int)$admin['id'],'orders.process')&&in_array($order['status'],['paid','partially_refunded'],true);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check('admin');
    try{
        $key=$_POST['delivery_key']??null;$action=$_POST['action']??null;
        $version=filter_var($_POST['version']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if(!is_string($key)||!is_string($action)||$version===false||$version===null)throw new InvalidArgumentException('Reload the job before trying again.');
        wc_job_change($conn,(int)$admin['id'],$id,$key,$action,$version);
        wc_flash($action==='confirm_printed'?'Print confirmed. Job progress saved.':'Job progress saved.','success');
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){error_log('Delivery job update failed ('.get_class($error).').');wc_flash('The job could not be updated. Please try again.','danger');}
    wc_redirect('/wccms/delivery-notes.php?order='.$id.($selected!==''?'&delivery='.rawurlencode($selected):''));
}
$jobs=wc_order_jobs($conn,$id);
if($selected!=='')$groups=array_values(array_filter($groups,static fn($group)=>$group['key']===$selected));
wc_page_start('Delivery Notes — '.wc_order_reference($order).($selected!==''?' — Job '.$groups[0]['number']:''),true);
?>
<link rel="stylesheet" href="/css/delivery-notes.css?v=1">
<div class="note-toolbar"><a class="btn btn-outline-secondary" href="order.php?id=<?=$id?>">Back to Order</a><button class="btn btn-primary" type="button" data-print-delivery-notes>Print <?=count($groups)>1?'All Delivery Notes':'Delivery Note'?></button><?php if($selected!==''): ?><a class="btn btn-outline-secondary" href="?order=<?=$id?>">All Deliveries for This Order</a><?php endif; ?></div>
<p class="notes-help small text-muted">Each delivery starts on a fresh A4 page. Long jobs continue onto another page. Choose a single delivery to print or save it as a separate PDF. After printing, use Confirm Printed; cancelling the print dialog does not update progress.</p>
<?php foreach($groups as $group): $job=$jobs[$group['key']]??[];$status=$job['status']??'not_started'; ?>
<div class="delivery-job-controls card"><div class="card-body"><div class="d-flex justify-content-between gap-2 flex-wrap"><strong><?=$group['method']==='collection'?'Collection':'Delivery'?> <?=(int)$group['number']?> — <?=wc_e(wc_job_statuses()[$status]??$status)?></strong><?php if($selected===''): ?><a href="?order=<?=$id?>&amp;delivery=<?=wc_e($group['key'])?>">Open This Delivery Only</a><?php endif; ?></div>
<?php if($job['last_printed_at']??null): ?><p class="small mt-2 mb-2">Last Print Confirmed: <?=wc_e(wc_local_date($job['last_printed_at']))?> · <?=(int)$job['print_count']?> confirmation(s)</p><?php endif; ?>
<?php if($canProcess): ?><form method="post" class="mt-2"><?php wc_form_token('admin'); ?><input type="hidden" name="delivery_key" value="<?=wc_e($group['key'])?>"><input type="hidden" name="version" value="<?=(int)($job['version']??0)?>"><button class="btn btn-sm btn-outline-primary" name="action" value="confirm_printed">Confirm Printed<?=$status==='completed'?' (Reprint)':''?></button><?php if($status==='not_started'): ?><button class="btn btn-sm btn-outline-secondary" name="action" value="start">Mark In Progress</button><?php elseif($status==='in_progress'): ?><button class="btn btn-sm btn-success" name="action" value="complete">Mark Completed</button><?php endif; ?></form><?php endif; ?>
</div></div>
<?php wc_delivery_note($order,$group,$job);endforeach; ?>
<script src="/js/delivery-notes.js?v=1" defer></script>
<?php wc_page_end(); ?>
