@extends('auth.layout')
@section('title', 'Verifica tu correo · El Evangelio de Cristo')
@section('form')
<div class="account-mail-symbol" aria-hidden="true">✉</div><p class="eyebrow">Solo falta un paso</p><h1>Revisa tu correo</h1><p class="account-intro">Abre el enlace que enviamos a <strong>{{ auth()->user()->email }}</strong> para verificar tu dirección y entrar a tu espacio.</p>
<div class="account-note"><p>¿No lo encuentras? Mira también en spam. Los enlaces caducan a los 60 minutos; puedes solicitar uno nuevo aquí.</p></div>
<form method="post" action="{{ route('verification.send') }}" class="account-form">@csrf<button class="button account-submit" type="submit">Enviar otro enlace →</button></form>
<p class="account-help">Espera un minuto entre solicitudes.</p><form method="post" action="{{ route('logout') }}">@csrf<button class="account-text-button" type="submit">Cerrar sesión y usar otra cuenta</button></form>

@endsection
