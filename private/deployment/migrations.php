<?php
// Stable IDs: append migrations; never edit an already applied migration.
return [
    '001-commerce' => ['script'=>'commerce/install.php','dependencies'=>['commerce/schema.php']],
    '002-mail' => ['script'=>'deployment/migrate-mail.php','dependencies'=>['mail/schema.php']],
    '003-deliveries' => ['script'=>'commerce/migrate-deliveries.php'],
    '004-financial' => ['script'=>'commerce/migrate-financial.php'],
    '005-payment-fees' => ['script'=>'commerce/migrate-payment-fees.php'],
    '006-admin-auth' => ['script'=>'commerce/migrate-admin-auth.php'],
    '007-catalogue' => ['script'=>'catalogue/migrate.php'],
    '008-gallery-details' => ['script'=>'catalogue/migrate-gallery-details.php'],
    '009-gallery-metadata' => ['script'=>'catalogue/backfill-gallery-metadata.php'],
    '010-fulfilment' => ['script'=>'commerce/migrate-fulfilment.php','dependencies'=>['commerce/fulfilment-schema.php']],
    '011-checkout-history' => ['script'=>'commerce/migrate-checkout-history.php','dependencies'=>['commerce/checkout-history-schema.php','commerce/sales-order-schema.php']],
    '012-basket-activity' => ['script'=>'commerce/migrate-basket-activity.php','dependencies'=>['commerce/basket-activity-schema.php']],
    '013-basket-activity-ip' => ['script'=>'commerce/migrate-basket-activity-ip.php','dependencies'=>['commerce/basket-activity-ip-schema.php']],
];
