const {chromium}=require('playwright');const fs=require('fs');
(async()=>{
 const browser=await chromium.launch({...(process.env.WC_CHROMIUM_PATH?{executablePath:process.env.WC_CHROMIUM_PATH}:{}),headless:true,args:['--no-sandbox','--no-proxy-server']});
 const page=await browser.newPage({viewport:{width:1280,height:1000}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const [name,minimum,maximum] of [['single',1,1],['notes',3,3],['long',2,10]]){
  const source=name==='notes'?'/tmp/bfd-delivery-notes-preview.html':'/tmp/bfd-delivery-note-'+name+'-preview.html';
  await page.goto('file://'+source);await page.emulateMedia({media:'print'});
  const output='/tmp/bfd-delivery-'+name+'.pdf';await page.pdf({path:output,preferCSSPageSize:true,printBackground:true});
  const raw=fs.readFileSync(output).toString('latin1');const pages=[...raw.matchAll(/\/Type\s*\/Page\b/g)].length;
  if(!pages||pages<minimum||pages>maximum)throw Error(name+': unexpected page count '+pages);
  const dimensions=raw.match(/\/MediaBox\s*\[\s*0\s+0\s+([\d.]+)\s+([\d.]+)/);
  if(!dimensions||Math.abs(Number(dimensions[1])-595.28)>2||Math.abs(Number(dimensions[2])-841.89)>2)throw Error('Not A4');
  const content=await page.locator('main').innerText();
  if(content.includes('£')||content.includes('12998'))throw Error('Price leaked');
  if(name==='notes'){
   const sheets=await page.locator('[data-delivery-note]').allTextContents();
   if(sheets.length!==3||!sheets[0].includes('Product 1')||sheets[0].includes('Product 3')||!sheets[1].includes('Product 3')||sheets[1].includes('Product 1')||!sheets[2].includes('Product 4'))throw Error('Printed jobs leaked or split incorrectly');
  }
  console.log('PASS '+name+': '+pages+' A4 page(s), no prices');
 }
 await page.goto('file:///tmp/bfd-delivery-note-single-preview.html');await page.emulateMedia({media:'screen'});await page.screenshot({path:'/tmp/bfd-delivery-note-desktop.png',fullPage:true});
 await page.setViewportSize({width:390,height:844});await page.reload();if(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1))throw Error('Mobile overflow');
 await page.screenshot({path:'/tmp/bfd-delivery-note-mobile.png',fullPage:true});
 if(errors.length)throw Error(errors.join('; '));await browser.close();console.log('PASS desktop/mobile note layout and browser console');
})().catch(e=>{console.error(e);process.exit(1)});
