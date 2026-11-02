@extends('auth.layout')
@section('title', 'Recuperar contraseña · El Evangelio de Cristo')
@section('form')
<p class="eyebrow">Siempre puedes volver</p><h1>Recupera tu acceso</h1><p class="account-intro">Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una nueva contraseña.</p>
<form method="post" action="{{ route('password.email') }}" class="account-form">@csrf
<div class="account-field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required autofocus></div>
<button class="button account-submit" type="submit">Enviar enlace de recuperación →</button></form>
<p class="account-switch"><a href="{{ route('login') }}">← Volver a iniciar sesión</a></p>
@endsection
