@extends('layout')
@section('title', 'Batalla Bíblica en Vivo · El Evangelio de Cristo')
@section('description', 'Descubre la Biblia con tus amigos. Una sala, las mismas preguntas y una aventura compartida para hasta ocho personas.')
@push('styles')<link rel="stylesheet" href="{{ asset('css/quiz.css') }}?v={{ hash_file('sha256', public_path('css/quiz.css')) }}"><link rel="stylesheet" href="{{ asset('css/live-quiz.css') }}?v={{ hash_file('sha256', public_path('css/live-quiz.css')) }}">@endpush
@push('scripts')<script src="{{ asset('js/quiz-multiple.js') }}" defer></script><script src="{{ asset('js/quiz-matching.js') }}" defer></script><script src="{{ asset('js/quiz-ordering.js') }}" defer></script><script src="{{ asset('js/live-quiz.js') }}?v={{ hash_file('sha256', public_path('js/live-quiz.js')) }}" defer></script>@endpush
@section('content')
<section class="quiz-hero live-hero"><div class="container"><p class="eyebrow">Juntos en Su Palabra</p><h1>Batalla Bíblica<br><em>en Vivo</em></h1><p>Comparte preguntas, descubre respuestas y crece con tus amigos.</p><div class="quiz-hero-tags"><span>Hasta 8 personas</span><span>Preguntas sincronizadas</span><span>Una experiencia compartida</span></div></div></section>
<section class="container live-workspace" @if($room) id="live-quiz" data-base="{{ route('live.show', $room->code) }}" @endif>
@if(!$room)
<div class="live-card"><p class="eyebrow">Prepara el encuentro</p><h2>Crea tu sala</h2><p>Comparte el enlace e inicia cuando haya al menos dos personas, incluyéndote. La sala cierra a los cinco minutos si no se inicia.</p>
@include('auth.messages')
@auth
@if(auth()->user()->hasVerifiedEmail())
@if($activeRoom)<p class="account-message"><a class="button" href="{{ route('live.show', $activeRoom->code) }}">Volver a mi sala activa →</a></p>@else
<form class="live-create" method="post" action="{{ route('live.create') }}">@csrf
<label>Tu nombre en la sala<input name="name" required maxlength="40" value="{{ old('name', mb_substr(auth()->user()->name, 0, 40)) }}"></label>
<label>Dificultad<select name="difficulty">@foreach($levels as $value => $label)<option value="{{ $value }}" @selected(old('difficulty') === $value)>{{ $label }}</option>@endforeach</select></label>
<label>Preguntas<select name="length">@foreach($lengths as $length)<option @selected((int)old('length',5)===$length)>{{ $length }}</option>@endforeach</select></label>
<label>Máximo de personas, incluyéndote<select name="capacity">@foreach(range(2,8) as $capacity)<option @selected((int)old('capacity',8)===$capacity)>{{ $capacity }}</option>@endforeach</select></label>
<label>Tiempo por pregunta<select name="seconds">@foreach([15,30,45,60,120,180,240,300] as $seconds)<option value="{{ $seconds }}" @selected((int)old('seconds',30)===$seconds)>{{ $seconds > 60 ? ($seconds / 60).' minutos' : $seconds.' segundos' }}</option>@endforeach</select></label>
<input type="hidden" name="types" value="">
<fieldset class="live-question-types"><legend>Tipos de preguntas</legend>
@foreach(\App\BibleQuiz::QUESTION_TYPES as $type => $label)
<label><input type="checkbox" name="types[]" value="{{ $type }}" @checked(in_array($type, (array) old('types', array_keys(\App\BibleQuiz::QUESTION_TYPES)), true))>{{ $label }}</label>
@endforeach
</fieldset>
<p>Un punto por respuesta correcta. Después de cada pregunta habrá diez segundos para descubrir la respuesta. Tu nombre y puntuación serán visibles para quienes tengan el enlace. Los resultados de la batalla se muestran en esta sala y no se suman al historial individual.</p><button class="button" type="submit">Crear sala e invitar →</button></form>
@endif
@else<p><a class="button" href="{{ route('verification.notice') }}">Verificar mi correo →</a></p>@endif
@else<p><a class="button" href="{{ route('login') }}">Acceder para crear una sala →</a></p><p>Los invitados pueden participar sin cuenta.</p>@endauth
</div>
@else
@csrf
<div class="quiz-alert" role="alert" data-live-error hidden></div>
<div class="live-top"><span class="live-badge">EN VIVO · <span data-live-phase>Conectando…</span></span><strong data-live-clock role="timer" aria-label="Tiempo restante">—</strong></div>
<div class="live-grid"><div class="live-card">
<div data-live-lobby><p class="eyebrow">La Palabra nos reúne</p><h2>Tu lugar en la batalla</h2><p data-live-description>Cargando la sala…</p>
<form data-live-join hidden><label for="live-name">Tu nombre en la sala</label><input id="live-name" name="name" maxlength="40" required autocomplete="nickname"><p>Tu nombre y puntuación serán visibles para los participantes. Tu lugar se conserva en este navegador.</p><button class="button" type="submit">Entrar en la sala →</button></form>
<div data-live-invite hidden><label for="live-link">Invita con este enlace</label><input id="live-link" readonly value="{{ route('live.show', $room->code) }}"><div class="live-actions"><button class="button button-outline" type="button" data-live-copy>Copiar enlace</button><a class="button button-outline" href="https://wa.me/?text={{ rawurlencode('¡Te invito a una Batalla Bíblica en Vivo! '.route('live.show', $room->code)) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a><a class="button button-outline" href="https://t.me/share/url?url={{ rawurlencode(route('live.show', $room->code)) }}&text={{ rawurlencode('¡Te invito a una Batalla Bíblica en Vivo!') }}" target="_blank" rel="noopener noreferrer">Telegram</a></div><p data-live-copy-status role="status"></p></div>
<button class="button" type="button" data-live-start hidden>Iniciar batalla →</button><p data-live-status role="status"></p></div>
<div data-live-game hidden><p class="eyebrow" data-live-progress></p><h2 data-live-prompt tabindex="-1"></h2><div data-live-clues hidden aria-live="polite"></div><form data-live-answer><fieldset data-live-controls><legend>Tu respuesta</legend></fieldset><button class="button" type="submit" data-live-submit>Enviar respuesta →</button></form><p data-live-answer-status role="status"></p><div class="answer-feedback" data-live-feedback hidden></div></div>
<div data-live-finished hidden><p class="eyebrow">Cada descubrimiento cuenta</p><h2>¡Gracias por compartir este camino!</h2><p data-live-summary></p><a class="button" href="{{ route('live.index') }}">Volver a las salas →</a><p>Vuelve a estos pasajes y sigue creciendo en Su Palabra.</p><section class="results-review" data-live-review hidden aria-label="Tu repaso de la batalla"><h3>Tu batalla, pregunta a pregunta</h3><p>Revisa tus respuestas y descubre qué puedes seguir aprendiendo. Este repaso es solo para ti.</p><p data-live-review-summary></p><div data-live-review-items></div></section>@include('partials.result-share')</div>
</div><aside class="live-card live-ranking"><p class="eyebrow">Juntos en este camino</p><h2>La sala <span data-live-count></span></h2><p data-live-rules></p><ol data-live-players aria-label="Clasificación"></ol><p>La puntuación se actualiza al cerrar cada pregunta. Si pierdes la conexión, vuelve a esta página en el mismo navegador.</p></aside></div>
<div class="live-result-notice" data-live-result-notice role="status" aria-live="polite" aria-atomic="true" hidden></div>
<noscript>Activa JavaScript para participar en la sala en vivo.</noscript>
@endif
</section>
@endsection
