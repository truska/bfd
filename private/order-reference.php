<?php
/** A short sales reference is display/search information, never an access token. */
function wc_order_reference(array $order): string {return (string)(($order['order_reference']??'')?:$order['public_id']);}
function wc_with_order_reference(PDO $db,array $order): array {
    if(!empty($order['order_reference']))return $order;
    try{$q=$db->prepare('SELECT reference,created_at FROM wc_sales_orders WHERE cart_id=?');$q->execute([$order['cart_id']]);$sales=$q->fetch(PDO::FETCH_ASSOC);if($sales){$order['order_reference']=$sales['reference'];$order['sales_created_at']=$sales['created_at'];}}
    catch(PDOException $error){if($error->getCode()!=='42S02')throw $error;}
    return $order;
}
function wc_order_reference_prefix(string $name): string {
    $parts=preg_split('/\s+/u',trim($name));$surname=end($parts)?:'';
    if(function_exists('iconv'))$surname=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$surname)?:$surname;
    $letters=preg_replace('/[^A-Z]/','',strtoupper($surname));
    return strlen($letters)>=2?substr($letters,0,2):($letters!==''?$letters.'X':'BF');
}
function wc_register_sales_order(PDO $db,array $order): string {
    if(!$db->inTransaction())throw new LogicException('Sales-order references must be allocated transactionally.');
    $q=$db->prepare('SELECT reference FROM wc_sales_orders WHERE cart_id=? FOR UPDATE');$q->execute([$order['cart_id']]);$reference=$q->fetchColumn();if(is_string($reference)&&$reference!=='')return $reference;
    $q=$db->prepare('INSERT INTO wc_sales_orders (cart_id,reference_order_id,created_at) VALUES (?,?,?)');$q->execute([$order['cart_id'],$order['id'],$order['created_at']]);$number=(int)$db->lastInsertId();
    $reference=wc_order_reference_prefix($order['customer_name']).sprintf('%06d',$number);
    $db->prepare('UPDATE wc_sales_orders SET reference=? WHERE id=?')->execute([$reference,$number]);return $reference;
}
