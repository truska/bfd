(() => {
    'use strict';
    // Shared by the product Buy form and the basket/checkout delivery address.
    window.WcPostcodeChecker = class {
        constructor(input, status, enabled, country = () => 'GB') {
            Object.assign(this, {input,status,enabled,country,revision:0});
            input.addEventListener('input', () => this.refresh());
            input.addEventListener('blur', () => {if(this.enabled() && input.value.trim()) this.validate();});
        }
        show(message, valid = null) {
            this.status.textContent = message;
            this.status.classList.toggle('text-success',valid === true);
            this.status.classList.toggle('text-danger',valid === false);
        }
        refresh() {
            clearTimeout(this.timer);this.request?.abort();this.revision++;
            this.validated = null;this.input.setCustomValidity('');this.show('');
            if(this.enabled() && this.input.value.trim()) this.timer = setTimeout(() => this.validate(),300);
        }
        // Reuse a successful approved-area check from the address dialog.
        useValidatedPostcode(value) {
            clearTimeout(this.timer);this.request?.abort();this.revision++;
            this.input.value=value;this.validated=value.replace(/\s+/g,'').toUpperCase();
            this.input.setCustomValidity('');this.show('Delivery is available to this postcode.',true);
        }
        async validate() {
            clearTimeout(this.timer);
            if(!this.enabled()) {this.input.setCustomValidity('');return true;}
            const compact=this.input.value.replace(/\s+/g,'').toUpperCase();
            if(this.validated === compact) return true;
            this.request?.abort();const revision=++this.revision;
            if(this.country() !== 'GB') {
                const message='Choose a separate delivery address in our local UK postcode area.';
                this.input.setCustomValidity(message);this.show(message,false);return false;
            }
            if(!/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/.test(compact)) {
                const message='Please enter a complete delivery postcode.';
                this.input.setCustomValidity(message);this.show(message,false);return false;
            }
            this.request=new AbortController();this.show('Checking delivery availability…');
            try {
                const response=await fetch('/includes/ajaxpostcodecheck.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({postcode:compact}),signal:this.request.signal,credentials:'same-origin'});
                const result=await response.json();
                if(revision !== this.revision || !this.enabled()) return false;
                if(response.status !== 422 && !response.ok) throw new Error('Postcode service unavailable');
                this.input.setCustomValidity(result.valid?'':result.message);
                this.show(result.message,result.valid);
                if(!result.valid)window.wcBasketActivity?.('validation_failed','postcode_outside_area');
                if(result.valid) {this.input.value=result.postcode;this.validated=compact;this.input.dispatchEvent(new CustomEvent('postcode:valid'));}
                return Boolean(result.valid);
            } catch(error) {
                if(error.name === 'AbortError' || revision !== this.revision) return false;
                window.wcBasketActivity?.('validation_failed','postcode_service_failed');
                // The server still validates every delivery postcode when the form is submitted.
                this.input.setCustomValidity('');this.show('We’ll verify this postcode when you continue.');return true;
            }
        }
    };
})();
