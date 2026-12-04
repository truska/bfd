// Standalone loopback Apache with synthetic files and a disposable TLS certificate.
const fs=require('fs'),os=require('os'),path=require('path'),http=require('http'),https=require('https'),net=require('net'),{spawn,execFileSync}=require('child_process');
const root=path.resolve(__dirname,'../..'),temp=fs.mkdtempSync(path.join(os.tmpdir(),'bfd-index-apache-'));let server;
const pause=ms=>new Promise(r=>setTimeout(r,ms));const port=()=>new Promise(r=>{const s=net.createServer();s.listen(0,'127.0.0.1',()=>{const p=s.address().port;s.close(()=>r(p))})});
function request(p,url,tls=true,host='belfastflowerdelivery.com'){return new Promise((resolve,reject)=>{const q=(tls?https:http).request({host:'127.0.0.1',port:p,path:url,headers:{Host:host},rejectUnauthorized:false},res=>{res.resume();res.on('end',()=>resolve({status:res.statusCode,headers:res.headers}))});q.on('error',reject);q.end()})}
(async()=>{
 const plain=await port(),secure=await port(),doc=path.join(temp,'web');fs.mkdirSync(doc);fs.mkdirSync(path.join(doc,'error'));fs.mkdirSync(path.join(doc,'wccms'));fs.writeFileSync(path.join(doc,'inside.php'),'Synthetic public fixture');fs.writeFileSync(path.join(doc,'wccms','existing.php'),'Synthetic private fixture');fs.writeFileSync(path.join(doc,'error','403.html'),'Forbidden fixture');
 const rules=execFileSync(process.env.WC_PHP_BINARY||'php8.4',[path.join(root,'private/deployment/render-htaccess.php'),'https://belfastflowerdelivery.com'],{encoding:'utf8'});fs.writeFileSync(path.join(doc,'.htaccess'),rules);
 execFileSync('openssl',['req','-x509','-newkey','rsa:2048','-nodes','-keyout',path.join(temp,'key.pem'),'-out',path.join(temp,'cert.pem'),'-days','1','-subj','/CN=belfastflowerdelivery.com'],{stdio:'ignore'});
 const modules=['mpm_event','authz_core','authz_host','dir','mime','rewrite','headers','socache_shmcb','ssl'].map(n=>'LoadModule '+n+'_module /usr/lib/apache2/modules/mod_'+n+'.so').join('\n');
 const config=`ServerRoot "${temp}"
PidFile "${temp}/httpd.pid"
ServerName belfastflowerdelivery.com
Listen 127.0.0.1:${plain}
Listen 127.0.0.1:${secure}
${modules}
ErrorLog "${temp}/error.log"
TypesConfig /etc/mime.types
DocumentRoot "${doc}"
<Directory "${doc}">
AllowOverride All
Options FollowSymLinks
Require all granted
</Directory>
ErrorDocument 403 /error/403.html
<VirtualHost 127.0.0.1:${secure}>
SSLEngine on
SSLCertificateFile "${temp}/cert.pem"
SSLCertificateKeyFile "${temp}/key.pem"
</VirtualHost>
`;
 fs.writeFileSync(path.join(temp,'httpd.conf'),config);server=spawn(process.env.WC_APACHE_BINARY||'/usr/sbin/apache2',['-f',path.join(temp,'httpd.conf'),'-DFOREGROUND'],{stdio:['ignore','ignore','pipe']});let logs='';server.stderr.on('data',d=>logs+=d);
 try{
  let ready=false;for(let i=0;i<80;i++){try{await request(secure,'/flowers-by-reids');ready=true;break}catch(_){if(server.exitCode!==null)break;await pause(50)}}if(!ready)throw Error('Fixture Apache startup failed '+logs+(fs.existsSync(path.join(temp,'error.log'))?fs.readFileSync(path.join(temp,'error.log'),'utf8'):''));
  const publicResponse=await request(secure,'/flowers-by-reids');if(publicResponse.status!==200||publicResponse.headers['x-robots-tag'])throw Error('Unconditional Apache public block or invalid rules: '+JSON.stringify(publicResponse));
  let checked=0;
  for(const pathname of ['/wccms/existing.php','/wccms/missing.php','/login','/cart','/checkout','/checkout-session.php','/stripe-webhook.php','/address-lookup.php','/purchase.php','/truskacms/old','/process','/images1','/sitemap-generator','/updatemailchimp','/includes/private.php','/inside.php?url=checkout','/%77ccms/existing.php']){
   const r=await request(secure,pathname);if(!r.headers['x-robots-tag']?.includes('noindex, nofollow'))throw Error('Apache private header missing '+pathname+' '+JSON.stringify(r));checked++;
  }
  for(const pathname of ['/truskacms/old','/includes/private.php','/check.php','/tests/probe.php','/filestore/example.php','/.git/config']){const r=await request(secure,pathname);if(r.status!==403)throw Error('Access restriction changed '+pathname+' '+r.status);checked++}
  for(const host of ['belfastflowerdelivery.com','www.belfastflowerdelivery.com']){const r=await request(plain,'/flowers-by-reids',false,host);if(r.status!==302||r.headers.location!=='https://belfastflowerdelivery.com/flowers-by-reids')throw Error('HTTP canonical redirect wrong');checked++}
  const stage=await request(secure,'/flowers-by-reids',true,'bfd.witecanvas.com');if(!stage.headers['x-robots-tag']?.includes('noindex'))throw Error('Staging hostname lost indexing block');
  const www=await request(secure,'/product/item/12?section=2',true,'www.belfastflowerdelivery.com');if(www.status!==302||www.headers.location!=='https://belfastflowerdelivery.com/product/item/12?section=2')throw Error('HTTPS non-www canonical redirect wrong');
  const privateRedirect=await request(plain,'/cart',false,'www.belfastflowerdelivery.com');if(!privateRedirect.headers['x-robots-tag']?.includes('noindex')||privateRedirect.headers.location!=='https://belfastflowerdelivery.com/cart')throw Error('Private canonical redirect lost noindex');
  console.log('PASS '+checked+' Apache checks plus TLS non-www/private redirects: conditional headers survive internal rewrites/error documents, public pages unblocked, access rules unchanged.');
 }finally{if(server.exitCode===null){server.kill();await new Promise(r=>server.once('exit',r))}}
})().catch(e=>{console.error(e);process.exitCode=1}).finally(()=>fs.rmSync(temp,{recursive:true,force:true}));
