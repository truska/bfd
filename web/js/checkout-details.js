document.querySelectorAll('[data-checkout-details]').forEach(form => {
    if(form.querySelector('[data-compact-billing]'))return;
    if(form.dataset.grouped==='1'){
        const reuse=form.querySelector('[data-billing-reuse]'), fields=form.querySelector('[data-billing-fields]');
        const country=form.querySelector('[name=billing_country]'), postcode=form.querySelector('[name=billing_postcode]');
        const update=()=>{fields.hidden=reuse.value!=='';fields.querySelectorAll('input,select').forEach(field=>{field.disabled=reuse.value!=='';});postcode.required=['GB','US','CA'].includes(country.value);};
        reuse.addEventListener('change',update);country.addEventListener('change',update);form.wcValidateDelivery=()=>Promise.resolve(true);update();return;
    }

    const method=form.querySelector('[name=method]');
    const separate=form.querySelector('#checkout-separate-delivery');
    const country=form.querySelector('[name=billing_country]');
    const billingPostcode=form.querySelector('[name=billing_postcode]');
    const deliveryPostcode=form.querySelector('[name=postcode]');
    const billingCheck=new WcPostcodeChecker(billingPostcode,form.querySelector('#billing-delivery-status'),()=>method.value==='delivery'&&!separate.checked,()=>country.value);
    const deliveryCheck=new WcPostcodeChecker(deliveryPostcode,form.querySelector('#delivery-postcode-status'),()=>method.value==='delivery'&&separate.checked);
    const update = () => {
        const delivery=method.value==='delivery';
        form.querySelector('[data-delivery-options]').hidden=!delivery;
        form.querySelector('[data-delivery-fields]').hidden=!delivery||!separate.checked;
        form.querySelector('[data-same-address-note]').hidden=separate.checked;
        form.querySelectorAll('[data-delivery-required]').forEach(field=>{field.required=delivery&&separate.checked;});
        billingPostcode.required=['GB','US','CA'].includes(country.value)||(delivery&&!separate.checked);
        const total=form.querySelector('[data-basket-total]');
        if(total)total.textContent=new Intl.NumberFormat('en-GB',{style:'currency',currency:'GBP'}).format((Number(total.dataset.subtotal)+(delivery?Number(total.dataset.delivery):0))/100);
        billingCheck.refresh();deliveryCheck.refresh();
    };
    method.addEventListener('change',update);separate.addEventListener('change',update);country.addEventListener('change',update);
    form.wcValidateDelivery=()=>method.value==='collection'?Promise.resolve(true):(separate.checked?deliveryCheck.validate():billingCheck.validate());
    if(form.id!=='checkout-details')form.addEventListener('submit',async event=>{
        event.preventDefault();
        const button=form.querySelector('button[type=submit],button:not([type])');
        button.disabled=true;
        try{if(await form.wcValidateDelivery()&&form.reportValidity())HTMLFormElement.prototype.submit.call(form);else form.reportValidity();}
        finally{button.disabled=false;}
    });
    update();
});
