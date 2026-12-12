(() => {
 document.querySelectorAll('form.needs-validation').forEach(form => {
  form.addEventListener('submit', event => {
   const main = form.querySelector('[data-password-main]');
   const confirm = form.querySelector('[data-password-confirm]');
   if (main && confirm) confirm.setCustomValidity(main.value === confirm.value ? '' : 'Las contraseñas no coinciden.');
   if (!form.checkValidity()) {
    event.preventDefault();
    event.stopPropagation();
   }
   form.classList.add('was-validated');
  });
  form.querySelector('[data-password-main]')?.addEventListener('input', () => {
   const main = form.querySelector('[data-password-main]');
   const confirm = form.querySelector('[data-password-confirm]');
   if (confirm) confirm.setCustomValidity(confirm.value === main.value ? '' : 'Las contraseñas no coinciden.');
  });
 });
})();