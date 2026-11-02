@extends('layout')
@section('private_page', '1')
@section('title', 'Mi resultado · El Evangelio de Cristo')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/challenge.js') }}" defer></script>@endpush
@section('content')
<section class="container page-section activity-page"><a class="text-link" href="{{ route('account.attempts') }}">← Mis retos</a><p class="eyebrow activity-eyebrow">{{ $levels[$attempt->difficulty] ?? $attempt->difficulty }}</p><div class="attempt-detail-heading"><div><h1>Un paso más en tu camino</h1><p class="lead">{{ $attempt->score }} de {{ $attempt->question_count }} respuestas correctas · {{ $attempt->completed_at->timezone('Europe/Rome')->format('d/m/Y · H:i T') }}</p></div><div class="attempt-detail-score">{{ $attempt->percentage() }}<span>%</span></div></div>
@if($attempt->challenge_opponent)<p class="account-message account-message-success">{{ $attempt->score > $attempt->challenge_opponent['score'] ? '¡Has superado el reto!' : ($attempt->score === $attempt->challenge_opponent['score'] ? '¡Habéis empatado!' : '¡Gracias por aceptar el reto!') }} Tú: {{ $attempt->score }}/{{ $attempt->question_count }} · {{ $attempt->challenge_opponent['name'] }}: {{ $attempt->challenge_opponent['score'] }}/{{ $attempt->question_count }}.</p>@endif
@include('partials.result-share')
<section id="retar-amigo" class="activity-next challenge-panel" aria-labelledby="challenge-heading"><p class="eyebrow">Comparte el descubrimiento</p><h2 id="challenge-heading">Reta a un amigo</h2>
@include('auth.messages')
@if($attempt->question_snapshot)
<p>Tu amigo jugará con las mismas preguntas en otro orden. Solo se publicarán el nombre que elijas y tu puntuación, sin tu correo ni tus respuestas.</p>
<form class="account-form" method="post" action="{{ route('account.challenge', $attempt->id) }}">@csrf<div class="account-field"><label for="challenge-name">Nombre público</label><input id="challenge-name" name="name" maxlength="60" required value="{{ old('name', $attempt->challenge_name ?? auth()->user()->name) }}"></div><button class="button" type="submit">{{ $attempt->challenge_uuid ? 'Actualizar nombre público' : 'Crear enlace de reto' }} →</button></form>
@if($attempt->challenge_uuid)
@php($challengeUrl = route('quiz.challenge', $attempt->challenge_uuid))
@php($challengeText = $attempt->challenge_name.' logró '.$attempt->score.' de '.$attempt->question_count.' aciertos. ¿Puedes superar este reto bíblico?')
<div class="results-actions"><a class="button" href="https://wa.me/?text={{ rawurlencode($challengeText.' '.$challengeUrl) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a><a class="button button-outline" href="https://t.me/share/url?url={{ rawurlencode($challengeUrl) }}&text={{ rawurlencode($challengeText) }}" target="_blank" rel="noopener noreferrer">Telegram</a><button class="button button-outline" type="button" data-share-challenge data-url="{{ $challengeUrl }}" data-text="{{ $challengeText }}">Compartir / copiar enlace</button></div><p><a class="text-link" href="{{ $challengeUrl }}">Ver invitación →</a></p><p data-share-status role="status"></p>
@endif
@else<p>Completa un nuevo reto para crear una invitación con las mismas preguntas.</p>@endif
</section>
<div class="answer-review-list">@foreach($attempt->answers as $answer)<details class="answer-review" @if(!$answer['correct']) open @endif><summary><span class="review-marker {{ $answer['correct'] ? 'is-correct' : '' }}" aria-label="{{ $answer['correct'] ? 'Respuesta correcta' : 'Para repasar' }}">{{ $answer['correct'] ? '✓' : '↗' }}</span><span>{{ $loop->iteration }}. {{ $answer['prompt'] }}</span></summary><div><p><strong>Tu respuesta:</strong> {{ $answer['given'] }}</p><p><strong>Respuesta:</strong> {{ $answer['answer'] }}</p><p>{{ $answer['message'] }}</p><span class="dashboard-verse">{{ $answer['verses'] }}</span></div></details>@endforeach</div>
<div class="activity-next"><h2>Siempre hay algo nuevo por descubrir</h2><a class="button" href="{{ route('quiz') }}">Comenzar otro reto →</a></div>
</section>
@endsection
