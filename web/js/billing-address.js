(() => {
'use strict';
document.querySelectorAll('[data-compact-billing]').forEach(root=>{
 const form=root.closest('form'),reuse=form.querySelector('[data-billing-reuse]'),postcode=root.querySelector('[name=billing_postcode]'),country=root.querySelector('[name=billing_country]'),dialog=root.querySelector('dialog'),status=root.querySelector('[data-billing-status]'),select=root.querySelector('[data-billing-choices]'),summary=root.querySelector('[data-billing-summary]'),edit=root.querySelector('[data-billing-edit]');
 const inputs=[...dialog.querySelectorAll('input,select')];let draft=null,saved=false,timer,request,revision=0,lastLookup='',results=[];
 const field=name=>form.elements.namedItem(name);
 const render=()=>{summary.textContent=['billing_address1','billing_address2','billing_town','billing_state','billing_postcode'].map(n=>field(n).value).filter(Boolean).join(', ');edit.hidden=!field('billing_address1').value;};
 const open=()=>{draft=inputs.map(e=>e.value);saved=false;dialog.showModal();};
 const update=()=>{const using=!!reuse.value;root.hidden=using;root.querySelectorAll('input,select,button').forEach(e=>e.disabled=using);postcode.required=['GB','US','CA'].includes(country.value);render();};
 reuse.addEventListener('change',update);country.addEventListener('change',update);
 root.querySelectorAll('[data-billing-cancel]').forEach(e=>e.addEventListener('click',()=>dialog.close()));
 dialog.addEventListener('close',()=>{if(!saved&&draft)inputs.forEach((e,i)=>e.value=draft[i]);draft=null;update();});
 root.querySelector('[data-billing-save]').addEventListener('click',()=>{const invalid=inputs.find(e=>!e.checkValidity());if(invalid){invalid.reportValidity();return;}saved=true;dialog.close();render();});
 root.querySelector('[data-billing-manual]').addEventListener('click',open);edit.addEventListener('click',open);
 dialog.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.tagName!=='BUTTON'){e.preventDefault();root.querySelector('[data-billing-save]').click();}});
 const lookup=async(force=false)=>{
  const compact=postcode.value.replace(/\s+/g,'').toUpperCase();
  if(reuse.value||country.value!=='GB'||!compact)return;
  if(!/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/.test(compact)){if(force)status.textContent='Enter a complete UK postcode, or enter an overseas address manually.';return;}
  if(lastLookup===compact)return;lastLookup=compact;
  request?.abort();request=new AbortController();const current=++revision;status.textContent='Finding billing addresses…';select.hidden=true;
  try{const response=await fetch('/address-lookup.php',{method:'POST',credentials:'same-origin',headers:{Accept:'application/json'},body:new URLSearchParams({postcode:compact,purpose:'billing',csrf_token:form.querySelector('[name=csrf_token]').value}),signal:request.signal});const data=await response.json();if(current!==revision)return;if(!response.ok)throw Error(data.error||'Lookup unavailable. Enter the address manually.');results=data.choices;select.replaceChildren(new Option('Select Billing Address',''));results.forEach((r,i)=>select.add(new Option(r.label,String(i))));select.add(new Option('Enter Address Manually','manual'));select.hidden=false;status.textContent='Select your billing address.';}
  catch(e){if(e.name!=='AbortError'&&current===revision){lastLookup='';status.textContent=e.message;}}
 };
 select.addEventListener('change',()=>{
  const chosen=select.value;if(!chosen)return;select.value='';
  // Let a mobile native picker dismiss before opening the manual editor.
  if(chosen==='manual'){select.blur();setTimeout(open,0);return;}
  const a=results[Number(chosen)]?.address;if(!a)return;
  // A lookup selection is already a complete address. Apply it directly rather
  // than switching from the iPhone's native select sheet into another modal.
  for(const [key,value]of Object.entries({billing_address1:a.address1,billing_address2:[a.address2,a.address3].filter(Boolean).join(', '),billing_town:a.town,billing_state:'',billing_country:'GB',billing_postcode:(a.postcode||postcode.value).trim().toUpperCase()}))field(key).value=value||'';
  render();status.textContent='Billing address selected. Use Edit to change it.';
 });
 postcode.addEventListener('input',()=>{clearTimeout(timer);request?.abort();revision++;lastLookup='';select.hidden=true;status.textContent='';timer=setTimeout(()=>lookup(),450);});
 postcode.addEventListener('blur',()=>lookup());root.querySelector('[data-billing-search]').addEventListener('click',()=>lookup(true));
 form.addEventListener('invalid',e=>{if(!reuse.value&&dialog.contains(e.target)&&!dialog.open)open();},true);
 form.wcValidateDelivery=async()=>{if(!reuse.value&&!inputs.every(e=>e.checkValidity())){if(!dialog.open)open();return false;}return true;};
 update();
});
})();
