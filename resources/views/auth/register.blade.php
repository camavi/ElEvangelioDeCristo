@extends('auth.layout')
@section('title', 'Crear cuenta · El Evangelio de Cristo')
@section('form')
<p class="eyebrow">Comienza tu camino</p><h1>Crea tu cuenta</h1><p class="account-intro">Un lugar para volver a la Palabra y seguir creciendo en tu fe.</p>
<form method="post" action="{{ route('register.store') }}" class="account-form">
@csrf
<div class="account-field"><label for="name">Tu nombre</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="80" required autofocus></div>
<div class="account-field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required></div>
@include('auth.password-field', ['fieldId' => 'password', 'fieldName' => 'password', 'label' => 'Contraseña', 'autocomplete' => 'new-password'])
<p class="account-help">Usa al menos 12 caracteres, con letras y números.</p>
@include('auth.password-field', ['fieldId' => 'password_confirmation', 'fieldName' => 'password_confirmation', 'label' => 'Repite la contraseña', 'autocomplete' => 'new-password'])
<button class="button account-submit" type="submit">Crear mi cuenta <span aria-hidden="true">→</span></button>
</form>
<p class="account-help">Te enviaremos un correo para verificar tu dirección.</p><p class="account-switch">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
@endsection
