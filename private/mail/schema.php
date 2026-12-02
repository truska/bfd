<?php
return "CREATE TABLE IF NOT EXISTS wc_mail_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 dedupe_key VARCHAR(190) NOT NULL UNIQUE,
 category VARCHAR(40) NOT NULL,
 actor_hash CHAR(64) NULL,
 payload_json LONGTEXT NOT NULL,
 status VARCHAR(16) NOT NULL DEFAULT 'pending',
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 lease_until DATETIME NULL,
 last_error VARCHAR(100) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 sent_at DATETIME NULL,
 INDEX mail_due(status,available_at), INDEX mail_actor(category,actor_hash,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
