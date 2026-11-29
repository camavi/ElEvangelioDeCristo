(() => {
 'use strict';
 const root = document.querySelector('#bible-quiz');
 if (!root || !root.querySelector('[data-settings]')) return;
 const $ = selector => root.querySelector(`[data-${selector}]`);
 const settings = $('settings');
 const levels = { easy: 'Primeros pasos', medium: 'En el camino', hard: 'Raíces profundas', ultra: 'Gran desafío' };
 const types = { free: 'Escribe tu respuesta', true_false: 'Verdadero o falso', mcq: 'Elige una respuesta', ordering: 'Ordena la historia', matching: 'Relaciona las parejas', multi_select: 'Selecciona todas las respuestas correctas' };
 const available = JSON.parse(root.dataset.available);
 const challenge = settings.elements.challenge?.value;
 const practice = settings.elements.mode?.value === 'practice';
 const storageKey = `bible-quiz-token${challenge ? ':' + challenge : practice ? ':practice:' + settings.elements.difficulty.value : ''}`;
 const csrf = settings.querySelector('[name="_token"]').value;
 let token = null;
 let state = null;
 let busy = false;
 const narrator = new Audio();
 let playlist = [];
 let narrationSequence = 0;
 const clipKeys = new Map();
 function highlightClip(key) {
  root.querySelectorAll('.quiz-speaking').forEach(el => el.classList.remove('quiz-speaking'));
  if (key) root.querySelectorAll('[data-audio-key="' + CSS.escape(key) + '"]').forEach(el => el.classList.add('quiz-speaking'));
 }
 function stopNarration() {
  highlightClip(null);
  narrator.onplaying = narrator.onwaiting = narrator.onerror = null;
  narrationSequence++;
  playlist = [];
  narrator.onended = null;
  narrator.pause();
 }
 function playClips(urls) {
  stopNarration();
  playlist = urls.filter(Boolean);
  const sequence = narrationSequence;
  function next() {
   if (sequence !== narrationSequence || !playlist.length) return;
   const url = playlist.shift();
   narrator.src = url;
   narrator.onplaying = () => { if (sequence === narrationSequence) highlightClip(clipKeys.get(url)); };
   narrator.onwaiting = () => highlightClip(null);
   narrator.onerror = () => { if (sequence === narrationSequence) stopNarration(); };
   narrator.onended = () => { highlightClip(null); window.setTimeout(next, 320); };
   narrator.play().catch(() => { if (sequence === narrationSequence) stopNarration(); });
  }
  next();
 }
 function narration(question, autoplay) {
  stopNarration();
  clipKeys.clear();
  const controls = $('audio-controls');
  $('answer-controls').querySelectorAll('[data-clip-button]').forEach(button => button.remove());
  controls.replaceChildren();
  const clips = question.audio || {};
  const mode = $('audio-mode').value;
  controls.hidden = mode === 'off' || !Object.keys(clips).length || !!state.feedback;
  if (controls.hidden) return;
  const options = question.type === 'true_false' ? [{key:'true',text:'Verdadero'}, {key:'false',text:'Falso'}]
   : question.matching ? [...question.matching.left, ...question.matching.right] : question.options;
  const listen = (label, urls, row, key) => {
   const button = node('button', row ? '🔊' : label, 'quiz-subtle');
   button.setAttribute('aria-label', label);
   button.dataset.clipButton = '';
   if (key) {
    clipKeys.set(urls[0], key);
    button.dataset.audioKey = key;
    if (row) row.dataset.audioKey = key;
   }
   button.type = 'button';
   button.onclick = () => playClips(urls);
   if (row) row.after(button); else controls.append(button);
  };
  const sequence = [clips.prompt];
  if (mode === 'all') sequence.push(...options.map(option => clips[option.key]));
  if (clips.prompt) listen('Escuchar pregunta', [clips.prompt]);
  options.filter(option => clips[option.key]).forEach(option => {
   const choice = Array.from($('answer-controls').querySelectorAll('input[name="answer"]')).find(input => input.value === option.key);
   listen('Escuchar: ' + option.text, [clips[option.key]], choice?.closest('label'), option.key);
  });
  if (autoplay && clips.prompt) playClips(sequence);
 }
 $('audio-mode').addEventListener('change', () => {
  if (state?.question && !$('game').hidden) narration(state.question, true);
 });
 window.addEventListener('pagehide', stopNarration);
 let orderingControl = null;
 let matchingControl = null;
 let multipleControl = null;
 let clueCursor = 0;
 let clueQuestion = null;
 const saveToken = value => { try { value ? sessionStorage.setItem(storageKey, value) : sessionStorage.removeItem(storageKey); } catch {} };
 const error = message => { $('error').textContent = message; $('error').hidden = !message; };
 const view = name => ['setup', 'game', 'results'].forEach(panel => { $(panel).hidden = name !== panel; });
 const text = (name, value) => { $(name).textContent = value || ''; };
 function availability() {
  if (challenge) return;
  if (practice) { root.querySelector('.quiz-start').disabled = Number(settings.elements.namedItem('length').value) === 0; return; }
  const level = settings.elements.difficulty.value;
  const maximum = available[level] || 0;
  settings.querySelectorAll('[name="length"]').forEach(input => {
   input.disabled = Number(input.value) > maximum;
   input.closest('label').classList.toggle('unavailable', input.disabled);
  });
  if (settings.querySelector('[name="length"]:checked')?.disabled) {
   const first = settings.querySelector('[name="length"]:not(:disabled)');
   if (first) first.checked = true;
  }
  text('availability', maximum < 40 ? `Hay ${maximum} preguntas diferentes disponibles en este nivel. Los retos más largos se abrirán cuando haya más preguntas revisadas.` : 'Preguntas diferentes en cada partida. El orden cambia en cada nuevo reto.');
  root.querySelector('.quiz-start').disabled = maximum < 5;
 }
 settings.addEventListener('change', availability);
 availability();
 async function api(url, body) {
  const response = await fetch(url, {
   method: body === undefined ? 'GET' : 'POST', credentials: 'same-origin',
   headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
   ...(body === undefined ? {} : { body: JSON.stringify(body) })
  });
  let data;
  try { data = await response.json(); } catch { throw new Error('No pudimos conectar. Inténtalo de nuevo en unos instantes.'); }
  if (!response.ok) {
   if (response.status === 410) { saveToken(null); token = null; view('setup'); }
   if (response.status === 419) throw new Error('Tu sesión ha caducado. Recarga la página para empezar de nuevo.');
   if (response.status === 429) throw new Error('Vas muy rápido. Espera unos segundos e inténtalo otra vez.');
   throw new Error(response.status >= 500 ? 'No pudimos cargar el reto. Inténtalo de nuevo más tarde.' : (Object.values(data.errors || {}).flat()[0] || data.message || 'No pudimos continuar. Inténtalo de nuevo.'));
  }
  return data;
 }
 async function action(callback) {
  if (busy) return;
  busy = true; orderingControl?.setDisabled(true); matchingControl?.setDisabled(true); multipleControl?.setDisabled(true); root.setAttribute('aria-busy', 'true'); error('');
  root.querySelectorAll('button').forEach(button => { button.disabled = true; });
  try { await callback(); } catch (failure) { error(failure.message || 'Comprueba tu conexión e inténtalo de nuevo.'); }
  finally {
   busy = false; root.removeAttribute('aria-busy');
   root.querySelectorAll('button').forEach(button => { button.disabled = false; });
   if (state && !state.finished && !$('game').hidden) $('check').disabled = !!state.feedback;
   orderingControl?.setDisabled(!!state?.feedback);
   matchingControl?.setDisabled(!!state?.feedback);
   multipleControl?.setDisabled(!!state?.feedback);
   availability();
  }
 }
 function node(tag, value, className) {
  const element = document.createElement(tag);
  if (value !== undefined) element.textContent = value;
  if (className) element.className = className;
  return element;
 }
 function revealClues() {
  const clues = state.question.clues || [];
  const list = node('ol'); list.className = 'quiz-clue-list'; list.start = 2;
  clues.slice(0, clueCursor).forEach((clue, index) => {
   const item = node('li'); item.append(node('strong', `Pista ${index + 2}`), node('span', clue)); list.append(item);
  });
  $('hint').replaceChildren(list); $('hint').hidden = clueCursor === 0;
  $('hint-button').hidden = clueCursor >= clues.length || !!state.feedback;
  $('hint-button').setAttribute('aria-expanded', String(clueCursor > 0));
  text('hint-button', `✧ Descubrir pista ${Math.min(clues.length + 1, clueCursor + 2)} de ${clues.length + 1}`);
 }
 function render(data, focus = true) {
  state = data;
  if (data.finished) { stopNarration(); results(data); return; }
  view('game'); text('level', levels[data.difficulty]); text('index', data.index); text('total', data.total); text('score', data.score);
  const progress = Math.round((data.index - 1 + (data.feedback ? 1 : 0)) / data.total * 100);
  $('progress').style.width = `${progress}%`; root.querySelector('[role="progressbar"]').setAttribute('aria-valuenow', progress);
  text('type', ({ who_am_i: '¿Quién soy? · Descubre al personaje', who_said_it: '¿Quién lo dijo? · Reconoce la voz del relato', complete_verse: 'Completa el versículo · Elige la palabra que falta', odd_one_out: 'Encuentra el intruso · Elige el que NO pertenece al grupo', where_event: '¿Dónde ocurrió? · Elige el lugar del relato' })[data.question.format] || types[data.question.type]); text('prompt', data.question.prompt);
  const controls = $('answer-controls'); controls.replaceChildren(); orderingControl = null; matchingControl = null; multipleControl = null;
  if (data.question.type === 'multi_select') {
   multipleControl = window.EEDCMultiple.create(controls, data.question.options, data.feedback?.given_keys || []);
   multipleControl.setDisabled(!!data.feedback);
  } else if (data.question.type === 'matching') {
   matchingControl = window.EEDCMatching.create(controls, data.question.matching, data.feedback?.given_pairs || {});
   matchingControl.setDisabled(!!data.feedback);
  } else if (data.question.type === 'ordering') {
   const options = data.feedback?.given_order ? data.feedback.given_order.map(key => data.question.options.find(option => option.key === key)).filter(Boolean) : data.question.options;
   orderingControl = window.EEDCOrdering.create(controls, options); orderingControl.setDisabled(!!data.feedback);
  } else if (data.question.type === 'free') {
   const label = node('label', 'Tu respuesta'); label.htmlFor = 'quiz-free-answer'; label.className = 'free-answer-label';
   const input = node('input'); input.id = 'quiz-free-answer'; input.name = 'answer'; input.required = true; input.maxLength = 300; input.autocomplete = 'off'; input.placeholder = 'Escribe lo que recuerdas…';
   if (data.feedback) input.value = data.feedback.given;
   controls.append(label, input);
  } else {
   const options = data.question.type === 'true_false' ? [{ key: 'true', text: 'Verdadero' }, { key: 'false', text: 'Falso' }] : data.question.options;
   const group = node('fieldset'); group.className = 'answer-options';
   const legend = node('legend', 'Selecciona una respuesta'); legend.className = 'visually-hidden'; group.append(legend);
   options.forEach((option, index) => {
    const label = node('label'); label.className = 'answer-option';
    const input = node('input'); input.type = 'radio'; input.name = 'answer'; input.value = option.key; input.required = true;
    if (data.feedback && option.text === data.feedback.given) input.checked = true;
    label.append(input, node('span', String(index + 1), 'answer-number'), node('span', option.text), node('span', '✓', 'answer-tick')); group.append(label);
   }); controls.append(group);
  }
  narration(data.question, focus && !data.feedback);
  controls.querySelectorAll('input').forEach(input => { input.disabled = !!data.feedback; });
  const clueKey = `${token}:${data.question.id}`;
  if (clueQuestion !== clueKey) { clueQuestion = clueKey; clueCursor = 0; }
  $('clue-note').hidden = data.question.format !== 'who_am_i' || !!data.feedback;
  if (data.question.format === 'who_am_i') revealClues();
  else {
   $('hint').hidden = true; $('hint-button').setAttribute('aria-expanded', 'false'); text('hint', data.question.hint); $('hint-button').hidden = !data.question.hint || !!data.feedback;
   text('hint-button', '✧ Una pequeña pista');
  }
  $('check').hidden = !!data.feedback; $('feedback').hidden = !data.feedback;
  if (data.feedback) {
   const feedback = data.feedback; $('feedback').className = `answer-feedback ${feedback.correct ? 'is-correct' : 'is-incorrect'}`;
   text('feedback-heading', feedback.correct ? '¡Muy bien! Un paso más en tu camino.' : 'Una oportunidad para descubrir algo nuevo.');
   text('correct-answer', `Respuesta: ${feedback.answer}`); text('message', feedback.message); text('verses', feedback.verses);
   text('next', data.index === data.total ? 'Ver mi resultado →' : 'Siguiente pregunta →');
   if (focus) $('feedback').focus();
  } else if (focus) $('prompt').focus();
  const card = $('question-card'); card.classList.remove('question-enter'); void card.offsetWidth; card.classList.add('question-enter');
 }
 function results(data) {
  view('results'); saveToken(null);
  if (practice) text('again', 'Volver a mi espacio →');
  const sharePanel = document.querySelector('[data-result-share]');
  if (sharePanel) sharePanel.dataset.payload = JSON.stringify(data.share || null);
  document.dispatchEvent(new CustomEvent('quiz:result-share', { detail: data.share || null }));
  const percentage = Math.round(data.score / data.total * 100);
  text('result-title', percentage === 100 ? '¡Un reto lleno de descubrimientos!' : percentage >= 60 ? '¡Tu fe sigue echando raíces!' : 'Cada descubrimiento es un nuevo comienzo.');
  text('result-score', `${data.score}/${data.total}`); text('result-subtitle', `${percentage}% de aciertos · ${levels[data.difficulty]}. Sigue leyendo, preguntando y creciendo.`);
  if (data.challenge) {
   const difference = data.score - data.challenge.score;
   text('result-title', difference > 0 ? '¡Has superado el reto!' : difference === 0 ? '¡Un empate lleno de descubrimientos!' : '¡Gracias por aceptar el reto!');
   text('result-subtitle', `Tú: ${data.score}/${data.total} · ${data.challenge.name}: ${data.challenge.score}/${data.total}. Cada respuesta nos acerca a Su Palabra.`);
  }
  $('ring').style.setProperty('--result', `${percentage}%`);
  const history = $('history-note');
  history.replaceChildren();
  const challengeLink = $('challenge-link');
  challengeLink.hidden = !(data.history_saved && data.history_url);
  challengeLink.removeAttribute('href');
  if (!challengeLink.hidden) challengeLink.href = `${data.history_url}#retar-amigo`;
  if (data.history_saved && data.history_url) {
   const link = node('a', 'Ver mi resultado →'); link.href = data.history_url; link.className = 'text-link';
   history.append(node('span', 'Tu resultado se ha guardado. '), link);
  } else {
   history.textContent = 'Los resultados se guardan en los retos que empiezas con una cuenta verificada y la sesión iniciada.';
  }
  const review = $('review'); review.replaceChildren();
  data.review.forEach((answer, index) => {
   const details = node('details'); const summary = node('summary');
   summary.append(node('span', answer.correct ? '✓' : '↗', answer.correct ? 'review-correct' : 'review-discover'), node('span', `${index + 1}. ${answer.prompt}`));
   details.append(summary, node('p', `Tu respuesta: ${answer.given}`), node('p', `Respuesta: ${answer.answer}`, 'review-answer'), node('p', answer.message), node('span', answer.verses, 'verse-pill')); review.append(details);
  }); $('results').focus();
 }
 settings.addEventListener('submit', event => { event.preventDefault(); action(async () => {
  const pilot = event.submitter?.hasAttribute('data-audio-pilot');
  const values = new FormData(settings); const data = await api(root.dataset.start, { difficulty: values.get('difficulty'), length: Number(values.get('length')), ...(challenge ? { challenge } : {}), ...(pilot ? {mode:'audio-pilot'} : practice ? { mode: 'practice' } : {}) });
  token = data.token; saveToken(token); render(data);
 }); });
 $('answer-form').addEventListener('submit', event => { event.preventDefault(); stopNarration(); const values = new FormData($('answer-form')); action(async () => {
  const result = await api(`${root.dataset.base}/${token}/respuesta`, { question_id: state.question.id, answer: state.question.type === 'multi_select' ? JSON.stringify(values.getAll('answer')) : values.get('answer') });
  render(result);
  if (result.feedback?.correct && $('audio-mode').value !== 'off' && root.dataset.correctAudio) playClips([root.dataset.correctAudio]);
 }); });
 $('next').addEventListener('click', () => action(async () => { stopNarration(); render(await api(`${root.dataset.base}/${token}/siguiente`, { question_id: state.question.id })); }));
 $('hint-button').addEventListener('click', () => { if (state?.question.format === 'who_am_i') { clueCursor = Math.min(clueCursor + 1, state.question.clues.length); revealClues(); return; } $('hint').hidden = !$('hint').hidden; $('hint-button').setAttribute('aria-expanded', String(!$('hint').hidden)); });
 $('exit').addEventListener('click', () => { if (confirm('¿Quieres dejar este reto y elegir uno nuevo?')) { stopNarration(); token = null; state = null; saveToken(null); view('setup'); (settings.querySelector('[name="difficulty"]:checked') || settings.querySelector('button')).focus(); } });
 $('again').addEventListener('click', () => { if (practice) { window.location.assign(root.dataset.dashboard); return; } token = null; state = null; error(''); view('setup'); (settings.querySelector('[name="difficulty"]:checked') || settings.querySelector('button')).focus(); });
 let saved; try { saved = sessionStorage.getItem(storageKey); } catch {}
 if (saved) action(async () => { token = saved; render(await api(`${root.dataset.base}/${token}`), false); });
})();
