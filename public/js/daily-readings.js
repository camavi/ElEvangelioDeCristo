(() => {
 'use strict';
 const textarea = document.querySelector('#daily-reflection');
 const count = document.querySelector('[data-word-count]');
 if (!textarea || !count) return;
 const update = () => {
  const words = (textarea.value.match(/[\p{L}\p{N}]+(?:[’'-][\p{L}\p{N}]+)*/gu) || []).length;
  const paragraphs = textarea.value.trim().split(/\r?\n\s*\r?\n/).filter(Boolean).length;
  const valid = words >= 150 && words <= 220 && paragraphs >= 2 && paragraphs <= 3;
  count.textContent = `${words} palabras · ${paragraphs} párrafos${valid ? ' · Longitud adecuada' : ' · Necesita 150–220 palabras y 2 o 3 párrafos'}`;
  count.classList.toggle('daily-word-invalid', !valid);
 };
 textarea.addEventListener('input', update);
 update();
})();
