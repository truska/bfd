(() => {
    'use strict';
    const selector='input[autocomplete~="postal-code"],input[name*="postcode"],textarea[name="postcodes"]';
    const normalize=field=>{
        if(!field.matches?.(selector))return;
        const start=field.selectionStart,end=field.selectionEnd;
        const value=field.value.toUpperCase();
        if(value!==field.value){field.value=value;if(start!==null)field.setSelectionRange(start,end);}
        field.setAttribute('autocapitalize','characters');
    };
    document.addEventListener('input',event=>normalize(event.target),true);
    document.addEventListener('change',event=>normalize(event.target),true);
    document.addEventListener('submit',event=>event.target.querySelectorAll(selector).forEach(normalize),true);
    const init=()=>document.querySelectorAll(selector).forEach(normalize);
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
