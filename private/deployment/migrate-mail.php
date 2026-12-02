<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/dbcon.php';
$conn->exec(require dirname(__DIR__).'/mail/schema.php');
echo "Shared mail outbox schema ready.\n";
