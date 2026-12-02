(() => {
    'use strict';
    const form = document.getElementById('product-cart-form');
    if (!form) return;
    const price = document.getElementById('product-unit-price');
    const updatePrice = () => {
        let pence = Number(form.dataset.basePence);
        form.querySelectorAll('select[name^="options["]').forEach(select => {
            pence += Number(select.selectedOptions[0]?.dataset.pricePence || 0);
        });
        price.textContent = (pence / 100).toFixed(2);
    };
    form.addEventListener('change', updatePrice);
    updatePrice();
    if (window.jQuery?.fn.datepicker) {
        jQuery('#devdate').datepicker({format: 'dd-mm-yyyy', startDate: new Date(), endDate: '+1y',
            forceParse: false, daysOfWeekDisabled: [0], datesDisabled: JSON.parse(form.dataset.excludedDates), autoclose: true});
    }
    const postcode=document.getElementById('postcodecheck');
    const status=document.getElementById('postcodelabel');
    const fulfilment=document.getElementById('fulfilment');
    const checker=form.wcAddressPicker||new WcPostcodeChecker(postcode,status,()=>fulfilment.value==='delivery');
    const updateFulfilment=()=>{
        const collection=fulfilment.value==='collection';
        postcode.disabled=collection;postcode.required=!collection;
        checker.refresh();
        if(collection&&status)status.textContent='Collection selected — no delivery postcode needed.';
    };
    fulfilment.addEventListener('change',updateFulfilment);updateFulfilment();
    form.addEventListener('submit',async event=>{
        event.preventDefault();const button=form.querySelector('[type=submit]');
        button.disabled=true;
        try {
            if(await checker.validate() && form.reportValidity())HTMLFormElement.prototype.submit.call(form);
            else {form.reportValidity();button.disabled=false;}
        }catch(error){button.disabled=false;if(status)status.textContent='Please try again.';}
    });
})();
