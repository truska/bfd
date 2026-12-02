document.querySelectorAll('[data-password-toggle]').forEach(button=>{
 button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.passwordToggle),show=input.type==='password';input.type=show?'text':'password';button.setAttribute('aria-pressed',String(show));button.setAttribute('aria-label',show?'Hide password':'Show password');const icon=button.querySelector('i');if(icon)icon.className=show?'fas fa-eye-slash':'fas fa-eye';});
});
