@extends('layout')
@section('title', 'Alabanzas · El Evangelio de Cristo')
@section('description', 'Alabanzas cristianas para acompañar tu fe. Descubre sus letras, la inspiración de cada canción y sus videos en YouTube.')
@section('content')
<section class="music-intro">
    <div class="container">
        <p class="eyebrow">Un corazón que canta</p>
        <h1>Alabanzas que<br>acompañan tu fe</h1>
        <p class="lead">Canciones que nacen de la Palabra, elevan tu corazón<br class="desktop-break"> y te invitan a poner la mirada en Jesús.</p>
        <p class="music-scripture">«La palabra de Cristo more en abundancia en vosotros» <span>Colosenses 3:16</span></p>
    </div>
</section>
<section class="container music-catalog" aria-labelledby="catalog-title">
    <div class="catalog-heading"><div><p class="eyebrow">Escucha · Lee · Reflexiona</p><h2 id="catalog-title">Encuentra tu alabanza</h2></div><span class="catalog-count">{{ $total }} canciones para tu fe</span></div>
    <form action="{{ route('music') }}" method="get" class="music-search">
        <label for="music-query">Busca por título, mensaje o letra</label>
        <div class="search-field"><input type="search" id="music-query" name="q" value="{{ $query }}" placeholder="Gracia, esperanza, Mi Roca es Cristo…" maxlength="120"><button class="button" type="submit">Buscar <span aria-hidden="true">→</span></button></div>
        @error('q')<p class="form-error">Escribe una búsqueda de hasta 120 caracteres.</p>@enderror
    </form>
    @if($query !== '')<div class="search-summary"><p>{{ $songs->total() }} {{ $songs->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $query }}»</p><a class="text-link" href="{{ route('music') }}">Ver todas las alabanzas</a></div>@endif
    <div class="song-grid">
        @forelse($songs as $song)
            <article class="song-card">
                <a class="song-cover" href="{{ $song['path'] }}" tabindex="-1" aria-hidden="true">
                    @if($song['youtube_id'])<img src="{{ asset('images/sea.jpg') }}" data-consent-src="https://i.ytimg.com/vi/{{ $song['youtube_id'] }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" referrerpolicy="no-referrer">@else<img src="/images/sea.jpg" alt="" width="480" height="360" loading="lazy">@endif
                    <span class="song-badge">{{ $song['youtube_id'] ? 'Video y letra' : 'Letra y reflexión' }}</span>
                    @if($song['youtube_id'])<span class="play-symbol">▶</span>@endif
                </a>
                <div class="song-card-body"><p class="eyebrow">El Evangelio de Cristo</p><h3><a href="{{ $song['path'] }}">{{ $song['title'] }}</a></h3><p class="song-summary">{{ $song['summary'] }}</p><a class="text-link" href="{{ $song['path'] }}">{{ $song['youtube_id'] ? 'Escuchar y leer' : 'Descubrir la canción' }} <span aria-hidden="true">→</span></a></div>
            </article>
        @empty
            <div class="empty-state"><h3>No encontramos esa alabanza</h3><p>Prueba con otra palabra o descubre todas las canciones.</p><a class="text-link" href="{{ route('music') }}">Ver todas las alabanzas →</a></div>
        @endforelse
    </div>
    @if($songs->hasPages())
        <nav class="pagination" aria-label="Páginas de alabanzas">
            @if($songs->onFirstPage())<span aria-disabled="true">← Anterior</span>@else<a href="{{ $songs->previousPageUrl() }}" rel="prev">← Anterior</a>@endif
            @for($page = 1; $page <= $songs->lastPage(); $page++)<a href="{{ $songs->url($page) }}" @if($page === $songs->currentPage()) aria-current="page" @endif aria-label="Página {{ $page }}">{{ $page }}</a>@endfor
            @if($songs->hasMorePages())<a href="{{ $songs->nextPageUrl() }}" rel="next">Siguiente →</a>@else<span aria-disabled="true">Siguiente →</span>@endif
        </nav>
    @endif
</section>
@endsection
