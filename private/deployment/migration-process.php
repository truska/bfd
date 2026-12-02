<?php
// Internal child entry point: never accepts a script path from the command line.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$manifest = require __DIR__.'/migrations.php';
$id = $argv[1] ?? '';
$config = realpath($argv[2] ?? '');
if (!isset($manifest[$id]) || !$config || !is_file($config)) exit(2);
define('WC_MIGRATION_DATABASE_CONFIG', $config);
// No owner-email argument may reach install.php.
$argv = [dirname(__DIR__).'/'.$manifest[$id]['script']];
$argc = 1;
require $argv[0];
