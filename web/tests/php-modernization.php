<?php
// Run with: php8.4 tests/php-modernization.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ini_set('session.save_path', sys_get_temp_dir());
require_once dirname(__DIR__, 2) . '/private/dbcon.php';
require_once dirname(__DIR__) . '/includes/functions.php';
function check($condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
function temporaryCopy(PDO $connection, string $table): void {
    $definition = $connection->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM)[1];
    $connection->exec(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $definition, 1));
}
function fixture(PDO $connection, string $table, array $values): void {
    foreach ($connection->query('SHOW COLUMNS FROM `' . $table . '`') as $column) {
        if ($column['Null'] === 'NO' && $column['Default'] === null && strpos($column['Extra'], 'auto_increment') === false && !array_key_exists($column['Field'], $values)) {
            $values[$column['Field']] = '';
        }
    }
    $columns = implode(',', array_map(static fn($name) => '`' . $name . '`', array_keys($values)));
    check(db_execute($connection, 'INSERT INTO `' . $table . '` (' . $columns . ') VALUES (' . implode(',', array_fill(0, count($values), '?')) . ')', array_values($values)) !== false, 'Fixture insert failed');
}
$mode = $argv[1] ?? 'queries';
if ($mode === 'customer-login' || $mode === 'customer-injection') {
    // Session-local tables shadow real application tables; no customer records change.
    temporaryCopy($conn, 'cms_users');
    temporaryCopy($conn, 'cart');
    fixture($conn, 'cms_users', ['id' => 987654, 'username' => 'compat@example.invalid', 'password' => md5('test-password')]);
    $_SESSION['userid'] = 1;
    $_POST = ['sbt' => '1', 'username' => $mode === 'customer-login' ? 'compat@example.invalid' : "' OR 1=1 -- ", 'password' => 'test-password'];
    $_COOKIE['usercookie'] = 'test-basket';
    $baseURL = 'http://localhost';
    chdir(dirname(__DIR__));
    ob_start();
    include 'includes/user-login.php';
    ob_end_clean();
    check((int) $_SESSION['userid'] === ($mode === 'customer-login' ? 987654 : 1), 'Customer authentication result incorrect');
} elseif ($mode === 'cms-login' || $mode === 'cms-injection') {
    temporaryCopy($conn, 'cms_adminlogin');
    temporaryCopy($conn, 'cms_log');
    fixture($conn, 'cms_adminlogin', ['id' => 987654, 'username' => 'compat@example.invalid', 'password' => md5('test-password'), 'userrole' => $conn->query('SELECT name FROM cms_userrole ORDER BY id LIMIT 1')->fetchColumn()]);
    unset($_SESSION['login_user']);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
    $_POST = ['username' => $mode === 'cms-login' ? 'compat@example.invalid' : "' OR 1=1 -- ", 'password' => 'test-password'];
    // The successful login exits after redirecting, so assert during shutdown.
    register_shutdown_function(function () use ($mode) {
        $passed = $mode === 'cms-login' ? ($_SESSION['login_user'] ?? '') === 'compat@example.invalid' : !isset($_SESSION['login_user']);
        if (ob_get_level()) { ob_end_clean(); }
        echo $passed ? "PASS $mode\n" : "FAIL $mode\n";
        if (!$passed) { exit(1); }
    });
    chdir(dirname(__DIR__) . '/truskacms');
    ob_start();
    include 'index.php';
    exit;
} else {
    $conn->exec('CREATE TEMPORARY TABLE php_modernization_check (id INT AUTO_INCREMENT PRIMARY KEY, value VARCHAR(255), optional_value VARCHAR(255) NULL)');
    $value = "O'Brien \\ unicode £ ' OR 1=1 -- ";
    check(db_execute($conn, 'INSERT INTO php_modernization_check (value, optional_value) VALUES (?, ?)', [$value, null]) !== false, 'Insert failed');
    check(db_affected_rows($conn) === 1 && (int) db_insert_id($conn) === 1, 'Write metadata failed');
    $result = db_execute($conn, 'SELECT * FROM php_modernization_check WHERE value = ?', [$value]);
    check(db_num_rows($result) === 1, 'Buffered row count failed');
    $row = db_fetch_assoc($result);
    check($row['value'] === $value && $row['optional_value'] === null, 'Bound values changed');
    check(db_fetch_assoc($result) === false, 'End-of-results handling failed');
    $result = db_execute($conn, 'SELECT * FROM php_modernization_check WHERE value = ?', ["' OR 1=1 -- "]);
    check(db_num_rows($result) === 0, 'SQL injection changed query semantics');
    $result = db_execute($conn, 'SELECT * FROM php_modernization_check LIMIT :limit', ['limit' => 1]);
    check(db_num_rows($result) === 1, 'Integer parameter binding failed');
    $result = db_execute($conn, 'UPDATE php_modernization_check SET optional_value = ? WHERE id = ?', ['updated', 1]);
    check(db_affected_rows($conn) === 1 && db_fetch_assoc($result) === false, 'Write-result handling failed');
    check(valid_email('user@example.com') && !valid_email('invalid@@example.com'), 'Email validation failed');
    foreach ([loadPrefs($conn), loadShopPrefs($conn), loadModulePrefs($conn), loadShopText($conn)] as $preferences) {
        check(is_array($preferences), 'Preference loader failed');
    }
    temporaryCopy($conn, 'cms_users');
    $signupSource = file_get_contents(dirname(__DIR__) . '/includes/user-signup.php');
    check(preg_match('/\$sqlinsertdata = "([^"]+)";/', $signupSource, $matches) === 1, 'Registration SQL not found');
    check(db_execute($conn, $matches[1], ['new-user@example.invalid', "O'Brien", 'Example', md5('test-password')]) !== false, 'Registration fails against the current schema');
    check((int) $conn->query('SELECT COUNT(*) FROM cms_users')->fetchColumn() === 1, 'Registration insert failed');
    $originalConnection = $conn;
    require_once dirname(__DIR__, 2) . '/private/dbcon.php';
    check($conn === $originalConnection, 'CMS opened a different connection');
}
echo "PASS $mode\n";
