<footer class="site-footer">
    <div class="container footer-invitation"><div><p class="eyebrow">Una buena noticia para cada día</p><h2>Cristo, el centro.<br>Su Palabra, nuestra guía.</h2></div><a class="button footer-button" href="{{ route('gospel') }}">Descubre el Evangelio <span aria-hidden="true">→</span></a></div>
    <div class="container footer-grid">
        <div class="footer-identity"><a class="brand" href="{{ route('home') }}" aria-label="El Evangelio de Cristo, inicio"><img src="{{ asset('images/logo.png') }}" width="56" height="66" alt=""><span>El Evangelio<br>de Cristo</span></a><p>Un espacio para conocer a Jesús, profundizar en la Biblia y compartir esperanza.</p><span class="footer-language">ES <span aria-hidden="true">·</span> Español</span></div>
        <nav aria-label="Explorar el sitio"><h3>Descubre</h3><a href="{{ route('home') }}">Inicio</a><a href="{{ route('gospel') }}">El Evangelio</a><a href="{{ route('studies') }}">Estudios bíblicos</a><a href="{{ route('music') }}">Alabanzas</a></nav>
        <nav aria-label="Aprender y compartir"><h3>Crece y comparte</h3>@if($dailyAvailable ?? false)<a href="{{ route('daily') }}">Una Palabra para Hoy</a>@endif<a href="{{ route('quiz') }}">Reto bíblico</a><a href="{{ route('live.index') }}">Batalla Bíblica en Vivo</a><a href="{{ route('dashboard') }}">Mi espacio</a><a href="{{ route('about') }}">Nosotros</a></nav>
    </div>
    <div class="container footer-legal"><p>© {{ date('Y') }} El Evangelio de Cristo.<span>Con fe, esperanza y amor.</span></p><div><a href="{{ route('cookies') }}">Información de cookies</a><button type="button" data-cookie-settings>Preferencias de cookies</button></div></div>
</footer>
