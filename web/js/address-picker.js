(() => {
    'use strict';
    document.querySelectorAll('[data-address-picker]').forEach(root => {
        const form=root.closest('form'), postcode=root.querySelector('[data-address-postcode]'), choice=root.querySelector('[data-address-choice]');
        const fields=root.querySelector('[data-selected-address]'), status=root.querySelector('[data-address-status]'), recipient=form.querySelector('[data-product-recipient]')||root.querySelector('[data-recipient]');
        const method=form.querySelector('[name=fulfilment]');
        const dialog=root.querySelector('[data-manual-dialog]'), fieldsHome=root.querySelector('[data-address-fields-home]');
        const manualBody=root.querySelector('[data-manual-body]'), manualSummary=root.querySelector('[data-manual-summary]');
        const dialogPostcode=root.querySelector('[data-dialog-postcode]'), dialogStatus=root.querySelector('[data-dialog-postcode-status]');
        manualBody.append(fields,root.querySelector('[data-line-notes]'));
        const externalRecipient=recipient.hasAttribute('data-product-recipient');
        let manualDraft=null, manualSaved=false, manualSaving=false, committedChoice=choice.value;
        const existing=JSON.parse(root.dataset.existing), initial=JSON.parse(root.dataset.initial);
        const choices=new Map(Object.entries(existing));if(initial)choices.set(choice.value,initial);
        const enabled=()=>!method||method.value==='delivery';
        const area=new WcPostcodeChecker(postcode,status,enabled);
        const dialogArea=new WcPostcodeChecker(dialogPostcode,dialogStatus,()=>enabled()&&dialog.open);
        let address=initial,request,revision=0,nextPage=null,lookupPending=null;
        let lastPostcode=compactInitial(postcode.value),verifiedPostcode=initial?compactInitial(initial.postcode):'';
        let eligiblePostcode=verifiedPostcode,failedLookupPostcode='';
        function compactInitial(value){return value.replace(/\s+/g,'').toUpperCase();}
        const compact=value=>value.replace(/\s+/g,'').toUpperCase();
        const showFields=()=>{
            const active=enabled(),selected=!!choice.value;
            fields.hidden=!active||!selected;
            manualSummary.hidden=!active||!selected||dialog.open;
            const summaryLines=[recipient.value,...[...root.querySelectorAll('[data-address-field]')].map(field=>field.value),postcode.value].filter(Boolean);
            root.querySelector('[data-manual-summary-text]').textContent=summaryLines.join(', ');
            root.querySelector('[data-line-notes]').hidden=!active||!selected;
            const current=compact(postcode.value);
            const hasResults=current&&eligiblePostcode===current;
            choice.querySelectorAll('option').forEach(option=>{if(choices.has(option.value))option.hidden=compact(choices.get(option.value).postcode)!==current;});
            root.querySelector('[data-address-results]').hidden=!active||!hasResults;
            root.querySelector('[data-enter-address-manually]').hidden=!active||!hasResults;
            choice.hidden=!active||!hasResults;choice.disabled=!active;
            root.querySelector('[data-address-select-label]').hidden=!active||!hasResults;
            root.querySelector('[data-address-placeholder]').hidden=!active||selected||hasResults;
            root.querySelector('[data-line-instructions]').disabled=!active||!selected;
            root.querySelectorAll('button').forEach(button=>{button.disabled=!active;});
            root.querySelectorAll('[data-address-field]').forEach(field=>{field.disabled=!active||!selected;field.required=active&&selected&&['address1','town'].includes(field.dataset.addressField);field.readOnly=false;});
            dialogPostcode.disabled=!active||!selected;dialogPostcode.required=active&&selected;
            recipient.disabled=externalRecipient?false:!active||!selected;recipient.required=externalRecipient||active&&selected;
        };
        const select=()=>{
            address=choices.get(choice.value)||null;
            if(address){
                postcode.value=address.postcode;
                root.querySelectorAll('[data-address-field]').forEach(field=>{field.value=address[field.dataset.addressField]||'';});
                if(!externalRecipient&&address.recipient_name)recipient.value=address.recipient_name;
                // Reusing an address must not copy another product’s delivery instructions.
            }else if(choice.value==='manual'){
                root.querySelectorAll('[data-address-field]').forEach(field=>{field.readOnly=false;});
            }
            lastPostcode=compact(postcode.value);verifiedPostcode=lastPostcode;eligiblePostcode=lastPostcode;
            committedChoice=choice.value;
            postcode.setCustomValidity('');area.refresh();showFields();
        };
        const refresh=()=>{
            const current=compact(postcode.value);
            if(current!==lastPostcode){
                choice.value='';committedChoice='';address=null;verifiedPostcode='';eligiblePostcode='';failedLookupPostcode='';request?.abort();revision++;nextPage=null;
                choice.querySelectorAll('[data-provider]').forEach(option=>option.remove());
                root.querySelector('[data-more-addresses]').hidden=true;
                root.querySelectorAll('[data-address-field]').forEach(field=>{field.value='';});
            }
            lastPostcode=current;
            postcode.disabled=!enabled();postcode.required=enabled();area.refresh();showFields();
            if(!enabled())status.textContent='Collection selected — no delivery address needed.';
        };
        const lookup=async(page=0)=>{
            const lookupKey=compact(postcode.value)+':'+page;
            if(lookupPending===lookupKey)return false;
            lookupPending=lookupKey;
            if(!enabled()||!await area.validate()){lookupPending=null;postcode.reportValidity();return false;}
            eligiblePostcode=compact(postcode.value);showFields();
            request?.abort();request=new AbortController();const current=++revision,query=postcode.value;
            const button=root.querySelector('[data-find-address]');button.disabled=true;status.textContent='Finding addresses…';
            try{
                const response=await fetch('/address-lookup.php',{method:'POST',credentials:'same-origin',headers:{Accept:'application/json'},body:new URLSearchParams({postcode:query,page:String(page),csrf_token:form.querySelector('[name=csrf_token]').value}),signal:request.signal});
                const data=await response.json();if(current!==revision||!enabled()||postcode.value!==query)return false;
                if(!response.ok)throw new Error(data.error||'Address lookup is unavailable. Enter the address manually.');
                if(page===0){choice.querySelectorAll('[data-provider]').forEach(option=>option.remove());choice.value='';committedChoice='';address=null;}
                if(!Array.isArray(data.choices)||data.choices.length===0)throw new Error('No addresses were found. Please enter your delivery address.');
                failedLookupPostcode='';
                data.choices.forEach(result=>{choices.set(result.token,result.address);const option=new Option(result.label,result.token);option.dataset.provider='1';choice.add(option,choice.querySelector('option[value=manual]'));});
                verifiedPostcode=compact(query);lastPostcode=verifiedPostcode;
                nextPage=data.next_page;root.querySelector('[data-more-addresses]').hidden=nextPage===null;
                status.textContent='Delivery is available. Select your address.';status.classList.remove('text-danger');showFields();return true;
            }catch(error){
                if(error.name==='AbortError'||current!==revision||!enabled()||compact(postcode.value)!==compact(query))return false;
                verifiedPostcode=compact(query);eligiblePostcode=verifiedPostcode;failedLookupPostcode=verifiedPostcode;nextPage=null;
                root.querySelector('[data-more-addresses]').hidden=true;showFields();
                if(page===0&&!committedChoice&&!dialog.open)await openManual();
                status.textContent='Delivery is available in this area. Address lookup could not find your address — please enter it manually.';
                status.classList.remove('text-danger');
                return false;
            }
            finally{if(lookupPending===lookupKey)lookupPending=null;button.disabled=!enabled();}
        };
        const openAddress=async(token)=>{
            if(!enabled()||!await area.validate()){choice.value=committedChoice;postcode.reportValidity();return;}
            if(dialog.open)return;
            request?.abort();revision++;lookupPending=null;
            eligiblePostcode=compact(postcode.value);
            manualDraft={choice:committedChoice,address,verified:verifiedPostcode,values:[...fields.querySelectorAll('input')].map(field=>field.value),notes:root.querySelector('[data-line-instructions]').value};
            manualSaved=false;choice.value=token;
            if(token==='manual'){address=null;choices.delete('manual');}
            else {const previous=committedChoice;select();committedChoice=previous;}
            verifiedPostcode=compact(postcode.value);lastPostcode=verifiedPostcode;
            dialog.querySelector('h3').textContent=token==='manual'?'Enter Delivery Address':'Confirm or Edit Delivery Address';
            root.querySelector('[data-save-manual]').textContent=token==='manual'?'Save Address':'Confirm Address';
            dialogPostcode.value=postcode.value;dialogArea.refresh();
            root.querySelector('[data-address-lookup-message]').hidden=failedLookupPostcode!==compact(postcode.value);
            showFields();dialog.showModal();showFields();
        };
        const openManual=()=>openAddress('manual');
        const saveManual=async()=>{
            if(manualSaving||!dialog.open)return;
            manualSaving=true;const draft=manualDraft;
            try{
                dialogPostcode.value=dialogPostcode.value.trim().toUpperCase();dialogPostcode.setCustomValidity('');
                const emptyField=[...fields.querySelectorAll('input')].find(field=>!field.checkValidity());
                if(emptyField){emptyField.reportValidity();return;}
                if(!await dialogArea.validate()){if(dialog.open)dialogPostcode.reportValidity();return;}
                if(!dialog.open||manualDraft!==draft)return;
                if(dialogArea.validated!==compact(dialogPostcode.value)){
                    dialogPostcode.setCustomValidity('We could not check this delivery area. Please try again.');
                    dialogStatus.textContent='We could not check this delivery area. Please try again.';dialogPostcode.reportValidity();return;
                }
                const invalid=[...fields.querySelectorAll('input')].find(field=>!field.checkValidity());
                if(invalid){invalid.reportValidity();return;}
                const selectedAddress=choices.get(choice.value),changedPostcode=compact(dialogPostcode.value)!==compact(postcode.value);
                if(changedPostcode||choice.value!=='manual'&&selectedAddress&&[...fields.querySelectorAll('[data-address-field]')].some(field=>field.value.trim()!==(selectedAddress[field.dataset.addressField]||'').trim())){
                    // Edited text must use the server-validated manual path, not a
                    // provider token that belongs to a different address/postcode.
                    choice.value='manual';address=null;
                }
                if(changedPostcode){
                    request?.abort();revision++;lookupPending=null;nextPage=null;
                    choice.querySelectorAll('[data-provider]').forEach(option=>option.remove());
                    root.querySelector('[data-more-addresses]').hidden=true;failedLookupPostcode='';
                }
                area.useValidatedPostcode(dialogPostcode.value);
                lastPostcode=compact(postcode.value);verifiedPostcode=lastPostcode;eligiblePostcode=lastPostcode;
                manualSaved=true;committedChoice=choice.value;dialog.close();
            }finally{manualSaving=false;}
        };
        dialog.addEventListener('close',()=>{
            if(!manualSaved&&manualDraft){choice.value=manualDraft.choice;committedChoice=manualDraft.choice;address=manualDraft.address;verifiedPostcode=manualDraft.verified;[...fields.querySelectorAll('input')].forEach((field,index)=>{field.value=manualDraft.values[index];});root.querySelector('[data-line-instructions]').value=manualDraft.notes;}
            dialogArea.refresh();manualDraft=null;showFields();
        });
        dialog.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target.tagName!=='TEXTAREA'&&event.target.tagName!=='BUTTON'){event.preventDefault();saveManual();}});
        root.querySelectorAll('[data-cancel-manual]').forEach(button=>button.addEventListener('click',()=>dialog.close()));
        root.querySelector('[data-save-manual]').addEventListener('click',saveManual);
        root.querySelector('[data-enter-address-manually]').addEventListener('click',openManual);
        root.querySelector('[data-edit-manual]').addEventListener('click',()=>openAddress(committedChoice));
        choice.addEventListener('change',()=>{const token=choice.value;choice.value=committedChoice;if(token)openAddress(token);else{committedChoice='';choice.value='';showFields();}});
        postcode.addEventListener('input',()=>{request?.abort();revision++;refresh();});
        postcode.addEventListener('postcode:valid',()=>{
            eligiblePostcode=compact(postcode.value);showFields();
            if(enabled()&&!dialog.open&&verifiedPostcode!==compact(postcode.value))lookup();
        });
        // Leaving the field follows the same eligibility-first lookup as the icon.
        postcode.addEventListener('blur',event=>{
            if(!enabled()||!postcode.value.trim())return;
            if(verifiedPostcode!==compact(postcode.value))lookup();
        });
        method?.addEventListener('change',refresh);
        root.querySelector('[data-find-address]').addEventListener('click',()=>lookup());
        root.querySelector('[data-more-addresses]').addEventListener('click',()=>{if(nextPage!==null)lookup(nextPage);});
        const validate=async()=>{
            if(!enabled())return true;
            if(!await area.validate())return false;
            if(!choice.value){
                if(eligiblePostcode===compact(postcode.value)&&verifiedPostcode===compact(postcode.value))await openManual();
                else await lookup();
                return false;
            }
            return form.checkValidity();
        };
        form.wcAddressPicker={validate,refresh};refresh();
        if(form.id!=='product-cart-form')form.addEventListener('submit',async event=>{
            event.preventDefault();if(await validate()&&form.reportValidity())HTMLFormElement.prototype.submit.call(form);else form.reportValidity();
        });
    });
})();
