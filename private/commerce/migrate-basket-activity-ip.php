<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/basket-activity-ip-schema.php';
wc_activity_ip_migrate($conn);
echo "Basket activity IP columns/indexes ready; historical IPs remain unknown.\n";
