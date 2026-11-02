(() => {
 'use strict';
 window.EEDCMultiple = {
  create(container, options, selectedKeys = []) {
   const group = document.createElement('fieldset'); group.className = 'answer-options multi-select-group';
   const legend = document.createElement('legend'); legend.textContent = 'Selecciona todas las respuestas correctas';
   const note = document.createElement('p'); note.className = 'multi-select-note'; note.textContent = 'Hay más de una respuesta válida. Un punto solo si marcas todas las correctas, sin añadir otras.';
   const count = document.createElement('p'); count.className = 'multi-select-count'; count.setAttribute('role', 'status');
   const inputs = [];
   group.append(legend, note);
   options.forEach(option => {
    const label = document.createElement('label'); label.className = 'answer-option';
    const input = document.createElement('input'); input.type = 'checkbox'; input.name = 'answer'; input.value = option.key; input.checked = selectedKeys.includes(option.key);
    const marker = document.createElement('span'); marker.className = 'multi-checkbox'; marker.textContent = '✓'; marker.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span'); text.textContent = option.text;
    input.addEventListener('change', update); label.append(input, marker, text); group.append(label); inputs.push(input);
   });
   function update() {
    const selected = inputs.filter(input => input.checked).length;
    inputs[0]?.setCustomValidity(selected ? '' : 'Selecciona al menos una respuesta.');
    count.textContent = `${selected} ${selected === 1 ? 'opción seleccionada' : 'opciones seleccionadas'}`;
   }
   group.append(count); container.append(group); update();
   return {
    setDisabled(value) { group.disabled = value; },
    setSelected(keys) { inputs.forEach(input => { input.checked = keys.includes(input.value); }); update(); }
   };
  }
 };
})();
