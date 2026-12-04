// All address-provider/eligibility responses are synthetic; no paid API requests.
const {chromium}=require('playwright'),{execFileSync}=require('child_process'),fs=require('fs'),path=require('path');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.BFD_CHROMIUM_PATH||'/home/daviddev/.cache/ms-playwright/chromium-1234/chrome-linux64/chrome',args:['--no-sandbox','--no-proxy-server']});
 const web=path.resolve(__dirname,'..'),html=mode=>execFileSync('php8.4',[path.join(__dirname,'delivery-address-fixture.php'),mode],{encoding:'utf8'});
 let count=0;
 try{for(const mobile of [false,true]){
  async function fixture(mode='product',provider='notfound'){
   const context=await browser.newContext({viewport:mobile?{width:390,height:844}:{width:1440,height:1000}}),page=await context.newPage();let lookups=0,release;
   const gate=new Promise(r=>release=r),errors=[];page.on('pageerror',e=>errors.push(e.message));
   await page.route('https://address-test.invalid/**',async route=>{
    const url=new URL(route.request().url());
    if(url.pathname==='/'){await route.fulfill({contentType:'text/html',body:html(mode)});return}
    if(url.pathname==='/includes/ajaxpostcodecheck.php'){
     const value=new URLSearchParams(route.request().postData()).get('postcode');
     if(value==='BT27XX'){await route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'Synthetic area check outage'})});return}
     const valid=/^(BT1|BT2)\d[A-Z]{2}$/.test(value);
     await route.fulfill({status:valid?200:422,contentType:'application/json',body:JSON.stringify({valid,postcode:valid?value.slice(0,-3)+' '+value.slice(-3):value,message:valid?'Delivery is available.':'We cannot deliver to that postcode.'})});return;
    }
    if(url.pathname==='/address-lookup.php'){
     lookups++;if(provider==='delayed')await gate;
     try{
      if(provider==='network'){await route.abort();return}
      if(provider==='notfound'||provider==='delayed'){await route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({error:'No addresses found.'})});return}
      if(provider==='outage'){await route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'Lookup temporarily unavailable.'})});return}
      const address={address1:'Provider Road',address2:'Flat 1',address3:'',town:'Belfast',postcode:'BT1 9ZZ'};
      await route.fulfill({contentType:'application/json',body:JSON.stringify({choices:provider==='empty'?[]:[{token:'provider-token',label:'Provider Road',address}],next_page:null})});return;
     }catch(_){return}
    }
    const file=path.join(web,url.pathname);if(fs.existsSync(file)){await route.fulfill({path:file});return}await route.abort();
   });
   await page.goto('https://address-test.invalid/');return {page,context,errors,root:page.locator('[data-address-picker]'),lookups:()=>lookups,release};
  }
  for(const provider of ['notfound','empty','outage','network']){
   const f=await fixture('product',provider),p=f.page,root=f.root;await root.locator('[data-address-postcode]').fill('bt1 9zz');const dialog=root.locator('dialog');await dialog.waitFor({state:'visible'});
   if(!await root.locator('[data-address-lookup-message]').isVisible()||!(await root.locator('[data-address-lookup-message]').innerText()).includes('Sorry, we could not find your postcode'))throw Error('Missing lookup-failure explanation');
   if(!await root.locator('[data-address-field=town]').evaluate(e=>e.closest('label').nextElementSibling.querySelector('[data-dialog-postcode]')))throw Error('Postcode field is not immediately after Town');
   if(await root.locator('[data-dialog-postcode]').inputValue()!=='BT1 9ZZ')throw Error('Postcode not normalized / missing from dialog');
   await dialog.locator('[data-save-manual]').click();if(!await dialog.isVisible())throw Error('Empty manual address accepted');
   await root.locator('[data-address-field=address1]').fill('New Build Road');await root.locator('[data-address-field=town]').fill('Belfast');await root.locator('[data-line-instructions]').fill('Use side door');await dialog.locator('[data-save-manual]').click();await dialog.waitFor({state:'hidden'});
   const saved=await p.locator('form').evaluate(form=>Object.fromEntries(new FormData(form)));if(saved.address_token!=='manual'||saved.delivery_address1!=='New Build Road'||saved.postcode!=='BT1 9ZZ'||saved.instructions!=='Use side door')throw Error('Manual fallback did not preserve submitted fields');
   if(!await p.locator('form').evaluate(form=>form.wcAddressPicker.validate()))throw Error('Completed manual address cannot continue');
   if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('product','delayed');await f.root.locator('[data-address-postcode]').fill('BT1 9ZZ');await f.root.locator('[data-enter-address-manually]').waitFor({state:'visible'});await f.root.locator('[data-enter-address-manually]').click();await f.root.locator('dialog').waitFor({state:'visible'});
   await f.root.locator('[data-address-field=address1]').fill('Manual Before Lookup');await f.root.locator('[data-address-field=town]').fill('Belfast');await f.root.locator('[data-save-manual]').click();f.release();await f.page.waitForTimeout(200);
   if(await f.root.locator('dialog').isVisible()||!(await f.root.locator('[data-manual-summary]').innerText()).includes('Manual Before Lookup'))throw Error('Late lookup overwrote manual address');
   if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('product','success');await f.root.locator('[data-address-postcode]').fill('BT1 9ZZ');await f.root.locator('[data-address-choice] option[value=provider-token]').waitFor({state:'attached'});await f.root.locator('[data-address-choice]').selectOption('provider-token');await f.root.locator('dialog').waitFor({state:'visible'});
   await f.root.locator('[data-save-manual]').click();await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});
   if(await f.root.locator('[data-address-choice]').inputValue()!=='provider-token')throw Error('Unedited provider address lost its server token');
   await f.root.locator('[data-edit-manual]').click();await f.root.locator('dialog').waitFor({state:'visible'});
   if(!await f.root.locator('[data-address-field=address1]').isEditable())throw Error('Confirmation still read-only');
   await f.root.locator('[data-address-field=address1]').fill('Corrected Street');await f.root.locator('[data-save-manual]').click();await f.root.locator('dialog').waitFor({state:'hidden'});await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});
   if(await f.root.locator('[data-address-choice]').inputValue()!=='manual'||!await f.root.locator('[data-manual-summary]').innerText().then(t=>t.includes('Corrected Street')))throw Error('Lookup correction not saved as validated manual entry');
   await f.root.locator('[data-edit-manual]').click();await f.root.locator('[data-address-field=address1]').fill('Cancelled Draft');await f.page.keyboard.press('Escape');await f.root.locator('dialog').waitFor({state:'hidden'});await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});if(!await f.root.locator('[data-manual-summary]').innerText().then(t=>t.includes('Corrected Street')))throw Error('Cancel overwrote saved correction');
   if(await f.page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1))throw Error('Mobile horizontal overflow');if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('product','delayed');await f.root.locator('[data-address-postcode]').fill('BT1 9ZZ');await f.root.locator('[data-enter-address-manually]').waitFor({state:'visible'});
   await f.root.locator('[data-address-postcode]').fill('SW1A 1AA');f.release();await f.root.locator('[data-find-address]').click();await f.page.waitForTimeout(350);
   if(await f.root.locator('dialog').isVisible()||await f.root.locator('[data-enter-address-manually]').isVisible()||(await f.root.locator('[data-address-status]').innerText()).includes('Delivery is available'))throw Error('Stale provider failure overrode an out-of-area postcode');
   if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('product','notfound');await f.root.locator('[data-address-postcode]').fill('BT1 9ZZ');await f.root.locator('dialog').waitFor({state:'visible'});
   await f.root.locator('[data-address-field=address1]').fill('Kept Address');await f.root.locator('[data-address-field=town]').fill('Belfast');await f.root.locator('[data-line-instructions]').fill('Keep these instructions');
   for(const code of ['G1 1AA','BT99 1AA','BT10 1AA','BT1','BT2 7XX']){
    await f.root.locator('[data-dialog-postcode]').fill(code);await f.root.locator('[data-save-manual]').click();await f.page.waitForFunction(()=>document.querySelector('[data-dialog-postcode]').validationMessage!=='');
    if(!await f.root.locator('dialog').isVisible()||await f.root.locator('[data-address-postcode]').inputValue()!=='BT1 9ZZ'||await f.root.locator('[data-address-field=address1]').inputValue()!=='Kept Address')throw Error('Invalid corrected postcode bypassed approval or wiped draft');
   }
   await f.root.locator('[data-dialog-postcode]').fill('bt2 8yy');await f.root.locator('[data-save-manual]').click();await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});
   const values=await f.page.locator('form').evaluate(form=>Object.fromEntries(new FormData(form)));
   if(values.postcode!=='BT2 8YY'||values.address_token!=='manual'||values.delivery_address1!=='Kept Address'||values.instructions!=='Keep these instructions')throw Error('Approved correction did not update submitted postcode/address');
   if(f.lookups()!==1)throw Error('Correcting postcode used address-provider lookup');
   await f.root.locator('[data-edit-manual]').click();await f.root.locator('[data-dialog-postcode]').fill('G1 1AA');await f.page.keyboard.press('Escape');await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});
   if(await f.root.locator('[data-address-postcode]').inputValue()!=='BT2 8YY'||!(await f.root.locator('[data-manual-summary]').innerText()).includes('BT2 8YY'))throw Error('Cancelled postcode edit changed saved delivery');
   if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('product','success');await f.root.locator('[data-address-postcode]').fill('BT1 9ZZ');await f.root.locator('[data-address-choice] option[value=provider-token]').waitFor({state:'attached'});await f.root.locator('[data-address-choice]').selectOption('provider-token');await f.root.locator('dialog').waitFor({state:'visible'});
   if(await f.root.locator('[data-address-lookup-message]').isVisible())throw Error('Successful lookup showed failure message');
   await f.root.locator('[data-dialog-postcode]').fill('BT2 8YY');await f.root.locator('[data-save-manual]').click();await f.root.locator('[data-manual-summary]').waitFor({state:'visible'});
   if(await f.root.locator('[data-address-choice]').inputValue()!=='manual'||await f.root.locator('[data-address-postcode]').inputValue()!=='BT2 8YY')throw Error('Changed postcode retained old provider token');
   if(f.errors.length)throw Error(f.errors.join(';'));await f.context.close();count++;
  }
  {
   const f=await fixture('basket','success');await f.root.locator('[data-edit-manual]').click();await f.root.locator('[data-address-field=address1]').fill('Corrected Basket Address');await f.root.locator('[data-save-manual]').click();await f.root.locator('dialog').waitFor({state:'hidden'});if(await f.root.locator('[data-address-choice]').inputValue()!=='manual')throw Error('Saved basket correction lost');await f.context.close();count++;
  }
  {
   const f=await fixture('product','success');for(const code of ['BT1','BT10 1AA','SW1A 1AA']){await f.root.locator('[data-address-postcode]').fill(code);await f.root.locator('[data-find-address]').click();await f.page.waitForTimeout(350);if(await f.root.locator('dialog').isVisible()||await f.root.locator('[data-enter-address-manually]').isVisible()||f.lookups())throw Error('Invalid/outside exact area reached address provider/manual entry')}
   await f.page.locator('[name=fulfilment]').selectOption('collection');if(!await f.page.locator('form').evaluate(form=>form.wcAddressPicker.validate()))throw Error('Collection needs delivery address');await f.context.close();count++;
  }
 }
 console.log('PASS '+count+' desktop/mobile delivery flows: no-results/errors/network manual fallback, early manual entry, stale request safety, editable lookup/basket confirmation, save/cancel, required fields, corrected-postcode approval/cancel and exact-area/collection gating.');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
