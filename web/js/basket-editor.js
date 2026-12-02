(() => {
    'use strict';
    document.querySelectorAll('[data-basket-edit]').forEach(button=>{
        const dialog=document.getElementById(button.dataset.basketEdit);
        button.addEventListener('click',()=>dialog.showModal());
        dialog.querySelectorAll('[data-basket-close]').forEach(close=>close.addEventListener('click',()=>dialog.close()));
    });
})();
