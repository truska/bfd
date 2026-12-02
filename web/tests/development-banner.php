<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=sys_get_temp_dir().'/bfd-banner-'.bin2hex(random_bytes(8));
mkdir($root.'/web/includes',0700,true);mkdir($root.'/private',0700,true);
copy(dirname(__DIR__).'/includes/development-banner.php',$root.'/web/includes/development-banner.php');
$originalHost=$_SERVER['HTTP_HOST']??null;
unset($_SERVER['HTTP_HOST']);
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
 // Known hostnames override the fallback configuration for the notice only.
 file_put_contents($root.'/private/site.php',"<?php return ['environment'=>'development'];");
 foreach([
  'bfd.witecanvas.com'=>'STAGING SITE',
  'BFD.WITECANVAS.COM:443'=>'STAGING SITE',
  'bfd.witecanvas.com.'=>'STAGING SITE',
  'dev-bfd.witecanvas.com:28086'=>'DEVELOPMENT SITE',
  'www.belfastflowerdelivery.com'=>'',
  'belfastflowerdelivery.com'=>'',
  'www.belfastflowerdelivery.com:443'=>'',
  'bfd.witecanvas.com.attacker.invalid'=>'DEVELOPMENT SITE',
  'www.belfastflowerdelivery.com.attacker.invalid'=>'DEVELOPMENT SITE',
  'bfd.witecanvas.com/path'=>'DEVELOPMENT SITE',
  'unconfigured.example'=>'DEVELOPMENT SITE',
 ] as $host=>$expected){
  $_SERVER['HTTP_HOST']=$host;
  ob_start();include $root.'/web/includes/development-banner.php';$html=ob_get_clean();
  if($expected===''){
   if(trim($html)!=='')throw new RuntimeException('Live hostname rendered notice/offsets');
  }elseif(!str_contains($html,'>'.$expected.'</div>'))throw new RuntimeException('Hostname notice mismatch');
 }
}finally{
 if($originalHost===null)unset($_SERVER['HTTP_HOST']);else $_SERVER['HTTP_HOST']=$originalHost;
 unlink($root.'/private/site.php');unlink($root.'/web/includes/development-banner.php');
 rmdir($root.'/web/includes');rmdir($root.'/web');rmdir($root.'/private');rmdir($root);
}
echo "PASS exact hostname notices (red dev/yellow staging/no live), case/port handling, suffix rejection and private fallback.\n";
