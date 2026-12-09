'use strict';
const source = document.getElementById('fuente-id');
function showSource() {
  document.querySelectorAll('[data-source]').forEach(el => { el.hidden = el.dataset.source !== source?.value; });
}
source?.addEventListener('change', showSource);
showSource();
// La validación nativa orienta al usuario. PHP y MySQL vuelven a validar.
document.querySelectorAll('input[required],textarea[required]').forEach(el => {
  el.addEventListener('input', () => { el.setCustomValidity(''); el.classList.remove('is-invalid'); });
  el.addEventListener('invalid', () => {
    el.classList.add('is-invalid');
    if (!el.value.trim()) el.setCustomValidity('Completa este campo obligatorio.');
  });
});
document.querySelectorAll('select[required]').forEach(el => {
  el.addEventListener('invalid', () => el.classList.add('is-invalid'));
  el.addEventListener('change', () => el.classList.remove('is-invalid'));
});
// Día 5: botones rápidos de consulta, estado de carga y exportación PDF (sin JS inline por CSP).
document.querySelectorAll('[data-fill-question]').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = document.getElementById('pregunta-agente');
    if (input) {
      input.value = btn.dataset.fillQuestion || '';
      input.focus();
    }
  });
});
document.querySelectorAll('[data-print-report]').forEach(btn => {
  btn.addEventListener('click', () => window.print());
});
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', () => {
    const btn = form.querySelector('button[data-loading-label]');
    if (btn && btn.dataset.loadingLabel) {
      btn.textContent = btn.dataset.loadingLabel;
      btn.disabled = true;
    }
  });
});
