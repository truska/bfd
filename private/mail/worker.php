<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/dbcon.php';
require_once __DIR__.'/bootstrap.php';
$config=wc_mail_config();
if($config['transport']===''||$config['from_email']===''){fwrite(STDERR,"Mail transport is not configured.\n");exit(2);}
echo 'Sent '.wc_mail_flush($conn,50)." queued emails.\n";
