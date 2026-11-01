@extends('layout')
@section('title', 'Nosotros · El Evangelio de Cristo')
@section('description', 'Un espacio para acercarte a Jesús, conocer su Evangelio y encontrar esperanza en la Palabra de Dios.')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/about.css') }}">
@endpush
@section('content')
<section class="container page-section about">
    <p class="eyebrow">Cristo, el centro</p>
    <h1>Su Palabra,<br>nuestra guía.</h1>
    <p class="lead">El Evangelio de Cristo es un espacio para acercarte a Jesús, conocer su Evangelio y encontrar esperanza en la Palabra de Dios.</p>
    <div class="article-body">
        <h2>Lo que encontrarás aquí</h2>
        <p>Compartimos estudios bíblicos y reflexiones que invitan a leer la Biblia, conocer la gracia de Dios y vivir la fe cada día.</p>
        <h2>Una invitación para ti</h2>
        <p>No importa dónde estés en tu camino de fe. Te invitamos a explorar, hacer preguntas y descubrir el mensaje de Jesús, paso a paso.</p>
        <a class="button" href="{{ route('gospel') }}">Conoce el Evangelio →</a>
    </div>

    <div class="about-expansion">
        <section class="about-purpose" aria-labelledby="purpose-title">
            <div class="about-section-heading">
                <p class="eyebrow">Quiénes somos</p>
                <h2 id="purpose-title">Siervos de Cristo.<br>Una misma esperanza.</h2>
            </div>
            <div class="about-purpose-copy">
                <p class="about-purpose-lead">Somos siervos de Cristo llamados a anunciar Su Evangelio con pasión y fidelidad.</p>
                <p>Nuestro propósito no es exaltarnos a nosotros mismos, sino dar a conocer a Aquel que nos llamó de las tinieblas a Su luz admirable.</p>
                <span class="about-reference">1 Pedro 2:9</span>
                <p>Creemos que cada palabra, cada recurso y cada obra debe ser un canal para que otros encuentren vida en Jesús.</p>
            </div>
        </section>

        <section class="about-values" aria-labelledby="values-title">
            <div class="about-section-heading">
                <p class="eyebrow">Una fe que se vive</p>
                <h2 id="values-title">Lo que guía nuestro caminar</h2>
                <p>Nuestro compromiso es vivir y compartir las virtudes que nos identifican como discípulos de Cristo.</p>
            </div>
            <ol class="about-values-grid">
                @foreach([
                    ['Fe', 'La certeza en las promesas de Dios y la confianza en que Él cumple Su Palabra.', 'Hebreos 11:1'],
                    ['Amor', 'El fundamento de todo lo que hacemos, reflejando el amor de Cristo hacia los demás.', '1 Corintios 13:13'],
                    ['Humildad', 'Reconocemos que todo proviene de Dios y nos disponemos a servir sin buscar gloria personal.', 'Filipenses 2:3'],
                    ['Paciencia', 'Esperamos en los tiempos de Dios con esperanza y perseverancia.', 'Romanos 12:12'],
                    ['Perseverancia', 'Caminamos firmes en la fe, aun en medio de pruebas y dificultades.', 'Santiago 1:12'],
                    ['Gratitud', 'Vivimos reconociendo la bondad y fidelidad del Señor en cada detalle.', '1 Tesalonicenses 5:18'],
                    ['Obediencia', 'Buscamos honrar a Dios siguiendo Su Palabra y Su voluntad.', 'Juan 14:23'],
                    ['Gozo', 'Celebramos la vida en Cristo, incluso en medio de circunstancias adversas.', 'Filipenses 4:4'],
                ] as [$virtue, $description, $reference])
                    <li class="about-value">
                        <span class="about-value-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div><h3>{{ $virtue }}</h3><p>{{ $description }}</p><span class="about-reference">{{ $reference }}</span></div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="about-mission" aria-labelledby="mission-title">
            <p class="eyebrow">Todo para Su gloria</p>
            <h2 id="mission-title">Nuestra misión</h2>
            <p>Proclamar el Evangelio de Jesucristo, edificar a los creyentes y ser un testimonio vivo de Su poder transformador.</p>
            <p>Todo lo que hacemos, lo hacemos para Su gloria y para que muchos más puedan conocer al Señor y Salvador que da vida eterna.</p>
            <img src="{{ asset('images/ramo_512.png') }}" alt="" width="512" height="341" loading="lazy" class="about-mission-branch" aria-hidden="true">
        </section>

        <section class="about-founder" aria-labelledby="founder-title">
            <div class="about-founder-heading"><img src="{{ asset('images/logo.png') }}" alt="" width="62" height="72" loading="lazy"><div><p class="eyebrow">El corazón detrás de este espacio</p><h2 id="founder-title">Carlos Malleux</h2></div></div>
            <blockquote>
                <p>Este proyecto no es solo una obra personal, sino una respuesta al llamado de Dios.</p>
                <p>Con dedicación, oración y fe, he preparado este espacio para sembrar la Palabra, fortalecer a los hermanos en Cristo y llevar el mensaje de salvación a quienes aún no lo conocen.</p>
            </blockquote>
        </section>
    </div>
</section>
@endsection
