@extends('layout')
@section('private_page', '1')
@section('title', 'Mi resultado · El Evangelio de Cristo')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@section('content')
<section class="container page-section activity-page"><a class="text-link" href="{{ route('account.attempts') }}">← Mis retos</a><p class="eyebrow activity-eyebrow">{{ $levels[$attempt->difficulty] ?? $attempt->difficulty }}</p><div class="attempt-detail-heading"><div><h1>Un paso más en tu camino</h1><p class="lead">{{ $attempt->score }} de {{ $attempt->question_count }} respuestas correctas · {{ $attempt->completed_at->timezone('Europe/Rome')->format('d/m/Y · H:i T') }}</p></div><div class="attempt-detail-score">{{ $attempt->percentage() }}<span>%</span></div></div>
<div class="answer-review-list">@foreach($attempt->answers as $answer)<details class="answer-review" @if(!$answer['correct']) open @endif><summary><span class="review-marker {{ $answer['correct'] ? 'is-correct' : '' }}" aria-label="{{ $answer['correct'] ? 'Respuesta correcta' : 'Para repasar' }}">{{ $answer['correct'] ? '✓' : '↗' }}</span><span>{{ $loop->iteration }}. {{ $answer['prompt'] }}</span></summary><div><p><strong>Tu respuesta:</strong> {{ $answer['given'] }}</p><p><strong>Respuesta:</strong> {{ $answer['answer'] }}</p><p>{{ $answer['message'] }}</p><span class="dashboard-verse">{{ $answer['verses'] }}</span></div></details>@endforeach</div>
<div class="activity-next"><h2>Siempre hay algo nuevo por descubrir</h2><a class="button" href="{{ route('quiz') }}">Comenzar otro reto →</a></div>
</section>
@endsection
