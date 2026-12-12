(() => {
 const publicNav=document.querySelector('[data-public-nav]');
 document.querySelector('[data-nav-toggle]')?.addEventListener('click',()=>publicNav?.classList.toggle('open'));
 const sidebar=document.querySelector('[data-sidebar]');
 const backdrop=document.querySelector('[data-sidebar-backdrop]');
 const open=()=>{sidebar?.classList.add('open');backdrop?.classList.add('show')};
 const close=()=>{sidebar?.classList.remove('open');backdrop?.classList.remove('show')};
 document.querySelector('[data-sidebar-open]')?.addEventListener('click',open);
 document.querySelector('[data-sidebar-close]')?.addEventListener('click',close);
 backdrop?.addEventListener('click',close);
 document.querySelectorAll('[data-password-toggle]').forEach(btn=>btn.addEventListener('click',()=>{const input=btn.parentElement?.querySelector('input');if(!input)return;input.type=input.type==='password'?'text':'password';const icon=btn.querySelector('i');if(icon)icon.className=input.type==='password'?'bi bi-eye':'bi bi-eye-slash'}));
 let deleteCallback=null;
 document.querySelectorAll('[data-confirm-delete]').forEach(btn=>btn.addEventListener('click',()=>{deleteCallback=()=>showToast('La acción estará disponible al conectar el backend en el Paso 3.');const modal=document.getElementById('confirmDeleteModal');const text=document.querySelector('[data-confirm-text]');if(text)text.textContent=btn.dataset.confirmMessage||'¿Deseas continuar?';if(window.bootstrap&&modal)bootstrap.Modal.getOrCreateInstance(modal).show();else showToast('Confirmación disponible con Bootstrap.')}));
 document.getElementById('confirmDeleteButton')?.addEventListener('click',()=>{deleteCallback?.();const modal=document.getElementById('confirmDeleteModal');if(modal&&window.bootstrap)bootstrap.Modal.getOrCreateInstance(modal).hide()});
 
 window.showToast=(message)=>{const el=document.getElementById('appToast');const body=document.getElementById('appToastMessage');if(body)body.textContent=message;if(el&&window.bootstrap)bootstrap.Toast.getOrCreateInstance(el,{delay:3500}).show();else alert(message)};
 document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();document.querySelector('[data-global-search]')?.focus()}});
})();
