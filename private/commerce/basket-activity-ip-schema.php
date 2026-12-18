<?php
/** Separate additive migration: keep the already deployed migration 012 unchanged. */
function wc_activity_ip_migrate(PDO $db): void {
    foreach([
        ['wc_basket_activity','first_ip','VARCHAR(45) NULL'],
        ['wc_basket_activity','last_ip','VARCHAR(45) NULL'],
        ['wc_basket_events','ip_address','VARCHAR(45) NULL'],
    ] as [$table,$column,$definition]){
        $columns=$db->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);
        if(!in_array($column,$columns,true))$db->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$definition);
    }
    foreach([
        ['wc_basket_activity','wc_activity_last_ip','last_ip'],
        ['wc_basket_events','wc_activity_ip','ip_address,created_at,cart_id'],
    ] as [$table,$name,$columns]){
        $indexes=$db->query('SHOW INDEX FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
        if(!in_array($name,array_column($indexes,'Key_name'),true))$db->exec('ALTER TABLE `'.$table.'` ADD INDEX `'.$name.'` ('.$columns.')');
    }
}
