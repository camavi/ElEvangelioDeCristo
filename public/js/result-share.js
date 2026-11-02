(() => {
 'use strict';
 const root = document.querySelector('[data-result-share]');
 if (!root) return;
 let current;
 const status = root.querySelector('[data-result-share-status]');
 function update(share) {
  current = share;
  root.hidden = !share;
  status.textContent = '';
  if (!share) return;
  root.querySelector('[data-result-facebook]').href = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(share.url)}`;
  root.querySelector('[data-result-whatsapp]').href = `https://wa.me/?text=${encodeURIComponent(`${share.text} ${share.url}`)}`;
  root.querySelector('[data-result-telegram]').href = `https://t.me/share/url?url=${encodeURIComponent(share.url)}&text=${encodeURIComponent(share.text)}`;
 }
 document.addEventListener('quiz:result-share', event => update(event.detail));
 if (root.dataset.payload) update(JSON.parse(root.dataset.payload));
 else if (root.dataset.url) update({ url: root.dataset.url, text: root.dataset.text });
 root.querySelector('[data-result-native]').addEventListener('click', async () => {
  if (!current) return;
  try {
   if (navigator.share) await navigator.share({ title: 'Mi resultado bíblico', text: current.text, url: current.url });
   else { await navigator.clipboard.writeText(`${current.text} ${current.url}`); status.textContent = 'Resultado y enlace copiados. ¡Compártelos con tus amigos!'; }
  } catch (failure) {
   if (failure.name !== 'AbortError') {
    status.replaceChildren(document.createTextNode('Puedes copiar este enlace: '));
    const link = document.createElement('a'); link.href = current.url; link.textContent = current.url; link.style.overflowWrap = 'anywhere'; status.append(link);
   }
  }
 });
})();
