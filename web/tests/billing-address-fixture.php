<?php
// Render the real billing form for browser tests; no basket, order or paid lookup.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);
require dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$items=[];$values=[];
echo '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><form><input type="hidden" name="csrf_token" value="test-only">';
require dirname(__DIR__).'/includes/checkout-buyer.php';
echo '</form></body></html>';
