@extends('layout')
@section('private_page', '1')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/account.js') }}" defer></script>@endpush
@section('content')
<section class="account-shell container">
    <aside class="account-story"><p class="eyebrow">El Evangelio de Cristo</p><h2>Un espacio para<br>seguir <em>creciendo.</em></h2><p>Su Palabra nos acompaña.<br>Su gracia nos invita a comenzar.</p><div class="account-story-bottom"><span aria-hidden="true">✦</span><p>«Acercaos a Dios,<br>y él se acercará a vosotros.»<small>Santiago 4:8</small></p></div></aside>
    <div class="account-form-panel">
        @include('auth.messages')
        @yield('form')
    </div>
</section>
@endsection
