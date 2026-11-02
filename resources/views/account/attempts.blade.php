@extends('layout')
@section('private_page', '1')
@section('title', 'Mis retos bíblicos · El Evangelio de Cristo')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@section('content')
<section class="container page-section activity-page"><a class="text-link" href="{{ route('dashboard') }}">← Mi espacio</a><p class="eyebrow activity-eyebrow">Paso a paso en la Palabra</p><h1>Mis retos bíblicos</h1><p class="lead">Cada pregunta es una oportunidad para aprender. Vuelve a tus respuestas y sigue profundizando.</p>
<form action="{{ route('account.attempts') }}" method="get" class="activity-filter"><label for="level-filter">Nivel</label><select id="level-filter" name="difficulty"><option value="">Todos los niveles</option>@foreach($levels as $key => $label)<option value="{{ $key }}" @selected($difficulty === $key)>{{ $label }}</option>@endforeach</select><button class="button" type="submit">Filtrar →</button></form>
@include('account.partials.attempt-list', ['attempts' => $attempts])
@include('account.partials.pagination', ['paginator' => $attempts])
</section>
@endsection
