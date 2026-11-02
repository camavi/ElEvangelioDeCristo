@extends('layout')
@section('title', 'Revisión editorial · Preguntas bíblicas')
@section('content')
<section class="container page-section">
    <a class="text-link" href="{{ route('quiz') }}">← Probar el reto</a>
    <h1 style="margin-top:25px">Revisión de preguntas</h1>
    <p class="lead">{{ $questions->count() }} preguntas editoriales. Las aprobadas están disponibles para el quiz; las pendientes permanecen fuera del sitio público. Esta página solo está disponible en el entorno local.</p>
    @foreach($levels as $difficulty => $label)
        <h2 style="margin:35px 0 20px">{{ $label }}</h2>
        @foreach($questions->where('difficulty', $difficulty) as $question)
            @php($translation = $question->translations->firstWhere('lang', 'es'))
            <article class="reflection">
                <p class="eyebrow" style="padding-top:20px">{{ $question->ref }} · {{ $question->qtype }} · {{ $question->review_status === 'approved' ? 'Aprobada' : 'Pendiente' }}</p>
                <h3 style="margin:15px 0">{{ $translation->prompt }}</h3>
                @if(in_array($question->qtype, ['mcq', 'multi_select'], true))<ul>@foreach($question->options as $option)<li>{{ $option->translations['es'] }} @if($option->is_correct)<strong>✓ Correcta</strong>@endif</li>@endforeach</ul>@else<p><strong>Respuesta:</strong> {{ $translation->answer_text }}</p>@endif
                <p><strong>Referencia:</strong> {{ $question->verses }}</p>
                <p>{{ $translation->message }}</p>
                <p><strong>Pista:</strong> {{ $translation->hint }}</p>
            </article>
        @endforeach
    @endforeach
</section>
@endsection
