<?php
return "CREATE TABLE IF NOT EXISTS wc_order_jobs (
 order_id BIGINT UNSIGNED NOT NULL, delivery_key VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'not_started', version INT UNSIGNED NOT NULL DEFAULT 1,
 print_count INT UNSIGNED NOT NULL DEFAULT 0, first_printed_at DATETIME NULL, last_printed_at DATETIME NULL,
 started_at DATETIME NULL, completed_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(order_id,delivery_key), INDEX wc_jobs_status(status,order_id),
 CONSTRAINT fk_wc_job_order FOREIGN KEY (order_id) REFERENCES wc_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
