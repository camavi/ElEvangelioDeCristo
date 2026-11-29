@extends('layout')
@if($practice ?? null)
@section('private_page', '1')
@endif
@section('title', 'Preguntas bíblicas · Un reto para tu fe · El Evangelio de Cristo')
@section('description', 'Descubre cuánto conoces de la Biblia con preguntas, pistas y respuestas explicadas. Elige tu nivel y juega a tu ritmo.')
@isset($challenge)
@section('title', $challenge->challenge_name.' te reta · '.$challenge->score.' de '.$challenge->question_count.' · El Evangelio de Cristo')
@section('description', '¿Puedes superar '.$challenge->score.' de '.$challenge->question_count.' aciertos? Acepta el reto de '.$challenge->challenge_name.' con las mismas preguntas bíblicas. Sin registro.')
@endisset
@push('styles')<link rel="stylesheet" href="{{ asset('css/quiz.css') }}?v={{ hash_file('sha256', public_path('css/quiz.css')) }}">@endpush
@push('scripts')<script src="{{ asset('js/quiz-multiple.js') }}" defer></script><script src="{{ asset('js/quiz-matching.js') }}" defer></script><script src="{{ asset('js/quiz-ordering.js') }}" defer></script><script src="{{ asset('js/quiz.js') }}" defer></script>@endpush
@section('content')
<section class="quiz-hero"><div class="container"><a class="quiz-kicker" href="{{ route('studies') }}">LA PALABRA, UN DESCUBRIMIENTO CADA DÍA</a><h1>¿Cuánto conoces<br>de la <em>Biblia?</em></h1><p>Despierta tu curiosidad. Pon a prueba lo que sabes.<br class="desktop-break"> Y descubre algo nuevo de Dios en cada respuesta.</p><div class="quiz-hero-tags"><span>Sin prisas</span><span>Sin registro</span><span>Con fundamento bíblico</span><span>Personajes y pistas</span></div></div></section>
<section class="container quiz-workspace" id="bible-quiz" data-correct-audio="{{ \App\QuizAudio::clips('feedback', ['correct' => '¡Muy bien!'])['correct'] ?? '' }}" data-start="{{ route('quiz.start') }}" data-base="{{ url('/preguntas-biblicas/partidas') }}" data-dashboard="{{ route('dashboard') }}" data-available='@json($available)'>
    <aside class="quiz-home-banner live-invite-banner" aria-labelledby="live-invite-title"><div><p class="eyebrow">✦ Juega en tiempo real con tus amigos</p><h2 id="live-invite-title">Batalla Bíblica en Vivo</h2><p>Una sala, las mismas preguntas y hasta 8 participantes.<br>Invita a tus amigos y descubre quién consigue más aciertos.</p></div><a class="button" href="{{ route('live.index') }}">Crear una batalla <span aria-hidden="true">→</span></a></aside>
    <div class="quiz-alert" role="alert" data-error hidden></div>
    @if($previewDrafts)<p class="quiz-editorial">Vista previa editorial · Incluye preguntas nuevas pendientes de revisión. Estas preguntas todavía no están publicadas. <a href="{{ route('quiz.review') }}">Revisar preguntas →</a></p>@endif
    @if(!$ready)<div class="quiz-unavailable"><h2>Estamos preparando este espacio</h2><p>Muy pronto podrás descubrir la Biblia con nosotros. Mientras tanto, explora nuestros estudios.</p><a class="button" href="{{ route('studies') }}">Explorar estudios →</a></div>@else
    <label for="quiz-audio-mode">Narración <select id="quiz-audio-mode" data-audio-mode><option value="question">Leer pregunta</option><option value="all">Leer pregunta y opciones</option><option value="off">Sin voz</option></select></label>
    <div data-setup class="quiz-setup">
        <div class="quiz-section-heading"><div><p class="eyebrow">Tu próximo descubrimiento</p><h2>Un reto a tu medida</h2></div><p>Cada respuesta es una oportunidad<br>para volver a Su Palabra.</p></div>
        <form data-settings>
            @csrf
            @if($practice ?? null)
            <input type="hidden" name="mode" value="practice">
            <input type="hidden" name="difficulty" value="{{ $practice['difficulty'] }}">
            <input type="hidden" name="length" value="{{ $practice['count'] }}">
            <div class="answer-feedback"><p class="eyebrow">Volver también es avanzar</p><h2>Repasa lo que estás descubriendo</h2><p class="lead">{{ $practice['count'] }} preguntas · {{ $levels[$practice['difficulty']] }}</p><p>Vuelve a intentar tus respuestas pendientes, con las mismas preguntas y nuevas oportunidades para aprender.</p><a class="text-link" href="{{ route('dashboard') }}">Volver a mi espacio →</a></div>
            @elseif(isset($challenge))
            <input type="hidden" name="challenge" value="{{ $challenge->challenge_uuid }}">
            <input type="hidden" name="difficulty" value="{{ $challenge->difficulty }}">
            <input type="hidden" name="length" value="{{ $challenge->question_count }}">
            <div class="answer-feedback"><p class="eyebrow">Una invitación para ti</p><h2>{{ $challenge->challenge_name }} te reta</h2><p class="lead">{{ $challenge->score }} de {{ $challenge->question_count }} aciertos · {{ $levels[$challenge->difficulty] }}</p><p>Las mismas preguntas, en un orden diferente. ¿Puedes superar su resultado? Puedes participar sin cuenta.</p></div>
            @else
            <fieldset class="quiz-fieldset"><legend><span class="step-number">01</span> Elige tu camino</legend><div class="level-grid">
            @foreach($levels as $value => $label)<label class="level-card level-{{ $value }}"><input type="radio" name="difficulty" value="{{ $value }}" @checked($loop->first)><span class="level-visual" aria-hidden="true">@for($star = 0; $star <= $loop->index; $star++)<span>✦</span>@endfor</span><span class="level-difficulty">{{ ['easy' => 'Fácil', 'medium' => 'Intermedio', 'hard' => 'Difícil', 'ultra' => 'Experto'][$value] }}</span><span class="level-name">{{ $label }}</span><span class="level-caption">{{ ['easy' => 'Comienza con los grandes relatos.', 'medium' => 'Conecta historias y enseñanzas.', 'hard' => 'Explora los detalles de la Palabra.', 'ultra' => 'Atrévete a ir un poco más allá.'][$value] }}</span><span class="level-check" aria-hidden="true">✓</span></label>@endforeach
            </div></fieldset>
            <fieldset class="quiz-fieldset"><legend><span class="step-number">02</span> ¿Cuántas preguntas?</legend><div class="length-grid">@foreach($lengths as $length)<label class="length-card"><input type="radio" name="length" value="{{ $length }}" @checked($loop->first)><strong>{{ $length }}</strong><span>preguntas</span><small>{{ [5 => 'Un momento de inspiración', 10 => 'Una pausa con propósito', 20 => 'Un recorrido por la Biblia', 40 => 'El gran desafío'][$length] }}</small></label>@endforeach</div><p class="quiz-availability" data-availability></p></fieldset>
            @endif
            @if(app()->environment('local') && request()->boolean('piloto_audio'))
            <button class="button button-outline" type="submit" data-audio-pilot>Comenzar piloto de audio</button>
            @endif
            <div class="quiz-launch"><p><span aria-hidden="true">✧</span> No necesitas saberlo todo.<br><strong>Solo tener ganas de descubrir.</strong></p><button class="button quiz-start" type="submit">Comenzar mi reto <span aria-hidden="true">→</span></button></div>
        </form>
    </div>
    <div data-game class="quiz-game" hidden>
        <div class="game-top"><span class="game-level" data-level></span><button type="button" class="quiz-subtle" data-exit>Cambiar reto</button></div>
        <div class="game-stats"><p>Pregunta <strong data-index>1</strong> de <strong data-total>5</strong></p><span class="score-pill"><span aria-hidden="true">✦</span> <span data-score>0</span> aciertos</span></div>
        <div class="quiz-progress" role="progressbar" aria-label="Progreso del reto" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div data-progress></div></div>
        <div class="question-card" data-question-card><p class="eyebrow" data-type></p><h2 data-prompt tabindex="-1"></h2><div data-audio-controls hidden></div><form data-answer-form><div data-answer-controls></div><div class="question-tools"><button type="button" class="quiz-subtle" aria-expanded="false" aria-controls="question-hint" data-hint-button>✧ Una pequeña pista</button><button class="button" type="submit" data-check>Comprobar respuesta →</button></div><div class="question-hint" id="question-hint" data-hint hidden aria-live="polite"></div><p class="quiz-clue-note" data-clue-note hidden>Puedes descubrir dos pistas más. Cada respuesta correcta vale un punto, uses las pistas que uses.</p></form>
        <div class="answer-feedback" data-feedback hidden tabindex="-1"><p class="feedback-heading" data-feedback-heading></p><p data-correct-answer></p><p data-message></p><span class="verse-pill" data-verses></span><button type="button" class="button" data-next>Siguiente pregunta →</button></div></div>
        <p class="quiz-encouragement">«Lámpara es a mis pies tu palabra, y lumbrera a mi camino.» <span>Salmo 119:105</span></p>
    </div>
    <div data-results class="quiz-results" hidden tabindex="-1"><div class="results-spark" aria-hidden="true">✦</div><p class="eyebrow">Cada paso cuenta</p><h2 data-result-title>¡Sigue creciendo en Su Palabra!</h2><div class="results-ring" data-ring><div><strong data-result-score></strong><span>aciertos</span></div></div><p class="result-subtitle" data-result-subtitle></p><div class="results-actions"><button type="button" class="button" data-again>Un nuevo reto →</button><a class="button button-outline" href="{{ route('studies') }}">Seguir aprendiendo</a><a class="button button-outline" data-challenge-link hidden>Retar a un amigo ↗</a></div><p class="quiz-history-note" data-history-note role="status"></p>@include('partials.result-share')<div class="results-review"><h3>Lo que descubriste hoy</h3><p>Vuelve a estos pasajes en tu Biblia y sigue profundizando.</p><div data-review></div></div></div>
    <noscript><p class="quiz-alert">Activa JavaScript para jugar al reto bíblico. También puedes leer nuestros <a href="{{ route('studies') }}">estudios bíblicos</a>.</p></noscript>
    @endif
</section>
@endsection
