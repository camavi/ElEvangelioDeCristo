const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
menuButton?.addEventListener('click', () => {
 const expanded = menuButton.getAttribute('aria-expanded') === 'true';
 menuButton.setAttribute('aria-expanded', String(!expanded));
 menuButton.setAttribute('aria-label', expanded ? 'Abrir menú' : 'Cerrar menú');
 navigation.classList.toggle('is-open', !expanded);
});
document.addEventListener('keydown', event => {
 if (event.key === 'Escape' && menuButton?.getAttribute('aria-expanded') === 'true') {
  menuButton.click(); menuButton.focus();
 }
});
const dialog = document.querySelector('#search-dialog');
document.querySelector('.search-toggle')?.addEventListener('click', () => dialog.showModal());
document.querySelector('.close-search')?.addEventListener('click', () => dialog.close());
dialog?.addEventListener('click', event => { if (event.target === dialog) { const r = dialog.getBoundingClientRect(); if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close(); } });
