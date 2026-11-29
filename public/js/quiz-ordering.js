(() => {
 'use strict';
 window.EEDCOrdering = {
  create(container, initialOptions) {
   const options = initialOptions.map(option => ({ ...option }));
   let locked = false;
   let moving = false;
   const group = document.createElement('fieldset'); group.className = 'ordering-control';
   const legend = document.createElement('legend'); legend.textContent = 'Del primero al último';
   const note = document.createElement('p'); note.className = 'ordering-note'; note.textContent = 'Usa las flechas para ordenar los cuatro acontecimientos. Un punto si toda la secuencia es correcta.';
   const list = document.createElement('ol'); list.className = 'ordering-list'; list.setAttribute('aria-label', 'Orden de los acontecimientos');
   const input = document.createElement('input'); input.type = 'hidden'; input.name = 'answer';
   const status = document.createElement('p'); status.className = 'visually-hidden'; status.setAttribute('role', 'status');
   group.append(legend, note, list, input, status); container.append(group);
   function draw() {
    list.replaceChildren(); input.value = JSON.stringify(options.map(option => option.key));
    options.forEach((option, index) => {
     const item = document.createElement('li'); item.dataset.audioKey = option.key;
     const number = document.createElement('span'); number.className = 'ordering-number'; number.textContent = String(index + 1); number.setAttribute('aria-hidden', 'true');
     const label = document.createElement('span'); label.textContent = option.text;
     const actions = document.createElement('div'); actions.className = 'ordering-actions';
     [-1, 1].forEach(direction => {
      const button = document.createElement('button'); button.type = 'button'; button.textContent = direction === -1 ? '↑' : '↓';
      button.setAttribute('aria-label', `${direction === -1 ? 'Subir' : 'Bajar'}: ${option.text}`);
      button.disabled = locked || index + direction < 0 || index + direction >= options.length;
      button.addEventListener('click', () => {
       if (locked || moving) return;
       const next = index + direction;
       if (next < 0 || next >= options.length) return;
       const positions = new Map(options.map((entry, position) => [entry.key, list.children[position].getBoundingClientRect().top]));
       [options[index], options[next]] = [options[next], options[index]];
       draw(); status.textContent = `${option.text}. Posición ${next + 1} de ${options.length}.`;
       const buttons = Array.from(list.children[next].querySelectorAll('button'));
       (buttons.find(candidate => candidate.textContent === button.textContent && !candidate.disabled) || buttons.find(candidate => !candidate.disabled))?.focus({ preventScroll: true });
       if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || !list.children[next].animate) return;
       moving = true;
       const animations = [];
       options.forEach((entry, position) => {
        const row = list.children[position];
        const distance = positions.get(entry.key) - row.getBoundingClientRect().top;
        if (!distance) return;
        const highlighted = entry.key === option.key;
        if (highlighted) row.classList.add('ordering-moving');
        const animation = row.animate([
         { transform: `translateY(${distance}px)`, backgroundColor: highlighted ? '#f0e3c9' : '#fffdf9' },
         { transform: 'translateY(0)', backgroundColor: '#fffdf9' }
        ], { duration: 480, easing: 'cubic-bezier(.22, 1, .36, 1)' });
        animations.push(animation.finished.finally(() => row.classList.remove('ordering-moving')));
       });
       Promise.allSettled(animations).then(() => { moving = false; });
      });
      actions.append(button);
     });
     item.append(number, label, actions); list.append(item);
    });
   }
   draw();
   return { setDisabled(value) { locked = value; group.disabled = value; list.querySelectorAll('li').forEach((item, index) => { const buttons = item.querySelectorAll('button'); buttons[0].disabled = value || index === 0; buttons[1].disabled = value || index === options.length - 1; }); } };
  }
 };
})();
