@extends('auth.layout')
@section('title', 'Elegir nueva contraseña · El Evangelio de Cristo')
@section('form')
<p class="eyebrow">Un nuevo comienzo</p><h1>Elige tu nueva contraseña</h1><p class="account-intro">Usa una contraseña que solo tú conozcas y que no utilices en otros sitios.</p>
<form method="post" action="{{ route('password.update') }}" class="account-form">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div class="account-field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" maxlength="254" required></div>
@include('auth.password-field', ['fieldId' => 'password', 'fieldName' => 'password', 'label' => 'Nueva contraseña', 'autocomplete' => 'new-password'])
<p class="account-help">Al menos 12 caracteres, con letras y números.</p>
@include('auth.password-field', ['fieldId' => 'password_confirmation', 'fieldName' => 'password_confirmation', 'label' => 'Repite la nueva contraseña', 'autocomplete' => 'new-password'])
<button class="button account-submit" type="submit">Guardar nueva contraseña →</button></form>
<p class="account-switch"><a href="{{ route('password.request') }}">Solicitar otro enlace</a></p>
@endsection
