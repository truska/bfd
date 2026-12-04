<?php
require_once __DIR__.'/search-indexing.php';
wc_search_bootstrap();
require_once __DIR__ . '/date-time.php';
require_once __DIR__ . '/branding.php';
// Shared bootstrap. Both public dbcon.php entry points require this file once.
require_once __DIR__ . '/database-functions.php';
$wcCmsRequest=str_starts_with($_SERVER['SCRIPT_NAME']??'', '/wccms/');
if (!$wcCmsRequest && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    error_log('Database connection requires the pdo_mysql extension.');
    http_response_code(503);
    exit('Database service is temporarily unavailable.');
}
// CLI migrations use explicitly supplied deployment credentials, never request input.
$databaseConfigPath = PHP_SAPI === 'cli' && defined('WC_MIGRATION_DATABASE_CONFIG')
    ? WC_MIGRATION_DATABASE_CONFIG : __DIR__ . '/database.php';
$config = require $databaseConfigPath;
unset($databaseConfigPath);
try {
    $conn = new PDO(
        'mysql:host=' . $config['host'] . ';dbname=' . $config['name'] . ';charset=' . $config['charset'],
        $config['user'],
        $config['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Database connection failed (code ' . $exception->getCode() . ').');
    http_response_code(503);
    exit('Database service is temporarily unavailable.');
}
// Keep persisted timestamps consistent; convert to Europe/London for display.
$conn->exec("SET time_zone = '+00:00'");
wc_search_configure($conn);
unset($config);
if($wcCmsRequest && session_status()===PHP_SESSION_NONE){require_once __DIR__.'/commerce/cms-session.php';wc_cms_session_start($conn);}
unset($wcCmsRequest);

require_once __DIR__ . "/mail/bootstrap.php";
