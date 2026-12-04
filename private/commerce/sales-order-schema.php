<?php
return "CREATE TABLE IF NOT EXISTS wc_sales_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cart_id BIGINT UNSIGNED NOT NULL UNIQUE,
 reference VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 reference_order_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
 CONSTRAINT fk_wc_sales_order_cart FOREIGN KEY(cart_id) REFERENCES wc_carts(id),
 CONSTRAINT fk_wc_sales_reference_order FOREIGN KEY(reference_order_id) REFERENCES wc_orders(id)
) ENGINE=InnoDB AUTO_INCREMENT=100001 DEFAULT CHARSET=utf8mb4";
