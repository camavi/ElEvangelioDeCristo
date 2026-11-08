@extends('layout')
@section('private_page', '1')
@section('title', 'Administrar usuario · Administración')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@section('content')
<section class="container page-section activity-page">
<a class="text-link" href="{{ route('account.users') }}">← Usuarios</a><p class="eyebrow activity-eyebrow">Administración</p><h1>Administrar usuario</h1>
@include('auth.messages')
<section class="dashboard-panel"><h2>Datos de la cuenta</h2><p>Registro: {{ $user->created_at->format('d/m/Y') }} · {{ $user->hasVerifiedEmail() ? 'Correo verificado' : 'Pendiente de verificación' }}</p>
<form method="post" action="{{ route('account.users.update', $user) }}" class="account-form">@csrf @method('PATCH')
<div class="account-field"><label for="user-name">Nombre</label><input id="user-name" name="name" value="{{ old('name', $user->name) }}" maxlength="80" required></div>
<div class="account-field"><label for="user-email">Correo electrónico</label><input id="user-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" required @readonly($user->is(auth()->user())) aria-describedby="user-email-help"></div>
<p class="account-help" id="user-email-help">@if($user->is(auth()->user()))El correo del administrador está protegido.@elseSi cambias el correo, se enviará un nuevo enlace y el usuario deberá verificarlo de nuevo.@endif</p>
<button class="button" type="submit">Guardar datos →</button></form></section>
@if(!$user->hasVerifiedEmail())
<section class="dashboard-panel"><h2>Confirmación del correo</h2><p class="account-help">Configuración activa: {{ config('mail.default') }} · transporte {{ config('mail.mailers.'.config('mail.default').'.transport') }}. Los modos log y array no envían correos reales.</p><p>Envía un nuevo enlace de verificación a {{ $user->email }}.</p><p><a class="text-link" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('mail.diagnostics', now()->addMinutes(15), ['to' => $user->email]) }}">Diagnosticar el correo en este servidor →</a></p><form method="post" action="{{ route('account.users.resend', $user) }}">@csrf<button class="button button-outline" type="submit">Reenviar verificación →</button></form></section>
@endif
@if(!$user->is(auth()->user()))
<section class="dashboard-panel"><h2>Eliminar usuario</h2><p>Esta acción es definitiva. Elimina la cuenta y sus retos, favoritos y salas. Para confirmar, escribe <strong>{{ $user->email }}</strong>.</p>
<form method="post" action="{{ route('account.users.destroy', $user) }}" class="account-form">@csrf @method('DELETE')
<div class="account-field"><label for="confirmation-email">Correo del usuario que quieres eliminar</label><input id="confirmation-email" type="email" name="confirmation_email" required autocomplete="off"></div><button class="button button-outline" type="submit">Eliminar definitivamente</button></form></section>
@endif
</section>
@endsection
