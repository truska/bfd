<?php
// Explicitly queue one existing paid order receipt, without duplicate deliveries.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/commerce/bootstrap.php';
$public=$argv[1]??'';
if(!preg_match('/^[a-f0-9]{32}$/D',$public)){fwrite(STDERR,"Usage: php send-receipt.php ORDER_REFERENCE\n");exit(2);}
$query=$conn->prepare('SELECT id FROM wc_orders WHERE public_id=?');$query->execute([$public]);$id=$query->fetchColumn();
if(!$id){fwrite(STDERR,"Order not found.\n");exit(2);}
$job=wc_mail_order_receipt($conn,(int)$id);wc_mail_try_flush($conn,$job);
$query=$conn->prepare('SELECT status FROM wc_mail_outbox WHERE id=?');$query->execute([$job]);echo 'Receipt job '.$job.': '.$query->fetchColumn()."\n";
