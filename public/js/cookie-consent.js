((root) => {
 'use strict';
 const NAME = 'eedc_cookie_preferences';
 const VERSION = 1;
 function decode(value, now = Date.now()) {
  try {
   const data = JSON.parse(decodeURIComponent(value));
   if (data.v !== VERSION || typeof data.media !== 'boolean' || !Number.isSafeInteger(data.savedAt) || !Number.isSafeInteger(data.expiresAt) || data.savedAt > now + 300000 || data.expiresAt <= now || data.expiresAt <= data.savedAt || data.expiresAt - data.savedAt > 190 * 86400000) return null;
   return data;
  } catch { return null; }
 }
 function createStore({ readCookie, writeCookie, now = () => Date.now(), secure = false }) {
  let memory = null;
  let memoryOnly = false;
  function cookieText() { try { return readCookie() || ''; } catch { return ''; } }
  function read() {
   const current = now();
   const raw = cookieText().split(';').map(item => item.trim()).find(item => item.startsWith(`${NAME}=`));
   const cookie = raw ? decode(raw.slice(NAME.length + 1), current) : null;
   const local = memory && memory.expiresAt > current ? memory : null;
   return local && (!cookie || local.savedAt >= cookie.savedAt) ? local : cookie;
  }
  return {
   read,
   mediaAllowed: () => read()?.media === true,
   save(media) {
    const savedAt = now(); const expiry = new Date(savedAt); expiry.setMonth(expiry.getMonth() + 6);
    const data = { v: VERSION, media: media === true, savedAt, expiresAt: expiry.getTime() };
    memory = data;
    try { writeCookie(`${NAME}=${encodeURIComponent(JSON.stringify(data))}; Path=/; Max-Age=${Math.ceil((data.expiresAt - savedAt) / 1000)}; Expires=${expiry.toUTCString()}; SameSite=Lax${secure ? '; Secure' : ''}`); } catch {}
    const raw = cookieText().split(';').map(item => item.trim()).find(item => item.startsWith(`${NAME}=`));
    const stored = raw && decode(raw.slice(NAME.length + 1), savedAt);
    const persisted = !!stored && stored.savedAt === data.savedAt && stored.media === data.media;
    memoryOnly = !persisted;
    return { data, persisted };
   },
   refresh() { if (!memoryOnly) memory = null; return read(); }
  };
 }
 if (typeof module !== 'undefined' && module.exports) module.exports = { NAME, VERSION, decode, createStore };
 if (typeof document === 'undefined') return;
 const store = createStore({ readCookie: () => document.cookie, writeCookie: value => { document.cookie = value; }, secure: location.protocol === 'https:' });
 const banner = document.querySelector('[data-cookie-banner]');
 const dialog = document.querySelector('#cookie-preferences');
 const form = document.querySelector('[data-cookie-form]');
 const announcement = document.querySelector('[data-cookie-status]');
 let lastFocus = null;
 let channel;
 try { if ('BroadcastChannel' in root) channel = new BroadcastChannel('eedc-cookie-preferences'); } catch {}
 function notify() { document.dispatchEvent(new CustomEvent('eedc:consent-change', { detail: { media: store.mediaAllowed() } })); }
 function openPreferences() {
  if (!dialog || !form) return;
  lastFocus = document.activeElement;
  form.elements.media.checked = store.mediaAllowed();
  if (!dialog.open) dialog.showModal();
 }
 function closePreferences(dismissed = true) { dialog?.close(); if (lastFocus?.isConnected) lastFocus.focus(); if (dismissed) document.dispatchEvent(new CustomEvent('eedc:consent-dismissed')); }
 function save(media) {
  const result = store.save(media);
  if (banner) banner.hidden = true;
  closePreferences(false);
  if (announcement) announcement.textContent = result.persisted ? 'Preferencias guardadas. Puedes cambiarlas desde el pie de página.' : 'Preferencias aplicadas durante esta visita. El navegador no permite guardarlas.';
  notify(); channel?.postMessage('updated');
 }
 root.EEDCCookies = { mediaAllowed: store.mediaAllowed, openPreferences };
 document.querySelectorAll('[data-cookie-settings]').forEach(button => button.addEventListener('click', openPreferences));
 document.querySelectorAll('[data-cookie-reject]').forEach(button => button.addEventListener('click', () => save(false)));
 document.querySelectorAll('[data-cookie-accept]').forEach(button => button.addEventListener('click', () => save(true)));
 document.querySelector('[data-cookie-close]')?.addEventListener('click', closePreferences);
 form?.addEventListener('submit', event => { event.preventDefault(); save(form.elements.media.checked); });
 dialog?.addEventListener('cancel', () => { document.dispatchEvent(new CustomEvent('eedc:consent-dismissed')); setTimeout(() => lastFocus?.focus(), 0); });
 function sync() { store.refresh(); if (banner) banner.hidden = !!store.read(); if (form && !dialog?.open) form.elements.media.checked = store.mediaAllowed(); notify(); }
 channel?.addEventListener('message', sync);
 root.addEventListener('focus', sync);
 if (banner) banner.hidden = !!store.read();
})(typeof globalThis !== 'undefined' ? globalThis : window);
