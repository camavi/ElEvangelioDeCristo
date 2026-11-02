(() => {
 'use strict';
 if (typeof window.fetch !== 'function') return;
 document.querySelectorAll('[data-review-form]').forEach(form => {
  const checkbox = form.querySelector('[name="checked"][type="checkbox"]');
  const status = form.querySelector('[data-review-saving]');
  const card = form.closest('.review-question');
  let saved = checkbox.checked;
  let busy = false;
  form.querySelector('[data-review-save]').hidden = true;
  async function save(event) {
   event?.preventDefault();
   if (busy) return;
   const body = new FormData(form);
   body.set('checked', checkbox.checked ? '1' : '0');
   busy = true;
   checkbox.disabled = true;
   status.textContent = 'Guardando revisión…';
   try {
    const response = await fetch(form.action, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    const data = await response.json();
    if (!response.ok) throw new Error(response.status === 419 ? 'Tu sesión ha caducado. Recarga la página.' : Object.values(data.errors || {}).flat()[0] || data.message || 'No pudimos guardar la revisión. Inténtalo de nuevo.');
    saved = data.checked;
    checkbox.checked = saved;
    card.classList.toggle('is-checked', saved);
    card.querySelector('[data-review-badge]').textContent = saved ? '✓ Revisada' : 'Pendiente de revisión';
    card.querySelector('[data-review-audit]').textContent = data.audit;
    Object.entries(data.totals).forEach(([key, value]) => {
     const total = document.querySelector(`[data-review-total="${key}"]`);
     if (total) total.textContent = value;
    });
    status.textContent = 'Revisión guardada.';
   } catch (error) {
    checkbox.checked = saved;
    status.textContent = error instanceof TypeError ? 'Comprueba tu conexión y vuelve a intentarlo.' : error.message || 'No pudimos guardar la revisión.';
   } finally {
    checkbox.disabled = false;
    busy = false;
   }
  }
  checkbox.addEventListener('change', save);
  form.addEventListener('submit', save);
 });
})();
