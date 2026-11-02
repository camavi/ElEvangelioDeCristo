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

const videoShells = Array.from(document.querySelectorAll('[data-youtube]'));
const originalVideos = new Map(videoShells.map(shell => [shell, shell.innerHTML]));
const consentImages = Array.from(document.querySelectorAll('img[data-consent-src]')).map(image => ({ image, fallback: image.getAttribute('src') }));
let pendingVideo = null;
function mediaAllowed() { return window.EEDCCookies?.mediaAllowed() === true; }
function playVideo(shell) {
 const videoId = shell.dataset.youtube;
 if (!/^[a-zA-Z0-9_-]{11}$/.test(videoId)) return;
 const frame = document.createElement('iframe');
 frame.src = `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0`;
 frame.title = shell.dataset.title;
 frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
 frame.allowFullscreen = true; frame.referrerPolicy = 'strict-origin-when-cross-origin';
 shell.replaceChildren(frame); frame.focus();
}
videoShells.forEach(shell => shell.addEventListener('click', event => {
 if (!event.target.closest('.video-launch')) return;
 if (mediaAllowed()) playVideo(shell);
 else { pendingVideo = shell; window.EEDCCookies?.openPreferences(); }
}));
function applyMediaConsent() {
 const allowed = mediaAllowed();
 consentImages.forEach(({ image, fallback }) => { if (image.isConnected) image.src = allowed ? image.dataset.consentSrc : fallback; });
 videoShells.forEach(shell => {
  if (!allowed && shell.querySelector('iframe')) shell.innerHTML = originalVideos.get(shell);
  shell.querySelectorAll('img[data-consent-src]').forEach(image => { image.src = allowed ? image.dataset.consentSrc : '/images/sea.jpg'; });
  const caption = shell.querySelector('.video-overlay small');
  if (caption) caption.textContent = allowed ? 'Reproducir video de YouTube' : 'Activa YouTube para reproducir el video';
 });
 if (pendingVideo) { const requested = pendingVideo; pendingVideo = null; if (allowed) playVideo(requested); }
}
document.addEventListener('eedc:consent-dismissed', () => { pendingVideo = null; });
document.addEventListener('eedc:consent-change', applyMediaConsent);
applyMediaConsent();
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
