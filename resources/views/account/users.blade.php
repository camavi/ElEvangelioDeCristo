@extends('layout')
@section('private_page', '1')
@section('title', 'Usuarios · Administración')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}">@endpush
@section('content')
<section class="container page-section activity-page">
<a class="text-link" href="{{ route('dashboard') }}">← Mi espacio</a><p class="eyebrow activity-eyebrow">Administración</p><h1>Usuarios</h1>
@include('auth.messages')
<form method="get" action="{{ route('account.users') }}" class="account-form dashboard-panel">
<div class="account-field"><label for="user-search">Buscar por nombre o correo</label><input id="user-search" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}" type="search"></div>
<div class="account-field"><label for="user-status">Estado del correo</label><select id="user-status" name="status"><option value="">Todos</option><option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Verificado</option><option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pendiente de verificación</option></select></div>
<button class="button" type="submit">Buscar usuarios</button><a class="text-link" href="{{ route('account.users') }}">Limpiar filtros</a>
</form>
<p>{{ $users->total() }} usuarios encontrados.</p>
@forelse($users as $user)
<article class="dashboard-panel"><h2>{{ $user->name }}</h2><p style="overflow-wrap:anywhere">{{ $user->email }}</p><p>{{ $user->hasVerifiedEmail() ? '✓ Correo verificado' : 'Pendiente de verificación' }} · Registro: {{ $user->created_at->format('d/m/Y') }}</p><a class="button button-outline" href="{{ route('account.users.edit', $user) }}">Administrar usuario →</a></article>
@empty<p>No hay usuarios con estos filtros.</p>@endforelse
@include('account.partials.pagination', ['paginator' => $users])
</section>
@endsection
