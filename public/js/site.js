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

document.querySelectorAll('.video-launch').forEach(button => {
 button.addEventListener('click', () => {
  const shell = button.closest('[data-youtube]');
  const videoId = shell.dataset.youtube;
  if (!/^[a-zA-Z0-9_-]{11}$/.test(videoId)) return;
  const frame = document.createElement('iframe');
  frame.src = `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0`;
  frame.title = shell.dataset.title;
  frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
  frame.allowFullscreen = true;
  frame.referrerPolicy = 'strict-origin-when-cross-origin';
  shell.replaceChildren(frame);
  frame.focus();
 });
});
document.querySelectorAll('.share-song').forEach(button => {
 button.addEventListener('click', async () => {
  const status = button.parentElement.querySelector('.share-status');
  try {
   if (navigator.share) {
    await navigator.share({ title: button.dataset.title, url: button.dataset.url });
   } else if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(button.dataset.url);
    status.textContent = 'Enlace copiado.';
   } else {
    status.textContent = button.dataset.url;
   }
  } catch (error) {
   if (error.name !== 'AbortError') status.textContent = `Comparte este enlace: ${button.dataset.url}`;
  }
 });
});
