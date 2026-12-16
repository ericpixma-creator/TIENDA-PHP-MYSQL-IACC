'use strict';
document.querySelectorAll('form.validated').forEach(form => {
  form.addEventListener('submit', event => {
    for (const element of form.querySelectorAll('input:not([type="hidden"]), textarea, select')) {
      if (element.required && !String(element.value).trim()) {
        element.setCustomValidity('Completa este campo.');
      } else if (element.type === 'number' && !Number.isFinite(Number(element.value))) {
        element.setCustomValidity('Ingresa un valor numérico válido.');
      } else {
        element.setCustomValidity('');
      }
      if (!element.checkValidity()) {event.preventDefault();element.reportValidity();return;}
    }
  });
  form.querySelectorAll('input,textarea,select').forEach(el =>
    el.addEventListener('input',()=>el.setCustomValidity('')));
});
