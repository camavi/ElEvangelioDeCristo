@extends('layout')
@section('private_page', '1')
@section('title', 'Mis favoritos · El Evangelio de Cristo')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@section('content')
<section class="container page-section activity-page"><a class="text-link" href="{{ route('dashboard') }}">← Mi espacio</a><p class="eyebrow activity-eyebrow">Para volver cuando quieras</p><h1>Mis favoritos</h1><p class="lead">La Palabra que te hace reflexionar. Las canciones que acompañan tu fe. Todo en un mismo lugar.</p>
@if(session('saved_status'))<p class="account-message account-message-success" role="status">{{ session('saved_status') }}</p>@endif
<nav class="activity-tabs" aria-label="Tipo de favoritos"><a href="{{ route('account.saved') }}" @if($type === '') aria-current="page" @endif>Todos</a><a href="{{ route('account.saved', ['type' => 'study']) }}" @if($type === 'study') aria-current="page" @endif>Estudios</a><a href="{{ route('account.saved', ['type' => 'praise']) }}" @if($type === 'praise') aria-current="page" @endif>Alabanzas</a></nav>
@include('account.partials.saved-list', ['savedItems' => $items])
@include('account.partials.pagination', ['paginator' => $items])
</section>
@endsection
