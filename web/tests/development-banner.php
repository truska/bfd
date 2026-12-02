<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=sys_get_temp_dir().'/bfd-banner-'.bin2hex(random_bytes(8));
mkdir($root.'/web/includes',0700,true);mkdir($root.'/private',0700,true);
copy(dirname(__DIR__).'/includes/development-banner.php',$root.'/web/includes/development-banner.php');
try{
 foreach(['development','staging','production','live',null] as $environment){
  $config=['base_url'=>'https://dev-bfd.witecanvas.com:28086'];
  if($environment!==null)$config['environment']=$environment;
  file_put_contents($root.'/private/site.php','<?php return '.var_export($config,true).';');
  ob_start();include $root.'/web/includes/development-banner.php';$html=ob_get_clean();
  if(in_array($environment,['development','staging'],true)){
   $label=$environment==='development'?'DEVELOPMENT SITE':'STAGING SITE';
   $colour=$environment==='development'?'background:#d00000;color:#ffffff':'background:#facc15;color:#1f2937';
   if(!str_contains($html,$label)||!str_contains($html,$colour)||!str_contains($html,'.cms-page .cms-topbar'))throw new RuntimeException('Environment banner label/colour/layout incorrect');
  }elseif(trim($html)!=='')throw new RuntimeException('Banner or layout offset leaked into another environment');
 }
}finally{
 unlink($root.'/private/site.php');unlink($root.'/web/includes/development-banner.php');
 rmdir($root.'/web/includes');rmdir($root.'/web');rmdir($root.'/private');rmdir($root);
}
echo "PASS red development and yellow staging banners; production/live/missing environment have no banner or layout offsets.\n";
