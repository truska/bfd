<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
foreach(require __DIR__.'/basket-activity-schema.php' as $sql)$conn->exec($sql);
echo "Basket activity tables ready; existing baskets/orders unchanged.\n";
