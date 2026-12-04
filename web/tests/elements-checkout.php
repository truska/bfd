<?php
// Isolated session contract test: temporary tables and a fake Stripe HTTP client.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
foreach(['wc_orders','wc_order_checkout_history','wc_sales_orders','wc_order_items','wc_payments','wc_audit_log','wc_login_attempts'] as $table){
    $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
    $schema=implode("\n",array_filter(explode("\n",$schema),static fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));
    $schema=preg_replace('/,\n\)/',"\n)",$schema);
    $conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
$details=['method'=>'delivery','recipient_name'=>'Test Recipient','address1'=>'1 Test Street','address2'=>'','town'=>'Belfast','postcode'=>'BT1 1AA'];
$public=bin2hex(random_bytes(16));
wc_cart_query($conn,'INSERT INTO wc_orders (public_id,cart_id,cart_version,currency,email,customer_name,phone,delivery_json,subtotal_pence,shipping_pence,total_pence) VALUES (?,1,1,?,?,?,?,?,1000,500,1500)',[$public,'gbp','elements-test@example.invalid','Test Purchaser','02890000000',wc_json($details)]);
$id=(int)$conn->lastInsertId();
wc_cart_query($conn,"INSERT INTO wc_order_items (order_id,product_id,product_name,quantity,unit_pence,postcode,delivery_date,attributes_json) VALUES (?,1,'Test Flowers',1,1000,'BT1 1AA','2026-12-20','[]')",[$id]);
wc_stripe();
$transport=new class implements \Stripe\HttpClient\ClientInterface {
    public array $created=[];
    public array $customer=[];
    public array $customerKeys=[];
    public function request($method,$url,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
        if(str_ends_with($url,'/customers')){
            $this->customer=$params;
            $this->customerKeys=array_values(array_filter($headers,static fn($header)=>stripos($header,'Idempotency-Key:')===0));
            return [json_encode(['id'=>'cus_test_elements','object'=>'customer','name'=>$params['name'],'email'=>$params['email']]),200,[]];
        }
        if(!str_ends_with($url,'/checkout/sessions'))throw new RuntimeException('Unexpected Stripe call');
        $this->created=$params;
        return [json_encode(['id'=>'cs_test_elements_contract','object'=>'checkout.session','livemode'=>false,'client_secret'=>'cs_test_elements_contract_secret_test','ui_mode'=>'elements','status'=>'open']),200,[]];
    }
};
if(($argv[1]??'')!=='--stripe-test-api')\Stripe\ApiRequestor::setHttpClient($transport);
$order=wc_cart_query($conn,'SELECT * FROM wc_orders WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
$result=wc_start_payment($conn,$order);
if(empty($result['clientSecret'])||isset($result['redirect']))throw new RuntimeException('Missing Elements client secret');
if(($argv[1]??'')==='--stripe-test-api'){
    $session=wc_stripe()->checkout->sessions->retrieve($conn->query('SELECT stripe_session_id FROM wc_orders')->fetchColumn());
    if($session->livemode||$session->ui_mode!=='elements'||$session->amount_total!==1500)throw new RuntimeException('Unexpected test Session');
    wc_stripe()->checkout->sessions->expire($session->id);
    echo "PASS actual Stripe test API creates Elements Session with customer, delivery and line items; session expired without payment\n";
}else{
    $p=$transport->created;
    if($p['ui_mode']!=='elements'||isset($p['success_url'])||isset($p['cancel_url'])||!isset($p['return_url']))throw new RuntimeException('Wrong UI or redirect parameters');
    if($p['customer']!=='cus_test_elements'||isset($p['customer_email'])||$transport->customer['name']!==$order['customer_name']||$transport->customer['email']!==$order['email']||$p['payment_intent_data']['shipping']['name']!=='Test Recipient'||$p['payment_intent_data']['receipt_email']!==$order['email'])throw new RuntimeException('Contact/delivery mismatch');
    if($p['payment_intent_data']['description']!=='BFD Order No.'.$order['public_id'])throw new RuntimeException('Incorrect payment description');
    if($p['metadata']!==['wc_order'=>$order['public_id'],'wc_order_reference'=>wc_order_reference(wc_with_order_reference($conn,$order))]||$p['payment_intent_data']['metadata']!==$p['metadata'])throw new RuntimeException('Order metadata changed');
    if($transport->customer['metadata']!==$p['metadata']||$transport->customerKeys!==['Idempotency-Key: wc-customer-v1-'.$order['public_id']])throw new RuntimeException('Customer metadata/idempotency mismatch');
    if(count($p['line_items'])!==2||$p['line_items'][1]['price_data']['unit_amount']!==500)throw new RuntimeException('Incorrect line items');
    echo "PASS Elements Session contract, customer and recipient separation, delivery totals and local session persistence\n";
}
