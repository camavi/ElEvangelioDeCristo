@extends('layout')
@section('title', $song['title'].' · Alabanzas · El Evangelio de Cristo')
@section('description', $song['summary'])
@section('canonical', $song['original_url'])
@section('og_type', 'music.song')
@if($song['youtube_id'])
@section('og_image', 'https://i.ytimg.com/vi/'.$song['youtube_id'].'/hqdefault.jpg')
@section('og_image_alt', 'Portada de '.$song['title'])
@endif
@section('content')
<article class="container song-page">
    <a class="text-link" href="{{ route('music') }}">← Todas las alabanzas</a>
    <header class="song-header"><p class="eyebrow">Alabanzas · El Evangelio de Cristo</p><h1>{{ $song['title'] }}</h1><p class="lead">{{ $song['summary'] }}</p></header>
    @include('partials.save-resource', ['saveType' => 'praise', 'saveKey' => (string) $song['id']])
    @if($song['youtube_id'])
        <div class="video-shell" data-youtube="{{ $song['youtube_id'] }}" data-title="{{ $song['title'] }}">
            <button class="video-launch" type="button" aria-label="Reproducir {{ $song['title'] }} en YouTube"><img src="{{ asset('images/sea.jpg') }}" data-consent-src="https://i.ytimg.com/vi/{{ $song['youtube_id'] }}/hqdefault.jpg" alt="" width="480" height="360" fetchpriority="high" referrerpolicy="no-referrer"><span class="video-overlay"><span class="video-play" aria-hidden="true">▶</span><span>Escuchar alabanza</span><small>Reproducir video de YouTube</small></span></button>
        </div>
        <div class="song-actions"><a class="button button-outline" href="https://www.youtube.com/watch?v={{ $song['youtube_id'] }}" target="_blank" rel="noopener noreferrer">Ver en YouTube ↗</a><a class="text-link" href="#letra">Leer la letra ↓</a><button class="share-song text-link" type="button" data-url="{{ $song['original_url'] }}" data-title="{{ $song['title'] }}">Compartir canción ↗</button><span class="share-status" role="status"></span></div>
    @else
        <div class="song-actions"><a class="button button-outline" href="#letra">Leer la letra ↓</a><button class="share-song text-link" type="button" data-url="{{ $song['original_url'] }}" data-title="{{ $song['title'] }}">Compartir canción ↗</button><span class="share-status" role="status"></span></div>
    @endif
    <div class="song-content"><section id="letra" class="lyrics"><p class="eyebrow">Para cantar y meditar</p><h2>Letra de la canción</h2><div class="rich-text">{!! $song['lyrics_html'] !!}</div></section><aside class="song-presentation"><p class="eyebrow">El corazón de esta alabanza</p><h2>Detrás de la canción</h2><div class="rich-text">{!! $song['presentation_html'] !!}</div></aside></div>
    <div class="song-end"><h2>Sigue cantando Su amor</h2><a class="button" href="{{ route('music') }}">Descubrir más alabanzas →</a></div>
</article>
@endsection
