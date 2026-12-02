<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
wc_admin_require($conn,'settings.manage');
header('Cache-Control: no-store, private');
$logKind='actions';
require dirname(__DIR__).'/includes/cms-logs.php';
