<?php
// CLI-only, additive schema installation. Usage: php install.php [owner-email]
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/dbcon.php';
foreach(require __DIR__.'/schema.php' as $sql){$conn->exec($sql);}
$roles=[['owner','Owner',100,['orders.view','orders.refund','users.manage','financial.view','products.manage']],['admin','Administrator',90,['orders.view','orders.refund','financial.view','products.manage']],['finance','Finance',60,['orders.view','orders.refund','financial.view']],['viewer','Order viewer',20,['orders.view']],['editor','Content editor',10,['products.manage']]];
foreach($roles as [$code,$label,$level,$permissions]){$q=$conn->prepare('INSERT IGNORE INTO wc_admin_roles (code,label,level,permissions_json) VALUES (?,?,?,?)');$q->execute([$code,$label,$level,json_encode($permissions)]);}
if(!is_file(__DIR__.'/config.php')){
    $q=$conn->prepare('SELECT value FROM preferences_shop WHERE name=?');$q->execute(['prefStripeSKTest']);$secret=$q->fetchColumn();
    if(!is_string($secret)||!str_starts_with($secret,'sk_test_'))$secret='';
    $config=['mode'=>'test','stripe_secret_key'=>$secret,'stripe_webhook_secret'=>'','currency'=>'gbp'];
    file_put_contents(__DIR__.'/config.php',"<?php\nreturn ".var_export($config,true).";\n");chmod(__DIR__.'/config.php',0640);
}
if(isset($argv[1])){
    $email=strtolower(trim($argv[1]));if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Valid owner email required');
    $q=$conn->prepare('SELECT id FROM wc_admin_users WHERE email=?');$q->execute([$email]);
    if(!$q->fetchColumn()){
        $token=bin2hex(random_bytes(32));$q=$conn->prepare('INSERT INTO wc_admin_users (email,role_code,invite_hash,invite_expires) VALUES (?,\'owner\',?,DATE_ADD(NOW(),INTERVAL 7 DAY))');$q->execute([$email,hash('sha256',$token)]);
        $site=require dirname(__DIR__).'/site.php';echo 'One-time owner setup: '.$site['base_url'].'/wccms/setup.php?invite='.$token.PHP_EOL;
    }else{echo "Owner account already exists; no password or permissions changed.\n";}
}
echo "Commerce schema installed. Historical tables unchanged.\n";
