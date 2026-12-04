<?php
return "CREATE TABLE IF NOT EXISTS wc_order_checkout_history (
 order_id BIGINT UNSIGNED PRIMARY KEY,
 cancellation_kind VARCHAR(24) NULL, reason_code VARCHAR(40) NULL, cancelled_at DATETIME NULL,
 successor_order_id BIGINT UNSIGNED NULL,
 last_failure_code VARCHAR(80) NULL, last_decline_code VARCHAR(80) NULL,
 last_payment_failed_at DATETIME NULL, last_failure_event_id VARCHAR(255) NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX wc_checkout_successor(successor_order_id),
 CONSTRAINT fk_wc_checkout_history_order FOREIGN KEY(order_id) REFERENCES wc_orders(id),
 CONSTRAINT fk_wc_checkout_history_successor FOREIGN KEY(successor_order_id) REFERENCES wc_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
