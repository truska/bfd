(() => {
'use strict';
const root=document.querySelector('[data-product-editor]');if(!root)return;
if(window.tinymce)tinymce.init({
 selector:'textarea[data-richtext]',license_key:'gpl',base_url:'/assets/vendor/tinymce/8.11.0',suffix:'.min',
 height:360,menubar:false,promotion:false,branding:false,plugins:'lists link code',
 toolbar:'undo redo | blocks | bold italic | bullist numlist | link | removeformat code',
 block_formats:'Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4',
 valid_elements:'p,br,strong/b,em/i,ul,ol,li,h2,h3,h4,blockquote,a[href]',
 content_style:'body { font-family:Arial,sans-serif; font-size:15px; line-height:1.5; }',
 setup:editor=>{editor.on('change input undo redo',()=>editor.save());}
});
const form=root.querySelector('[data-product-main-form]');
form?.addEventListener('submit',event=>{
 window.tinymce?.triggerSave();
 const editor=window.tinymce?.get('field-text');
 if(editor&&!editor.getContent({format:'text'}).trim()){
  event.preventDefault();window.bootstrap?.Tab.getOrCreateInstance(root.querySelector('#product-tab-main')).show();editor.focus();editor.notificationManager.open({text:'Please enter a product description.',type:'warning'});return;
 }
 if(!form.checkValidity()){event.preventDefault();const invalid=[...form.elements].find(field=>field.willValidate&&!field.checkValidity());const panel=invalid?.closest('[role=tabpanel]');const tab=panel?root.querySelector('[data-bs-target="#'+panel.id+'"]'):root.querySelector('#product-tab-main');if(tab)window.bootstrap?.Tab.getOrCreateInstance(tab).show();form.reportValidity();}
});
const upload=root.querySelector('[data-product-upload]');
if(upload){
 const input=upload.querySelector('input[type=file]'),zone=upload.querySelector('[data-upload-dropzone]'),previews=upload.querySelector('[data-upload-previews]');let selected=[];
 const render=()=>{
  const transfer=new DataTransfer();selected.forEach(file=>transfer.items.add(file));input.files=transfer.files;
  let message='';if(selected.length>10)message='Choose up to 10 images per upload.';else if(selected.reduce((sum,file)=>sum+file.size,0)>20*1024*1024)message='Choose up to 20 MB of images per upload.';
  input.setCustomValidity(message);previews.replaceChildren();
  selected.forEach((file,index)=>{const col=document.createElement('div');col.className='col-sm-6';const row=document.createElement('div');row.className='d-flex align-items-center gap-2 border rounded p-2';
   if(['image/jpeg','image/png','image/webp','image/gif','image/avif'].includes(file.type)){const img=document.createElement('img');img.alt='';img.className='product-upload-preview';row.append(img);const reader=new FileReader();reader.onload=()=>img.src=reader.result;reader.readAsDataURL(file);}
   const label=document.createElement('span');label.className='small flex-grow-1 text-break';label.textContent=file.name+' ('+(file.size/1024/1024).toFixed(1)+' MB)';const remove=document.createElement('button');remove.type='button';remove.className='btn btn-sm btn-outline-secondary';remove.textContent='Remove';remove.setAttribute('aria-label','Remove '+file.name);remove.addEventListener('click',()=>{selected.splice(index,1);render();});row.append(label,remove);col.append(row);previews.append(col);
  });if(message)input.reportValidity();
 };
 const add=files=>{const combined=new Map(selected.map(file=>[file.name+'|'+file.size+'|'+file.lastModified,file]));[...files].forEach(file=>combined.set(file.name+'|'+file.size+'|'+file.lastModified,file));selected=[...combined.values()];render();};
 input.addEventListener('change',()=>add(input.files));zone.addEventListener('click',()=>input.click());zone.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();input.click();}});
 ['dragenter','dragover'].forEach(name=>zone.addEventListener(name,event=>{event.preventDefault();zone.classList.add('is-dragging');}));zone.addEventListener('dragleave',()=>zone.classList.remove('is-dragging'));zone.addEventListener('drop',event=>{event.preventDefault();zone.classList.remove('is-dragging');add(event.dataTransfer.files);});
}
})();
