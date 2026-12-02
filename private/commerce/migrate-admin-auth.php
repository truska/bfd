<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
if(!$conn->query("SHOW COLUMNS FROM wc_admin_users LIKE 'session_version'")->fetch())$conn->exec('ALTER TABLE wc_admin_users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1');
$conn->exec("CREATE TABLE IF NOT EXISTS wc_admin_sessions (id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,data MEDIUMBLOB NOT NULL,expires_at DATETIME NOT NULL,INDEX session_expiry(expires_at)) ENGINE=InnoDB");
$conn->exec("CREATE TABLE IF NOT EXISTS wc_admin_auth_tokens (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,purpose VARCHAR(12) NOT NULL,token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,expires_at DATETIME NOT NULL,used_at DATETIME NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX user_tokens(user_id,purpose),INDEX token_expiry(expires_at)) ENGINE=InnoDB");
echo "CMS persistent sessions, revocation and single-use auth tokens ready.\n";
