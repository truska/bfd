<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
foreach(['stripe_fee_pence'=>'INT NULL','stripe_balance_transaction'=>'VARCHAR(255) NULL'] as $name=>$type)if(!$conn->query("SHOW COLUMNS FROM wc_payments LIKE '$name'")->fetch())$conn->exec("ALTER TABLE wc_payments ADD COLUMN $name $type");
echo "Payment fee columns ready.\n";
