@extends('auth.layout')
@section('title', 'Iniciar sesión · El Evangelio de Cristo')
@section('form')
<p class="eyebrow">Qué bueno tenerte aquí</p><h1>Bienvenido de nuevo</h1><p class="account-intro">Tu espacio para seguir descubriendo Su Palabra.</p>
<form method="post" action="{{ route('login.store') }}" class="account-form">
@csrf
<div class="account-field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required autofocus></div>
@include('auth.password-field', ['fieldId' => 'password', 'fieldName' => 'password', 'label' => 'Contraseña', 'autocomplete' => 'current-password'])
<div class="account-form-row"><label class="account-checkbox"><input type="checkbox" name="remember" value="1"> Recordarme</label><a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></div>
<button class="button account-submit" type="submit">Entrar a mi espacio <span aria-hidden="true">→</span></button>
</form><p class="account-switch">¿Es tu primera visita? <a href="{{ route('register') }}">Crea tu cuenta</a></p>
@endsection
