<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);define('WC_DELIVERY_TEST_MODE',true);ini_set('session.save_path',sys_get_temp_dir());
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
function manualCheck(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function manualReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new LogicException('Invalid delivery address accepted');}
foreach(['postcode','wc_settings','wc_carts','wc_cart_items','wc_orders','wc_order_checkout_history','wc_sales_orders','wc_login_attempts'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
wc_cart_query($conn,"INSERT INTO postcode (postcode,area,sort,showonweb) VALUES ('BT1','',1,'Yes'),('BT2','',2,'Yes'),('BT10','',3,'No')");
wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,'delivery.fixed_fee_pence','499')",[wc_delivery_config()['site_key']]);
$cart=wc_current_cart($conn);$code='BT1 9ZZ';$calls=0;
$missing=static function()use(&$calls):array{$calls++;return ['result'=>[]];};
manualReject(fn()=>wc_ideal_choices($conn,$code,0,$missing));
manualCheck($calls===1&&wc_cart_postcode($conn,'bt19zz')===$code,'Approved area depends on provider recognition');
$input=['postcode'=>'bt1 9zz','address_token'=>'manual','delivery_address1'=>'1 New Build Road','delivery_address2'=>'Flat 4','delivery_address3'=>'','delivery_town'=>'Belfast','recipient_name'=>'Test Recipient','instructions'=>'Side door'];
$address=wc_item_delivery($conn,$input,(int)$cart['id']);manualCheck($address['address1']==='1 New Build Road'&&$address['postcode']===$code&&$address['source']==='manual','Missing provider address cannot be saved manually');
foreach(['BT1','BT10 9ZZ','BT99 1AA','G1 1AA','SW1A 1AA'] as $bad)manualReject(fn()=>wc_item_delivery($conn,array_replace($input,['postcode'=>$bad]),(int)$cart['id']));
foreach(['delivery_address1','delivery_town'] as $required)manualReject(fn()=>wc_item_delivery($conn,array_replace($input,[$required=>'']),(int)$cart['id']));
manualReject(fn()=>wc_ideal_choices($conn,'BT10 9ZZ',0,$missing));manualCheck($calls===1,'Out-of-area postcode reached provider');
$found=wc_ideal_choices($conn,$code,0,static fn($postcode)=>['result'=>[['line_1'=>'Provider Road','line_2'=>'','line_3'=>'','post_town'=>'Belfast','postcode'=>$postcode,'udprn'=>'synthetic']]]);
$corrected=array_replace($input,['address_token'=>$found['choices'][0]['token'],'delivery_address1'=>'Corrected Address']);
manualCheck(wc_item_delivery($conn,$corrected,(int)$cart['id'])['address1']==='Provider Road','Client text changed a provider-held address');
manualReject(fn()=>wc_item_delivery($conn,array_replace($corrected,['postcode'=>'BT2 8YY']),(int)$cart['id']));
$corrected['address_token']='manual';manualCheck(wc_item_delivery($conn,$corrected,(int)$cart['id'])['address1']==='Corrected Address','Explicit manual correction was discarded');
manualCheck(wc_item_delivery($conn,array_replace($corrected,['postcode'=>'bt2 8yy']),(int)$cart['id'])['postcode']==='BT2 8YY','Corrected approved postcode rejected or not normalized');
$productId=(int)$conn->query("SELECT id FROM products WHERE showonweb='Yes' AND instock='Yes' AND archived_at IS NULL ORDER BY id LIMIT 1")->fetchColumn();
$options=[];$messages=[];
foreach(wc_cart_options($conn,wc_cart_product($conn,$productId)) as $id=>$group){$choice=end($group['choices']);if(in_array($group['attr_type'],['A','C'],true))$options[$id]=(int)$choice['id'];if($group['showtextbox']==='Yes')$messages[$id]='Test card message';}
$date=null;
for($i=1;$i<30;$i++){try{$date=wc_cart_date($conn,(new DateTimeImmutable('today'))->modify('+'.$i.' days')->format('d-m-Y'));break;}catch(InvalidArgumentException $e){}}
manualCheck($date!==null,'No available delivery date for fixture');
$input+=['quantity'=>1,'fulfilment'=>'delivery','delivery_date'=>$date,'options'=>$options,'messages'=>$messages];
wc_store_add($conn,$cart,$productId,$input);$items=wc_items($conn,(int)$cart['id']);$saved=json_decode($items[0]['delivery_json'],true);
manualCheck(count($items)===1&&$saved['address1']==='1 New Build Road'&&$saved['postcode']===$code&&$saved['instructions']==='Side door','Manual fallback did not reach basket snapshot');
manualReject(fn()=>wc_store_add($conn,$cart,$productId,array_replace($input,['postcode'=>'BT10 9ZZ'])));manualCheck(count(wc_items($conn,(int)$cart['id']))===1,'Rejected manual postcode changed basket');
echo "PASS unknown-provider postcode in approved area, full-postcode/exact-area enforcement, required manual fields, immutable lookup tokens, explicit corrections and basket persistence (temporary tables, no paid lookup).\n";
