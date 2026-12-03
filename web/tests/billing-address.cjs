// NODE_PATH=/path/to/node_modules node tests/billing-address.cjs [chromium|webkit]
// Requires a configured development checkout. All provider responses are mocked.
const {chromium,webkit}=require('playwright');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs');const path=require('node:path');
(async()=>{
 const name=process.argv[2]||'chromium';if(!['chromium','webkit'].includes(name))throw Error('Choose chromium or webkit');
 const browser=await({chromium,webkit}[name]).launch(name==='chromium'?{executablePath:process.env.BFD_CHROMIUM_PATH||'/home/daviddev/.cache/ms-playwright/chromium-1234/chrome-linux64/chrome',args:['--no-sandbox','--no-proxy-server']}:{});
 try{
  const html=execFileSync('php8.4',[path.join(__dirname,'billing-address-fixture.php')],{encoding:'utf8'});
  for(const mobile of [false,true]){
   const context=await browser.newContext({viewport:mobile?{width:390,height:844}:{width:1440,height:1000},isMobile:mobile,hasTouch:mobile});
   const page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));let lookups=0;
   await page.route('https://billing-test.invalid/',r=>r.fulfill({contentType:'text/html',body:html}));
   await page.route('**/css/**',r=>r.fulfill({contentType:'text/css',body:''}));
   await page.route('**/address-lookup.php',r=>{lookups++;return r.fulfill({contentType:'application/json',body:JSON.stringify({choices:[{label:'1 Test Street, Belfast',address:{address1:'1 Test Street',address2:'Flat A',town:'Belfast',postcode:'BT1 1AA'}},{label:'2 Test Street, Belfast',address:{address1:'2 Test Street',town:'Belfast',postcode:'BT1 1AA'}}]})});});
   await page.goto('https://billing-test.invalid/');await page.addScriptTag({content:fs.readFileSync(path.join(__dirname,'../js/billing-address.js'),'utf8')});
   const choice=page.locator('[data-billing-choices]'),dialog=page.locator('dialog');
   await page.locator('[name=billing_postcode]').fill('bt1 1aa');await choice.waitFor({state:'visible'});await choice.selectOption('0');
   if(await dialog.evaluate(e=>e.open))throw Error('Lookup selection still forces modal');
   if(await page.locator('[name=billing_address1]').inputValue()!=='1 Test Street'||await page.locator('[name=billing_postcode]').inputValue()!=='BT1 1AA')throw Error('First address not applied');
   if(!(await page.locator('[data-billing-summary]').innerText()).includes('1 Test Street'))throw Error('Selected summary missing');
   await choice.selectOption('1');if(await page.locator('[name=billing_address1]').inputValue()!=='2 Test Street')throw Error('Second address not applied');
   await page.locator('[data-billing-edit]').click();await dialog.waitFor({state:'visible'});await page.locator('[name=billing_address1]').fill('Unsaved change');await dialog.locator('[data-billing-cancel]').first().click();await dialog.waitFor({state:'hidden'});await page.waitForFunction(()=>document.querySelector('[name=billing_address1]').value==='2 Test Street');
   if(await page.locator('[name=billing_address1]').inputValue()!=='2 Test Street')throw Error('Cancel lost selected address');
   await choice.selectOption('manual');await dialog.waitFor({state:'visible'});await page.locator('[name=billing_address1]').fill('Saved manual address');await dialog.locator('[data-billing-save]').click();await dialog.waitFor({state:'hidden'});
   if(!(await page.locator('[data-billing-summary]').innerText()).includes('Saved manual address'))throw Error('Manual address not saved');
   if(lookups!==1||errors.length)throw Error('Unexpected lookup count or JS error: '+JSON.stringify({lookups,errors}));
   await context.close();
  }
  console.log('PASS '+name+' desktop/mobile billing selection, replacement, uppercase postcode, summary, edit/cancel and manual save; provider mocked.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exit(1)});
