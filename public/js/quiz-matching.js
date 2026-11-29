(() => {
 'use strict';
 let instance = 0;
 window.EEDCMatching = {
  create(container, columns, initialPairs = {}) {
   instance++;
   const group = document.createElement('fieldset'); group.className = 'matching-control';
   const legend = document.createElement('legend'); legend.textContent = 'Elige una alternativa para cada elemento';
   const note = document.createElement('p'); note.className = 'matching-note'; note.textContent = 'Cada alternativa se usa una sola vez. Un punto si las cuatro parejas son correctas.';
   const rows = document.createElement('div'); rows.className = 'matching-rows';
   const input = document.createElement('input'); input.type = 'hidden'; input.name = 'answer';
   const selects = [];
   columns.left.forEach(left => {
    const row = document.createElement('div'); row.className = 'matching-row'; row.dataset.audioKey = left.key;
    const label = document.createElement('label'); label.htmlFor = `matching-${instance}-${left.key}`; label.textContent = left.text;
    const select = document.createElement('select'); select.id = label.htmlFor; select.name = `pair_${left.key}`; select.required = true; select.dataset.left = left.key;
    const placeholder = document.createElement('option'); placeholder.value = ''; placeholder.textContent = 'Elige una pareja…'; select.append(placeholder);
    columns.right.forEach(right => { const option = document.createElement('option'); option.value = right.key; option.textContent = right.text; select.append(option); });
    select.value = initialPairs[left.key] || ''; select.addEventListener('change', update);
    row.append(label, select); rows.append(row); selects.push(select);
   });
   function update() {
    const pairs = Object.fromEntries(selects.filter(select => select.value).map(select => [select.dataset.left, select.value]));
    input.value = JSON.stringify(pairs);
    const used = new Set(Object.values(pairs));
    selects.forEach(select => Array.from(select.options).forEach(option => { option.disabled = !!option.value && used.has(option.value) && option.value !== select.value; }));
   }
   group.append(legend, note, rows, input); container.append(group); update();
   return { setDisabled(value) { group.disabled = value; } };
  }
 };
})();
