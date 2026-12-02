// NODE_PATH=/path/to/node_modules node tests/security-boundaries.cjs https://staging-host
const {request}=require('playwright');
(async()=>{
 const baseURL=process.argv[2];
 if(!baseURL || new URL(baseURL).protocol!=='https:')throw Error('Supply an HTTPS test base URL');
 const api=await request.newContext({ignoreHTTPSErrors:true,baseURL});
 try {
  const checks=[
   ['/truskacms/',403],['/stripe_v7.39/',403],['/jstiny/',403],['/.git/config',403],
   ['/app/code/core/Zend/Form/Decorator/Form.php',403],['/js/index.php',403],
   ['/includes/_notes/dwsync.xml',403],['/includes/content-cart.php',403],
   ['/includes/cms-logs.php',403],['/includes/cms-logs-table.php',403],['/includes/content-cart.php/extra',403],['/includes/content-receipt.php',403],
   ['/includes/ajaxpostcodecheck.php/extra',403],['/check.php',403],['/check.php/extra',403],['/truska.php',403],
   ['/filestore/images/products/original/',403],
  ];
  for(const route of ['reciept','process','your-account-update','change-password','change-email','images1','sitemap-generator','updatemailchimp']){
   checks.push(['/inside.php?url='+route,410]);
  }
  checks.push(['/images1',410],['/sitemap-generator',410],['/change-password',410]);
  checks.push(['/inside.php?url=special-flowers/test/1%20OR%201=1',404]);
  checks.push(['/inside.php?url=Product/example/not-a-number',404]);
  for(const[path,expected]of checks){const r=await api.get(path,{maxRedirects:0});if(r.status()!==expected)throw Error(`${path}: ${r.status()}, expected ${expected}`);}
  for(const path of ['/cart-add.php','/checkout-session.php','/address-lookup.php']){
   const r=await api.post(path,{form:{},maxRedirects:0});if(r.status()!==403)throw Error('Missing CSRF accepted: '+path);
  }
  const oldCart=await api.get('/inside.php?url=cartv2',{maxRedirects:0});
  if(oldCart.status()!==303||!oldCart.headers().location.endsWith('/cart'))throw Error('Legacy cart redirect failed');
  const webhook=await api.post('/stripe-webhook.php',{data:{id:'invalid-boundary-probe'}});
  if(webhook.status()!==400)throw Error('Unsigned webhook accepted');
  for(const path of ['/wccms/','/wccms/index.php','/wccms/orders.php','/wccms/orders.php?view=refunds','/wccms/products.php','/wccms/action-log.php','/wccms/email-log.php']){
   const cms=await api.get(path,{maxRedirects:0});
   if(cms.status()!==303||!cms.headers().location.endsWith('/wccms/login.php'))throw Error('CMS login boundary failed: '+path);
  }
  for(const path of ['/flowers-by-reids','/wedding-flowers','/funeral-flowers','/contact-flowers-by-reids','/cart']){
   const r=await api.get(path);if(r.status()!==200)throw Error('Current page failed: '+path+' '+r.status());
  }
  const r=await api.get('/inside.php?url=flowers-by-reids/'+encodeURIComponent('<svg onload=alert(1)>'));
  const html=await r.text();
  if(html.includes('<svg onload=alert(1)>')||html.includes('START footer-debug.php'))throw Error('Public diagnostics/input reflected');
  console.log(`PASS ${checks.length} retired/access-control boundaries, CSRF, webhook signature, CMS login and current-page smoke checks.`);
 }finally{await api.dispose();}
})().catch(e=>{console.error(e.message);process.exit(1)});
