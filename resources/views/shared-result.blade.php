@extends('layout')
@section('title', $score.' de '.$total.' aciertos · '.$label.' · El Evangelio de Cristo')
@section('description', 'Un nuevo descubrimiento en la Palabra: '.$score.' de '.$total.' respuestas correctas en '.$label.'. ¿Te animas a jugar?')
@section('canonical', $canonical)
@push('styles')<link rel="stylesheet" href="{{ asset('css/quiz.css') }}?v={{ hash_file('sha256', public_path('css/quiz.css')) }}">@endpush
@section('content')
<section class="container quiz-workspace"><div class="quiz-results"><p class="eyebrow">Un descubrimiento para compartir</p><h1>{{ $label }}</h1><div class="results-ring" style="--result:{{ round($score / $total * 100) }}%"><div><strong>{{ $score }}/{{ $total }}</strong><span>aciertos</span></div></div><h2>¡Cada paso cuenta!</h2><p>{{ $level }} · {{ $score }} de {{ $total }} respuestas correctas.</p><p>Un resultado compartido para animarte a descubrir Su Palabra.</p><div class="results-actions"><a class="button" href="{{ route($mode === 'batalla' ? 'live.index' : 'quiz') }}">{{ $mode === 'batalla' ? 'Crear mi batalla' : 'Comenzar mi reto' }} →</a><a class="button button-outline" href="{{ route('studies') }}">Seguir aprendiendo</a></div>
@include('partials.result-share')
</div></section>
@endsection
