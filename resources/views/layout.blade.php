<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
@hasSection('private_page')
<title>@yield('title', 'Mi espacio · El Evangelio de Cristo')</title>
<meta name="robots" content="noindex, nofollow">
@else
@include('partials.metadata')
@endif
<meta name="theme-color" content="#112638"><link rel="icon" href="/favicon.png">
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ hash_file('sha256', public_path('css/fonts.css')) }}">
<link rel="stylesheet" href="{{ asset('css/site.css') }}"><link rel="stylesheet" href="{{ asset('css/footer.css') }}?v={{ hash_file('sha256', public_path('css/footer.css')) }}"><link rel="stylesheet" href="{{ asset('css/cookie-consent.css') }}?v={{ hash_file('sha256', public_path('css/cookie-consent.css')) }}">
<script src="{{ asset('js/cookie-consent.js') }}?v={{ hash_file('sha256', public_path('js/cookie-consent.js')) }}" defer></script><script src="{{ asset('js/site.js') }}?v={{ hash_file('sha256', public_path('js/site.js')) }}" defer></script>
@stack('styles')
@stack('scripts')
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="header"><div class="container header-inner">
<a class="brand" href="{{ route('home') }}" aria-label="El Evangelio de Cristo, inicio"><img src="/images/logo.png" width="50" height="58" alt=""><span>El Evangelio<br>de Cristo</span></a>
<button class="icon-button menu-toggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="navigation"><span></span><span></span><span></span></button>
<nav id="navigation" aria-label="Navegación principal">
@foreach(['home' => 'Inicio', 'gospel' => 'El Evangelio', 'studies' => 'Estudios', 'music' => 'Alabanzas', 'quiz' => 'Reto bíblico', 'about' => 'Nosotros'] as $route => $label)
<a class="{{ request()->routeIs($route) || ($route === 'studies' && request()->routeIs('study')) || ($route === 'music' && request()->routeIs('praise')) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
@endforeach
<a class="account-nav" href="{{ auth()->check() ? route('dashboard') : route('login') }}" aria-label="Mi espacio personal" title="Mi espacio"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/></svg><span>Mi espacio</span></a>
<button class="icon-button search-toggle" aria-label="Buscar estudios" aria-controls="search-dialog">⌕</button>
</nav><a class="button header-cta" href="{{ route('gospel') }}">Comienza aquí <span aria-hidden="true">→</span></a>
</div></header>
<main id="contenido">@yield('content')</main>
@include('partials.footer')
@include('partials.cookie-consent')
<dialog id="search-dialog"><div class="dialog-top"><h2>Busca en la Palabra</h2><button class="icon-button close-search" aria-label="Cerrar búsqueda">×</button></div><form action="{{ route('studies') }}" method="get"><label for="site-query">¿Qué te gustaría descubrir?</label><div class="search-field"><input id="site-query" name="q" type="search" placeholder="Gracia, Jesús, Evangelio…" required maxlength="120"><button class="button" type="submit">Buscar →</button></div></form></dialog>
</body></html>