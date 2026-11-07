(() => {
 'use strict';
 const root = document.querySelector('#live-quiz');
 if (!root) return;
 const $ = name => root.querySelector(`[data-live-${name}]`);
 const csrf = root.querySelector('[name="_token"]').value;
 let orderingControl = null;
 let matchingControl = null;
 let multipleControl = null;
 let noticeKey, state, roundKey, clueKey, offset = 0, busy = false, timer, stopped = false, failures = 0, polling = false, actionVersion = 0;
 const labels = { waiting: 'Esperando amigos', countdown: '¡Preparados!', question: 'Pregunta en curso', review: 'Descubrimos la respuesta', finished: 'Batalla terminada', expired: 'Sala cerrada' };
 const text = (name, value) => { $(name).textContent = value; };
 const node = (tag, value) => { const element = document.createElement(tag); if (value !== undefined) element.textContent = value; return element; };
 const error = value => { text('error', value); $('error').hidden = !value; };
 async function api(path, body) {
  const response = await fetch(`${root.dataset.base}/${path}`, { method: body === undefined ? 'GET' : 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, ...(body === undefined ? {} : { body: JSON.stringify(body) }), signal: AbortSignal.timeout(12000) });
  if (response.status === 404 || response.status === 419 || response.status === 401) { stopped = true; throw new Error('La sala o tu sesión ya no está disponible. Recarga la página.'); }
  const data = await response.json();
  if (!response.ok) throw new Error(response.status >= 500 ? 'No pudimos conectar con la sala. Volveremos a intentarlo.' : Object.values(data.errors || {}).flat()[0] || data.message || 'Espera un momento e inténtalo de nuevo.');
  return data;
 }
 function render(data) {
  const sharePanel = document.querySelector('[data-result-share]');
  if (sharePanel) sharePanel.dataset.payload = JSON.stringify(data.share || null);
  document.dispatchEvent(new CustomEvent('quiz:result-share', { detail: data.share || null }));
  state = data; offset = data.server_time * 1000 - Date.now();
  text('phase', labels[data.status]); text('count', `${data.players.length}/${data.capacity}`);
  text('rules', `${data.difficulty} · ${data.total} preguntas · ${data.seconds} s por pregunta`);
  const ranking = $('players'); ranking.replaceChildren();
  data.players.forEach((player, index) => { const item = node('li'); if (player.you) item.className = 'is-you'; item.append(node('span', `${index + 1}. ${player.name}${player.host ? ' · anfitrión' : ''}${player.you ? ' · tú' : ''}`), node('strong', `${player.score} pts`)); ranking.append(item); });
  const waiting = data.status === 'waiting';
  const playing = ['question', 'review'].includes(data.status) && data.joined;
  $('lobby').hidden = playing || ['finished', 'expired'].includes(data.status);
  $('game').hidden = !playing;
  $('finished').hidden = !['finished', 'expired'].includes(data.status);
  $('join').hidden = !waiting || data.joined || data.players.length >= data.capacity;
  $('invite').hidden = !waiting || !data.joined;
  $('start').hidden = !waiting || !data.host;
  $('start').disabled = busy || data.players.length < 2;
  text('description', data.status === 'countdown' ? 'La batalla está a punto de comenzar…' : !data.joined && !waiting ? 'La batalla ya ha empezado. No se admiten nuevas entradas.' : `Esta sala admite hasta ${data.capacity} personas. Comparte el enlace antes de que termine la espera.`);
  text('status', waiting ? data.host ? (data.players.length >= 2 ? 'Ya puedes iniciar. La sala cierra al terminar la cuenta atrás.' : 'Esperando al menos un amigo para iniciar.') : data.joined ? 'Tu lugar está reservado. El anfitrión iniciará el reto.' : data.players.length >= data.capacity ? 'La sala está completa.' : 'Entra con un nombre para participar.' : '');
  if (playing) {
   const key = `${data.index}:${data.question.id}`;
   if (roundKey !== key) {
    roundKey = key; text('prompt', data.question.prompt); text('progress', `Pregunta ${data.index + 1} de ${data.total}${({ who_said_it: ' · ¿Quién lo dijo?', complete_verse: ' · Completa el versículo', matching: ' · Relaciona las parejas', odd_one_out: ' · Encuentra el intruso', where_event: ' · ¿Dónde ocurrió?', multi_select: ' · Selección múltiple' })[data.question.format] || ''}`);
    const controls = $('controls'); controls.replaceChildren(node('legend', 'Tu respuesta'));
    orderingControl = null; matchingControl = null; multipleControl = null;
    if (data.question.type === 'multi_select') multipleControl = window.EEDCMultiple.create(controls, data.question.options, data.answered ? data.feedback?.given_keys || [] : []);
    else if (data.question.type === 'matching') matchingControl = window.EEDCMatching.create(controls, data.question.matching, data.answered ? data.feedback?.given_pairs || {} : {});
    else if (data.question.type === 'ordering') orderingControl = window.EEDCOrdering.create(controls, data.question.options);
    else if (data.question.type === 'free') { const input = node('input'); input.name = 'answer'; input.required = true; input.maxLength = 300; input.autocomplete = 'off'; input.setAttribute('aria-label', 'Tu respuesta'); controls.append(input); }
    else {
     const options = data.question.type === 'true_false' ? [{ key: 'true', text: 'Verdadero' }, { key: 'false', text: 'Falso' }] : data.question.options;
     options.forEach(option => { const label = node('label'); const input = node('input'); input.type = 'radio'; input.name = 'answer'; input.value = option.key; input.required = true; label.append(input, node('span', option.text)); controls.append(label); });
    }
    $('prompt').focus();
   }
   const isWho = data.question.format === 'who_am_i';
   $('clues').hidden = !isWho;
   if (isWho) {
    const nextClueKey = `${key}:${JSON.stringify(data.question.clues)}`;
    if (clueKey !== nextClueKey) {
     clueKey = nextClueKey;
     const list = node('ol'); list.className = 'quiz-clue-list'; list.start = 2;
     data.question.clues.forEach((clue, index) => { const item = node('li'); item.append(node('strong', `Pista ${index + 2}`), node('span', clue)); list.append(item); });
     $('clues').replaceChildren(node('p', `¿Quién soy? · ${data.question.clues.length + 1} de 3 pistas. Las pistas se revelan para todos al mismo tiempo.`), list);
    }
   }
   const locked = data.answered || data.status !== 'question';
   orderingControl?.setDisabled(locked || busy);
   matchingControl?.setDisabled(locked || busy);
   if (data.feedback && data.answered && data.question.type === 'multi_select') multipleControl?.setSelected(data.feedback.given_keys || []);
   multipleControl?.setDisabled(locked || busy);
   $('controls').disabled = locked; $('submit').disabled = locked || busy;
   text('answer-status', data.answered ? 'Respuesta recibida. Espera a que cierre la pregunta.' : data.status === 'review' ? 'El tiempo ha terminado.' : 'Tu primera respuesta será definitiva.');
   $('feedback').hidden = !data.feedback;
   if (data.feedback) { const f = data.feedback; const feedback = $('feedback'); feedback.replaceChildren(node('strong', f.correct ? '¡Muy bien!' : 'Una oportunidad para descubrir algo nuevo.'), node('p', `Tu respuesta: ${f.given}`), node('p', `Respuesta: ${f.answer}`), node('p', f.message), node('span', f.verses)); }
  }
  const notice = $('result-notice');
  const result = playing ? data.feedback : null;
  const nextNoticeKey = result ? `${data.index}:${data.question.id}:${result.correct}:${result.given}` : null;
  notice.hidden = !result;
  root.classList.toggle('has-result-notice', !!result);
  if (nextNoticeKey !== noticeKey) {
   noticeKey = nextNoticeKey;
   notice.replaceChildren();
   if (result) {
    notice.dataset.result = result.correct ? 'correct' : 'incorrect';
    notice.append(node('strong', result.correct ? '✓ ¡Respuesta correcta!' : result.given === 'Sin respuesta' ? 'Se acabó el tiempo · Sin respuesta' : '↗ Respuesta incorrecta · Sigue aprendiendo'));
    notice.append(node('span', `Respuesta correcta: ${result.answer}`));
   }
  }
  $('review').hidden = !data.review;
  if (data.review) {
   const missed = data.review.filter(answer => !answer.correct).length;
   text('review-summary', missed ? `${missed} preguntas para repasar. Empieza por las respuestas incorrectas o sin responder y vuelve a los pasajes indicados.` : '¡Todas correctas! Vuelve a estos pasajes para seguir profundizando.');
   const review = $('review-items'); review.replaceChildren();
   data.review.forEach((answer, index) => {
    const details = node('details'); details.open = !answer.correct;
    const summary = node('summary');
    const result = node('span', answer.correct ? '✓ Correcta' : answer.given === 'Sin respuesta' ? '↗ Sin respuesta' : '↗ Para repasar');
    result.className = answer.correct ? 'review-correct' : 'review-discover';
    summary.append(result, node('span', `${index + 1}. ${answer.prompt}`));
    const expected = node('p', `Respuesta correcta: ${answer.answer}`); expected.className = 'review-answer';
    const verses = node('span', answer.verses); verses.className = 'verse-pill';
    details.append(summary, node('p', `Tu respuesta: ${answer.given}`), expected, node('p', answer.message), verses);
    review.append(details);
   });
  }
  if (data.status === 'expired') text('summary', 'La sala ha cerrado porque no se inició en los cinco minutos de espera. Puedes crear otra e invitar de nuevo.');
  if (data.status === 'finished') { const mine = data.players.find(player => player.you); const best = data.players[0]?.score; const winners = data.players.filter(player => player.score === best).map(player => player.name).join(', '); text('summary', `${mine ? `Tu resultado: ${mine.score} de ${data.total}. ` : ''}Mayor puntuación: ${winners} · ${best} aciertos. ¡Cada paso cuenta!`); }
  if (['finished', 'expired'].includes(data.status)) stopped = true;
  clock();
 }
 function clock() {
  if (!state) return;
  const seconds = Math.max(0, Math.ceil((state.deadline * 1000 - Date.now() - offset) / 1000));
  text('clock', ['finished', 'expired'].includes(state.status) ? '—' : `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`);
  if (state.status === 'question' && seconds === 0) { $('submit').disabled = true; $('controls').disabled = true; }
 }
 async function poll() {
  if (stopped || polling) return;
  clearTimeout(timer);
  if (!busy && !document.hidden) {
   polling = true;
   const version = actionVersion;
   try { const data = await api('estado'); if (version === actionVersion) { render(data); failures = 0; error(''); } }
   catch (failure) { failures++; error(failure.message || 'Conexión interrumpida. Intentando reconectar…'); }
   finally { polling = false; }
  }
  if (!stopped) timer = setTimeout(poll, Math.min(15000, 2000 * Math.max(1, failures)));
 }
 async function action(path, body) {
  if (busy) return;
  busy = true; orderingControl?.setDisabled(true); matchingControl?.setDisabled(true); multipleControl?.setDisabled(true); actionVersion++; error(''); $('start').disabled = true; $('submit').disabled = true; $('join').querySelector('button').disabled = true;
  try { render(await api(path, body)); }
  catch (failure) { error(failure.message || 'No pudimos enviar tu respuesta. Comprueba tu conexión.'); }
  finally { busy = false; orderingControl?.setDisabled(!!state?.answered || state?.status !== 'question'); matchingControl?.setDisabled(!!state?.answered || state?.status !== 'question'); multipleControl?.setDisabled(!!state?.answered || state?.status !== 'question'); $('join').querySelector('button').disabled = false; if (state) { $('start').disabled = state.players.length < 2; $('submit').disabled = state.answered || state.status !== 'question'; clock(); } }
 }
 $('join').addEventListener('submit', event => { event.preventDefault(); action('entrar', { name: new FormData(event.currentTarget).get('name') }); });
 $('start').addEventListener('click', () => action('iniciar', {}));
 $('answer').addEventListener('submit', event => { event.preventDefault(); if (!state || state.status !== 'question') return; action('respuesta', { index: state.index, question_id: state.question.id, answer: state.question.type === 'multi_select' ? JSON.stringify(new FormData(event.currentTarget).getAll('answer')) : new FormData(event.currentTarget).get('answer') }); });
 $('copy').addEventListener('click', async () => { try { await navigator.clipboard.writeText(root.dataset.base); text('copy-status', '¡Enlace copiado!'); } catch { root.querySelector('#live-link').select(); text('copy-status', 'Selecciona y copia el enlace para invitar.'); } });
 document.addEventListener('visibilitychange', () => { if (!document.hidden && !stopped) { clearTimeout(timer); timer = setTimeout(poll, 0); } });
 setInterval(clock, 250); poll();
})();
