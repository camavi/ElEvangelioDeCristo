@extends('layout')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/home-games.css') }}?v={{ hash_file('sha256', public_path('css/home-games.css')) }}">
@endpush
@section('content')
<section class="hero"><div class="container hero-inner"><div class="hero-copy"><p class="eyebrow">Buenas noticias para tu vida</p><h1>Hay esperanza.<br>Hay perdón.<br>Hay vida en <em>Cristo.</em></h1><p class="hero-intro">Descubre el Evangelio de Jesús y la gracia de Dios para tu vida.</p><div class="hero-actions"><a class="button" href="/el-evangelio">Conoce el Evangelio <span>→</span></a><a class="button button-outline" href="/estudios">Explora la Biblia <span>→</span></a></div></div></div></section>
<section class="pathways" aria-label="Encuentra tu camino"><div class="container pathways-inner">
<a href="/el-evangelio"><svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="13" r="8"/><path d="M7 44v-5a17 17 0 0 1 34 0v5Z"/></svg><div><h2>Quiero conocer a Jesús</h2><p>Da el primer paso hacia una nueva vida.</p></div><span>→</span></a>
<a href="/estudios"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 10C17 5 9 5 3 7v32c7-2 14-2 21 3 7-5 14-5 21-3V7c-7-2-14-2-21 3Zm0 0v32M7 11v23c5-1 10 0 14 2m20-25v23c-5-1-10 0-14 2"/></svg><div><h2>Quiero estudiar la Biblia</h2><p>Profundiza en la Palabra de Dios.</p></div><span>→</span></a>
<a href="/estudios/la-salvacion-por-gracia"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M11 45 35 5M24 25C7 26 4 17 6 11c12 1 17 5 18 14Zm5-9C24 5 32 2 40 2c0 9-3 14-11 14ZM17 36C4 38 2 31 3 25c8-1 13 3 14 11Zm4-7c0-10 10-11 18-9-2 8-8 12-18 9Z"/></svg><div><h2>Necesito esperanza</h2><p>Encuentra paz en medio de la vida.</p></div><span>→</span></a>
</div></section>
@if($dailyReading ?? null)
<section class="container daily section"><p class="eyebrow">Una Palabra para Hoy</p><h2>{{ $dailyReading->title }}</h2><div class="verse"><span class="quote-mark" aria-hidden="true">“</span><div><blockquote>{{ $dailyReading->verse_text }}</blockquote><p class="verse-reference">{{ $dailyReading->reference }}</p><a class="text-link" href="{{ route('daily') }}">Leer la reflexión de hoy <span>→</span></a></div><img class="branch" src="/images/ramo_512.png" alt="" width="512" height="341" loading="lazy" aria-hidden="true"></div></section>
@else
<section class="container daily section"><p class="eyebrow">Versículo de hoy</p><h2>Un momento con Su Palabra</h2><div class="verse"><span class="quote-mark" aria-hidden="true">“</span><div><blockquote>Porque por gracia sois salvos por medio de la fe;<br class="desktop-break"> y esto no de vosotros, pues es don de Dios.</blockquote><p class="verse-reference">Efesios 2:8</p><a class="text-link" href="/estudios/la-salvacion-por-gracia">Leer reflexión <span>→</span></a></div><img class="branch" src="/images/ramo_512.png" alt="" width="512" height="341" loading="lazy" aria-hidden="true"></div></section>
@endif
<section class="container home-games section" aria-labelledby="home-games-title">
    <div class="home-games-heading"><div><p class="eyebrow">Aprende. Comparte. Sigue creciendo.</p><h2 id="home-games-title">Pon a prueba lo que sabes.<br><em>Descubre algo nuevo.</em></h2></div><p>Cada pregunta, una oportunidad para volver a Su Palabra. Elige tu manera de jugar.</p></div>
    <div class="home-games-grid">
        <article class="home-game home-game-solo" aria-labelledby="home-game-solo-title">
            <div class="home-game-top"><span class="home-game-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M16 8c-4-3-9-3-13-2v21c4-1 9-1 13 2 4-3 9-3 13-2V6c-4-1-9-1-13 2Zm0 0v21M7 11c2-.2 4 .1 6 1m-6 5c2-.2 4 .1 6 1m6-6c2-.9 4-1.2 6-1m-6 7c2-.9 4-1.2 6-1"/></svg></span><span class="home-game-label">A tu ritmo</span></div>
            <p class="home-game-kicker">Un momento para descubrir</p><h3 id="home-game-solo-title">Reto bíblico</h3><p class="home-game-description">Pon a prueba lo que sabes, encuentra pistas y descubre la explicación detrás de cada respuesta.</p>
            <ul class="home-game-details" aria-label="Características del reto"><li>5, 10, 20 o 40 preguntas</li><li>Cuatro niveles para elegir</li></ul>
            <a class="button" href="{{ route('quiz') }}">Comenzar mi reto <span aria-hidden="true">→</span></a><p class="home-game-note">No necesitas saberlo todo. Solo tener ganas de aprender.</p>
        </article>
        <article class="home-game home-game-live" aria-labelledby="home-game-live-title">
            <div class="home-game-top"><span class="home-game-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><circle cx="12" cy="10" r="5"/><path d="M3 28v-3a9 9 0 0 1 18 0v3M23 5a5 5 0 0 1 0 10m1 4a8 8 0 0 1 5 7v2"/></svg></span><span class="home-game-label"><span class="home-game-live-dot" aria-hidden="true"></span> Juntos, en vivo</span></div>
            <p class="home-game-kicker">La Palabra nos reúne</p><h3 id="home-game-live-title">Batalla Bíblica<br> en Vivo</h3><p class="home-game-description">Crea una sala, invita a tus amigos y comparte la emoción de responder al mismo tiempo.</p>
            <ul class="home-game-details" aria-label="Características de la batalla"><li>Hasta 8 personas</li><li>Preguntas sincronizadas</li></ul>
            <a class="button" href="{{ route('live.index') }}">Jugar con amigos <span aria-hidden="true">→</span></a><p class="home-game-note">Una misma pregunta. Muchas ganas de compartir.</p>
        </article>
    </div>
</section>
<section class="container section studies-section"><div class="section-heading"><h2>Profundiza en la Palabra</h2><a class="text-link" href="/estudios">Ver todos los estudios <span>→</span></a></div>@include('partials.cards')</section>

<section class="music-banner"><div class="container music-inner"><div><h2>Alabanzas que acompañan tu fe</h2><p>Canciones que elevan tu corazón y te acercan a Dios<br class="desktop-break"> en cada momento.</p><a class="button" href="/alabanzas">Descubrir alabanzas <span>→</span></a></div><a class="music-preview" href="{{ route('praise', ['id' => 14, 'slug' => 'mi-roca-es-cristo']) }}"><img src="{{ asset('images/sea.jpg') }}" data-consent-src="https://i.ytimg.com/vi/5DTpcdKVXCg/hqdefault.jpg" alt="" width="120" height="120" loading="lazy" referrerpolicy="no-referrer"><div><span class="eyebrow">Alabanza destacada</span><h3>Mi Roca es Cristo</h3><p>Un canto de fe, esperanza y salvación.</p><span class="text-link">Escuchar y leer →</span></div></a></div></section>
@endsection