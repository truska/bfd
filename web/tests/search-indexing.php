<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('WC_MAIL_TEST_MODE',true);ini_set('session.save_path',sys_get_temp_dir());
require_once getenv('WC_TEST_BOOTSTRAP')?:dirname(__DIR__,2).'/private/commerce/bootstrap.php';
if(!function_exists('wc_search_setting'))require dirname(__DIR__,2).'/private/search-indexing.php';
require_once dirname(__DIR__,2).'/private/deployment/htaccess-renderer.php';
function indexCheck(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function indexReject(callable $call):void{try{$call();}catch(InvalidArgumentException $e){return;}throw new LogicException('Unsafe indexing change accepted');}
foreach(['wc_settings','wc_admin_roles','wc_admin_users','wc_audit_log'] as $table){
 $schema=$conn->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];$schema=implode("\n",array_filter(explode("\n",$schema),fn($line)=>!preg_match('/^\s*CONSTRAINT/',$line)));$schema=preg_replace('/,\n\)/',"\n)",$schema);$conn->exec(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$schema,1));
}
$site=['environment'=>'production','base_url'=>'https://belfastflowerdelivery.com'];
$server=['HTTP_HOST'=>'belfastflowerdelivery.com','REQUEST_METHOD'=>'GET','REQUEST_URI'=>'/flowers-by-reids','SCRIPT_NAME'=>'/inside.php'];
indexCheck(!wc_search_setting($conn),'Missing setting enabled indexing');
foreach([false,null,'','false','null','0','1','"true"','[]','{}','broken-json'] as $raw)indexCheck(!wc_search_decode_setting($raw),'Invalid boolean enabled indexing');
indexCheck(wc_search_decode_setting('true'),'Boolean true rejected');
wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,'search.allow_indexing','true')",['another-site']);indexCheck(!wc_search_setting($conn),'Another site enabled indexing');
foreach(['false','null','1','"true"','{}','true'] as $raw){wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,'search.allow_indexing',?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)",[wc_search_site_key(),$raw]);indexCheck(wc_search_setting($conn)===($raw==='true'),'Stored boolean validation failed');}
foreach([false,true] as $enabled){
 indexCheck(wc_search_directive_for($enabled,$site,$server,true)===($enabled?'index, follow':WC_SEARCH_BLOCKED),'Public policy mismatch');
 foreach(['/wccms/','/wccms/missing.php','/login','/cart','/cartv2','/basket','/checkout','/checkout-session.php','/purchase.php','/receipt','/stripe-webhook.php','/address-lookup.php','/cart-add.php','/api/missing','/WCCMS/orders.php','/%77ccms/orders.php','/wccms%2Fmissing','/payment','/process'] as $path){foreach([200,302,303,403,404,405,500] as $status)indexCheck(wc_search_directive_for($enabled,$site,array_replace($server,['REQUEST_URI'=>$path]),true,$status)===WC_SEARCH_BLOCKED,'Private route/status indexable: '.$path);}
}
foreach(['development','staging','unknown',''] as $env)indexCheck(wc_search_directive_for(true,array_replace($site,['environment'=>$env]),$server,true)===WC_SEARCH_BLOCKED,'Non-production enabled indexing');
foreach(['dev-bfd.witecanvas.com:28086','bfd.witecanvas.com','www.belfastflowerdelivery.com','attacker.invalid'] as $host)indexCheck(wc_search_directive_for(true,$site,array_replace($server,['HTTP_HOST'=>$host]),true)===WC_SEARCH_BLOCKED,'Wrong host enabled indexing');
indexCheck(wc_search_directive_for(true,$site,$server,false)===WC_SEARCH_BLOCKED,'Unvalidated public route indexable');
indexCheck(wc_search_directive_for(true,$site,$server,true,200,['url'=>'checkout'])===WC_SEARCH_BLOCKED,'Direct controller private alias indexable');
foreach([301,404,500] as $status)indexCheck(wc_search_directive_for(true,$site,$server,true,$status)===WC_SEARCH_BLOCKED,'Error/redirect indexable');
wc_cart_query($conn,"INSERT INTO wc_admin_roles (code,label,level,permissions_json) VALUES ('manager','Manager',100,'[\"settings.manage\"]'),('viewer','Viewer',20,'[\"orders.view\"]')");
wc_cart_query($conn,"INSERT INTO wc_admin_users (id,email,role_code,active) VALUES (1,'settings@example.invalid','manager',1),(2,'viewer@example.invalid','viewer',1),(3,'disabled@example.invalid','manager',0)");
indexReject(fn()=>wc_search_save($conn,2,false,$site,$server));indexReject(fn()=>wc_search_save($conn,3,false,$site,$server));
indexReject(fn()=>wc_search_save($conn,1,true,array_replace($site,['environment'=>'staging']),$server));
indexCheck((int)$conn->query('SELECT COUNT(*) FROM wc_audit_log')->fetchColumn()===0,'Rejected write audited/saved');
wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json) VALUES (?,'checkout.paused','true'),(?,'checkout.admin_pound_test','true')",[wc_search_site_key(),wc_search_site_key()]);
wc_search_save($conn,1,false,$site,$server);indexCheck(!wc_search_setting($conn),'Disable failed');wc_search_save($conn,1,true,$site,$server);indexCheck(wc_search_setting($conn),'Enable failed');
indexCheck((int)wc_cart_query($conn,"SELECT COUNT(*) FROM wc_settings WHERE site_key=? AND name IN ('checkout.paused','checkout.admin_pound_test') AND value_json='true'",[wc_search_site_key()])->fetchColumn()===2,'Indexing changed checkout settings');
$audit=wc_cart_query($conn,"SELECT * FROM wc_audit_log WHERE action='settings.search_indexing' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
indexCheck((int)$audit['actor_id']===1&&$audit['target_id']===wc_search_site_key()&&json_decode($audit['details_json'],true)===['indexing_before'=>false,'indexing_after'=>true],'Audit mismatch');
$template=file_get_contents(dirname(__DIR__).'/.htaccess');$live=require __DIR__.'/indexing-live-rules.php';
$merged=wc_htaccess_render($template,$site['base_url'],$live);
indexCheck(!str_contains($merged,'https://dev-bfd')&&!str_contains($merged,'www.belfastflowerdelivery.com'),'Live renderer restored wrong origin');
indexCheck(substr_count($merged,'https://belfastflowerdelivery.com')===3,'Canonical destinations changed');
indexCheck(str_contains($merged,'RewriteCond %{HTTP_HOST} !^belfastflowerdelivery\\.com$ [NC]')&&str_contains($merged,'[R=302,L,NE]'),'HTTPS/non-www redirect changed');
foreach(preg_split('/\R/',$live) as $line)if(str_contains($line,'[F,L')||str_contains($line,'[G,L')||str_contains($line,'[R=302,L,NC]')||str_contains($line,'REQUEST_FILENAME')||str_contains($line,'inside.php?url='))indexCheck(str_contains($merged,$line),'Access/routing restriction changed');
$custom=$merged."\n# Site-only rule\nHeader set X-Site-Rule preserved\n";
indexCheck(wc_htaccess_render($template,$site['base_url'],$custom)===$custom,'Managed merge lost custom live rules');
indexReject(fn()=>wc_htaccess_render($template,'http://example.com'));indexReject(fn()=>wc_htaccess_render($template,'https://example.com/other'));indexReject(fn()=>wc_htaccess_render($template,$site['base_url'],str_replace('R=302,L,NE','R=301,L,NE',$live)));
indexCheck(str_contains(wc_htaccess_render($template,'https://dev-bfd.witecanvas.com:28086'),'!^dev\\-bfd\\.witecanvas\\.com\\:28086$'),'Development port rendering broken');
indexReject(fn()=>wc_htaccess_render($template,$site['base_url'],$merged."\nHeader always set X-Robots-Tag noindex\n"));
indexReject(fn()=>wc_htaccess_render($template,$site['base_url'],$merged."\nRewriteRule ^oops https://bfd.witecanvas.com/ [R=302,L]\n"));
$robots=file_get_contents(dirname(__DIR__).'/robots.txt');indexCheck(!preg_match('/^Disallow:[ \t]*\S/m',$robots),'Robots.txt blocks crawler access to noindex');
echo "PASS default/invalid/site-scoped indexing, production/host/private-route/error policies, permissions, audit, reviewed live merge, canonical redirects, unchanged access rules and crawl-compatible robots.txt (temporary tables only).\n";
