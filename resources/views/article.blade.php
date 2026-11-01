@extends('layout')
@section('title', $study['title'].' · El Evangelio de Cristo')
@section('description', $study['description'])
@section('og_type', 'article')
@section('og_image', asset('images/'.$study['image']))
@section('og_image_alt', $study['title'])
@section('content')<article class="article container page-section"><a class="text-link" href="/estudios">← Todos los estudios</a><header class="article-header"><p class="eyebrow">{{ $study['category'] }}</p><h1>{{ $study['title'] }}</h1><p class="lead">{{ $study['description'] }}</p></header><img class="article-image" src="/images/{{ $study['image'] }}" alt="" width="1200" height="600"><div class="article-body"><p class="eyebrow">Para leer en tu Biblia · {{ $study['reference'] }}</p>@foreach($study['paragraphs'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach<aside class="reflection"><h2>Un momento para reflexionar</h2><p>¿Qué te enseña este pasaje sobre Dios? Dedica unos minutos a leerlo en tu Biblia y hablar con Él en oración.</p></aside><a class="button" href="/estudios">Seguir explorando la Biblia →</a></div></article>@endsection