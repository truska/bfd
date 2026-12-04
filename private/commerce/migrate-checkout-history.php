<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
$conn->exec(require __DIR__.'/checkout-history-schema.php');
$conn->exec(require __DIR__.'/sales-order-schema.php');
// Allocate one short reference per historical basket, retaining every original
// attempt/Stripe identifier. Existing assigned short references never change.
$carts=wc_cart_query($conn,'SELECT DISTINCT cart_id FROM wc_orders ORDER BY cart_id')->fetchAll(PDO::FETCH_COLUMN);
foreach($carts as $cartId){
    $conn->beginTransaction();
    try{
        $order=wc_cart_query($conn,"SELECT * FROM wc_orders WHERE cart_id=? ORDER BY CASE WHEN status IN ('paid','partially_refunded','refunded') THEN 0 ELSE 1 END,cart_version,id LIMIT 1 FOR UPDATE",[$cartId])->fetch(PDO::FETCH_ASSOC);
        $order['created_at']=wc_cart_query($conn,'SELECT MIN(created_at) FROM wc_orders WHERE cart_id=?',[$cartId])->fetchColumn();
        wc_register_sales_order($conn,$order);$conn->commit();
    }catch(Throwable $error){if($conn->inTransaction())$conn->rollBack();throw $error;}
}
echo "Sales-order references and checkout history ready. Original attempt/payment IDs retained; no historical cancellation reasons guessed.\n";
