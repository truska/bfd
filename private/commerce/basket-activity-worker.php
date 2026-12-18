<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
$removed=0;do{$n=wc_activity_purge($conn);$removed+=$n;}while($n>0);
echo 'Removed '.$removed." expired basket activity records.\n";
