// Local synthetic HTTP fixtures only; no production setting is changed.
const fs=require('fs'),os=require('os'),path=require('path'),http=require('http'),net=require('net'),{spawn}=require('child_process');
const root=path.resolve(__dirname,'../..'),temp=fs.mkdtempSync(path.join(os.tmpdir(),'bfd-index-http-'));
const php=process.env.WC_PHP_BINARY||'php8.4';
const quote=v=>"'"+v.replace(/\\/g,'\\\\').replace(/'/g,"\\'")+"'";
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const freePort=()=>new Promise(resolve=>{const s=net.createServer();s.listen(0,'127.0.0.1',()=>{const p=s.address().port;s.close(()=>resolve(p))})});
function request(port,url,options={}){return new Promise((resolve,reject)=>{const r=http.request({host:'127.0.0.1',port,path:url,method:options.method||'GET',headers:{Host:options.host||'belfastflowerdelivery.com',...(options.headers||{})}},res=>{let body='';res.on('data',v=>body+=v);res.on('end',()=>resolve({status:res.statusCode,headers:res.headers,body}))});r.on('error',reject);r.end(options.body||'')})}
(async()=>{
 const router=path.join(temp,'router.php'),bootstrap=process.env.WC_TEST_BOOTSTRAP||path.join(root,'private/commerce/bootstrap.php');
 fs.writeFileSync(router,`<?php
 if(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/csrf'){
  ini_set('session.save_path',sys_get_temp_dir());require ${quote(bootstrap)};
  $_SESSION['wc_csrf_admin']='indexing-test-token';wc_csrf_check('admin');echo 'CSRF accepted';exit;
 }
 require ${quote(path.join(root,'private/search-indexing.php'))};wc_search_bootstrap();
 if(str_starts_with($_SERVER['REQUEST_URI'],'/bootstrap-error')){http_response_code(503);exit('Service unavailable');}
 $raw=match($_GET['setting']??'missing'){'enabled'=>'true','disabled'=>'false','invalid'=>'"true"',default=>false};
 $GLOBALS['wc_search_context']=['enabled'=>wc_search_decode_setting($raw),'site'=>['environment'=>$_GET['environment']??'production','base_url'=>'https://belfastflowerdelivery.com']];
 $_SERVER['SCRIPT_NAME']='/inside.php';$GLOBALS['wc_search_public_page']=true;
 $code=(int)($_GET['status']??200);http_response_code($code);
 if($code>=300&&$code<400)header('Location: /cart');
 if(!function_exists('wc_e')){function wc_e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}}
 function getCompanyName($p){return 'Fixture';}
 $rowpage=['titletag'=>'Fixture','name'=>'Fixture','metadescription'=>'Fixture','metakeywords'=>'Fixture'];$prefs=[];$segs=['flowers-by-reids'];
 require ${quote(path.join(root,'web/includes/metadata.php'))};
 `);
 const port=await freePort(),server=spawn(php,['-S','127.0.0.1:'+port,router],{stdio:['ignore','ignore','pipe']});let logs='';server.stderr.on('data',d=>logs+=d);
 try{
  let ready=false;for(let i=0;i<50;i++){try{await request(port,'/ready');ready=true;break}catch(_){await pause(50)}}if(!ready)throw Error('PHP server failed: '+logs);
  let count=0;
  for(const environment of ['production','development','staging'])for(const setting of ['missing','disabled','enabled','invalid'])for(const pathname of ['/flowers-by-reids','/product/item/1']){
   const r=await request(port,pathname+'?setting='+setting+'&environment='+environment);const want=environment==='production'&&setting==='enabled'?'index, follow':'noindex, nofollow, noarchive, nosnippet';
   if(r.status!==200||r.headers['x-robots-tag']!==want||!r.body.includes('<meta name="robots" content="'+want+'">')||!r.body.includes('<meta name="googlebot" content="'+want+'">'))throw Error('Header/metadata mismatch: '+pathname+' '+environment+' '+setting);count++;
  }
  for(const pathname of ['/wccms/settings-general.php','/wccms/missing.php','/login','/cart','/checkout','/checkout-session.php','/purchase.php','/stripe-webhook.php','/address-lookup.php','/api/missing'])for(const status of [200,302,403,404,405,500]){
   const r=await request(port,pathname+'?setting=enabled&status='+status);if(r.status!==status||!r.headers['x-robots-tag']?.includes('noindex')||!r.body.includes('content="noindex, nofollow'))throw Error('Private response indexable: '+pathname+' '+status);count++;
  }
  for(const status of [302,404,500]){const r=await request(port,'/flowers-by-reids?setting=enabled&status='+status);if(!r.headers['x-robots-tag']?.includes('noindex'))throw Error('Public error/redirect indexable');count++}
  const early=await request(port,'/bootstrap-error');if(early.status!==503||!early.headers['x-robots-tag']?.includes('noindex'))throw Error('Bootstrap error not blocked');
  for(const token of ['', 'wrong','indexing-test-token']){
   const r=await request(port,'/csrf',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','Content-Length':Buffer.byteLength('csrf_token='+token)},body:'csrf_token='+token});if(r.status!==(token==='indexing-test-token'?200:403))throw Error('CSRF enforcement failed: '+r.status+' '+r.body+' '+logs.slice(-1000));count++;
  }
  console.log('PASS '+count+' synthetic HTTP checks: public headers/metadata, production-only enablement, private errors/redirects, bootstrap failure and actual shared CSRF enforcement.');
 }finally{server.kill();await new Promise(resolve=>server.once('exit',resolve));fs.rmSync(temp,{recursive:true,force:true})}
})().catch(e=>{console.error(e);process.exitCode=1});
