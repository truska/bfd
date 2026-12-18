<?php
return [
"CREATE TABLE IF NOT EXISTS wc_basket_activity (
 cart_id BIGINT UNSIGNED PRIMARY KEY, first_at DATETIME NOT NULL, last_at DATETIME NOT NULL,
 buyer_name VARCHAR(200) NOT NULL DEFAULT '', buyer_email VARCHAR(254) NOT NULL DEFAULT '', buyer_phone VARCHAR(40) NOT NULL DEFAULT '',
 last_event VARCHAR(40) NOT NULL, last_stage VARCHAR(40) NOT NULL DEFAULT 'buy_attempt',
 last_error VARCHAR(80) NOT NULL DEFAULT '', error_count INT UNSIGNED NOT NULL DEFAULT 0,
 item_count INT UNSIGNED NOT NULL DEFAULT 0, total_pence INT UNSIGNED NOT NULL DEFAULT 0,
 products TEXT NOT NULL, snapshot_json JSON NOT NULL, is_test TINYINT NOT NULL DEFAULT 0,
 INDEX wc_activity_last(last_at), INDEX wc_activity_email(buyer_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS wc_basket_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cart_id BIGINT UNSIGNED NOT NULL,
 event_key VARCHAR(80) NOT NULL, event_code VARCHAR(40) NOT NULL, source VARCHAR(10) NOT NULL,
 details_json JSON NOT NULL, created_at DATETIME NOT NULL,
 UNIQUE KEY wc_activity_dedupe(cart_id,event_key), INDEX wc_activity_timeline(cart_id,created_at,id),
 INDEX wc_activity_retention(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];
