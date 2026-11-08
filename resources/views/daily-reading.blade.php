@extends('layout')
@if($privatePreview)
@section('private_page', '1')
@endif
@section('title', $reading->title.' · Una Palabra para Hoy')
@section('description', $reading->takeaway)
@push('styles')<link rel="stylesheet" href="{{ asset('css/daily-readings.css') }}?v={{ hash_file('sha256', public_path('css/daily-readings.css')) }}">@endpush
@section('content')
@if($privatePreview)
<aside class="daily-preview-bar"><div class="container"><div><span class="daily-private-dot" aria-hidden="true"></span><strong>Vista previa privada</strong><span>Solo para ti · {{ \App\Models\DailyReading::STATUSES[$reading->status] }}</span></div><a href="{{ route('account.daily.edit', $reading) }}">Revisar esta lectura ↗</a></div></aside>
@endif
<section class="daily-hero"><div class="container daily-hero-inner"><div><p class="eyebrow">UN MOMENTO PARA LO QUE IMPORTA</p><h1>Una Palabra<br>para <em>Hoy.</em></h1><p>Detén el ruido. Escucha Su voz.<br>Un pequeño encuentro que puede acompañar todo tu día.</p></div><div class="daily-date-card"><svg viewBox="0 0 90 90" fill="none" aria-hidden="true"><circle cx="45" cy="45" r="19"/><path d="M45 5v11m0 58v11M5 45h11m58 0h11M17 17l8 8m40 40 8 8M17 73l8-8m40-40 8-8"/></svg><time datetime="{{ $date->format('Y-m-d') }}"><strong>{{ $date->day }}</strong><span>{{ $months[$date->month] }} · {{ $date->year }}</span></time><span class="daily-read-time">2 minutos para tu corazón</span></div></div></section>
<section class="container daily-reading-shell">
@if($privatePreview)
<form method="get" action="{{ route('daily') }}" class="daily-date-picker"><div><label for="daily-preview-date">Prueba otra fecha</label><p>El día cambia según Europe/Rome. La apertura al público se controla desde el calendario.</p></div><div><input id="daily-preview-date" name="date" type="date" value="{{ $date->format('Y-m-d') }}" required><button class="button" type="submit">Ver lectura →</button></div><a class="text-link" href="{{ route('account.daily') }}">Calendario editorial ↗</a></form>
@endif
@if($isLeapDay)<p class="daily-gentle-note">Un día más para volver a la Palabra. El 29 de febrero retomamos la lectura del día 28; el resto del calendario conserva sus fechas.</p>@endif
@if($isFallback)<p class="daily-gentle-note">Hoy te acompaña una lectura de nuestra selección de reserva.</p>@endif
<div class="daily-reading-layout"><article class="daily-article"><header><p class="eyebrow">{{ $reading->theme }}</p><h2>{{ $reading->title }}</h2><p class="daily-article-intro">Una verdad para escuchar. Un paso para vivirla.</p></header>
<section class="daily-scripture" aria-labelledby="daily-scripture-title"><p class="daily-step" id="daily-scripture-title"><span>01</span> Escucha la Palabra</p><blockquote>{{ $reading->verse_text }}</blockquote><div class="daily-scripture-source"><strong>{{ $reading->reference }}</strong><span>{{ $reading->translation }}</span></div><img src="{{ asset('images/ramo_512.png') }}" alt="" class="daily-scripture-branch" aria-hidden="true" width="512" height="341"></section>
@if($reading->audioFile())
<section class="daily-audio" aria-labelledby="daily-audio-title"><div><p class="eyebrow">La Palabra también te acompaña al escuchar</p><h3 id="daily-audio-title">Escuchar la reflexión</h3><p>Con una voz generada por inteligencia artificial y revisada antes de publicarse.</p></div><audio controls preload="none" src="{{ route('daily.audio', ['day' => $reading->month_day]) }}">Tu navegador no admite la reproducción de audio.</audio></section>
@endif
<section class="daily-reflection" aria-labelledby="daily-reflection-title"><p class="daily-step" id="daily-reflection-title"><span>02</span> Deja que eche raíces</p>@foreach($reading->paragraphs() as $paragraph)<p>{{ $paragraph }}</p>@endforeach</section>
<div class="daily-closing"><span aria-hidden="true">✦</span><p>Cristo, el centro.<br><strong>Su Palabra, nuestra guía.</strong></p></div></article>
<aside class="daily-companion"><div class="daily-takeaway"><span class="daily-leaf" aria-hidden="true">✦</span><p class="eyebrow">03 · Llévalo contigo</p><h3>Un pequeño paso.<br>Un nuevo comienzo.</h3><p>{{ $reading->takeaway }}</p><span class="daily-card-line" aria-hidden="true"></span><small>No hace falta hacerlo todo hoy.<br>Da el siguiente paso con Él.</small></div><div class="daily-companion-note"><p>Un espacio para volver a lo esencial, cada día.</p><a class="text-link" href="{{ route('gospel') }}">Conoce el Evangelio →</a></div></aside></div>
@if($privatePreview)<nav class="daily-preview-navigation" aria-label="Probar el cambio de día"><a class="button button-outline" href="{{ route('daily', ['date' => $date->subDay()->format('Y-m-d')]) }}">← Día anterior</a><a class="button button-outline" href="{{ route('daily', ['date' => $date->addDay()->format('Y-m-d')]) }}">Día siguiente →</a></nav>@else<div class="daily-return"><a class="text-link" href="{{ route('home') }}">← Volver al inicio</a><p>Mañana, una nueva lectura para seguir caminando.</p></div>@endif
</section>
@endsection
