<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'El Evangelio de Cristo · Hay esperanza en Jesús')</title>
<meta name="description" content="@yield('description', 'Descubre el Evangelio de Jesús, la gracia de Dios y la esperanza para tu vida. Estudios bíblicos y reflexiones en español.')">
@hasSection('canonical')<link rel="canonical" href="@yield('canonical')">@endif
@yield('social')
<meta name="theme-color" content="#112638"><link rel="icon" href="/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Libre+Caslon+Display&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/site.css') }}"><script src="{{ asset('js/site.js') }}" defer></script>
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="header"><div class="container header-inner">
<a class="brand" href="{{ route('home') }}" aria-label="El Evangelio de Cristo, inicio"><img src="/images/logo.png" width="50" height="58" alt=""><span>El Evangelio<br>de Cristo</span></a>
<button class="icon-button menu-toggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="navigation"><span></span><span></span><span></span></button>
<nav id="navigation" aria-label="Navegación principal">
@foreach(['home' => 'Inicio', 'gospel' => 'El Evangelio', 'studies' => 'Estudios', 'music' => 'Alabanzas', 'about' => 'Nosotros'] as $route => $label)
<a class="{{ request()->routeIs($route) || ($route === 'studies' && request()->routeIs('study')) || ($route === 'music' && request()->routeIs('praise')) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
@endforeach
<button class="icon-button search-toggle" aria-label="Buscar estudios" aria-controls="search-dialog">⌕</button>
</nav><a class="button header-cta" href="{{ route('gospel') }}">Comienza aquí <span aria-hidden="true">→</span></a>
</div></header>
<main id="contenido">@yield('content')</main>
<footer><div class="container footer-top"><a class="brand" href="/"><img src="/images/logo.png" width="44" height="52" alt=""><span>El Evangelio<br>de Cristo</span></a><p class="motto">Cristo, el centro.<br>Su Palabra, nuestra guía.</p><nav aria-label="Navegación del pie"><a href="/">Inicio</a><a href="/el-evangelio">El Evangelio</a><a href="/estudios">Estudios</a><a href="/alabanzas">Alabanzas</a><a href="/nosotros">Nosotros</a></nav></div><div class="container footer-bottom"><span>© {{ date('Y') }} El Evangelio de Cristo.</span><span>Con fe, esperanza y amor. <span class="language">ES · Español</span></span></div></footer>
<dialog id="search-dialog"><div class="dialog-top"><h2>Busca en la Palabra</h2><button class="icon-button close-search" aria-label="Cerrar búsqueda">×</button></div><form action="{{ route('studies') }}" method="get"><label for="site-query">¿Qué te gustaría descubrir?</label><div class="search-field"><input id="site-query" name="q" type="search" placeholder="Gracia, Jesús, Evangelio…" required maxlength="120"><button class="button" type="submit">Buscar →</button></div></form></dialog>
</body></html>