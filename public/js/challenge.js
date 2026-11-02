(() => {
 'use strict';
 const button = document.querySelector('[data-share-challenge]');
 if (!button) return;
 const status = document.querySelector('[data-share-status]');
 button.addEventListener('click', async () => {
  try {
   if (navigator.share) {
    await navigator.share({ title: 'Un reto bíblico para ti', text: button.dataset.text, url: button.dataset.url });
   } else {
    await navigator.clipboard.writeText(button.dataset.url);
    status.textContent = 'Enlace copiado. ¡Invita a tu amigo!';
   }
  } catch (error) {
   if (error.name !== 'AbortError') status.textContent = 'Puedes copiar el enlace desde «Ver invitación» o compartirlo por WhatsApp o Telegram.';
  }
 });
})();
