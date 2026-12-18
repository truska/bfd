<?php
require_once dirname(__DIR__) . '/dbcon.php';
require_once dirname(__DIR__) . '/cart.php';
function wc_config(): array { static $config; return $config ??= require __DIR__ . '/config.php'; }
function wc_url(string $path = ''): string { $site = require dirname(__DIR__) . '/site.php'; return $site['base_url'] . $path; }
function wc_e($value): string { return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function wc_json($value): string { return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); }
function wc_csrf_token(string $scope = 'store'): string { return $_SESSION['wc_csrf_' . $scope] ??= bin2hex(random_bytes(32)); }
function wc_csrf_check(string $scope = 'store'): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(wc_csrf_token($scope), $token)) { http_response_code(403); exit('Please reload this page and try again.'); }
}
function wc_redirect(string $path): never { header('Location: ' . wc_url($path), true, 303); exit; }
function wc_flash(string $message, string $type = 'info'): void { $_SESSION['wc_flash'] = [$message,$type]; }
function wc_audit(PDO $db, ?int $actor, string $action, string $type, string $id, array $details = []): void {
    wc_cart_query($db, 'INSERT INTO wc_audit_log (actor_id,action,target_type,target_id,details_json) VALUES (?,?,?,?,?)', [$actor,$action,$type,$id,wc_json($details)]);
}
function wc_cookie(string $value): void {
    setcookie('wc_basket', $value, ['expires'=>time()+2592000,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    $_COOKIE['wc_basket']=$value;
}
require_once __DIR__ . '/deliveries.php';
require_once __DIR__ . '/ideal-postcodes.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/payment-fees.php';
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/test-product.php';

require_once __DIR__.'/admin-email-auth.php';

require_once __DIR__.'/checkout-maintenance.php';

require_once __DIR__.'/fulfilment.php';

require_once __DIR__.'/checkout-history.php';

require_once __DIR__.'/basket-activity.php';
