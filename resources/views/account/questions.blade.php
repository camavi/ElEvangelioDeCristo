@extends('layout')
@section('private_page', '1')
@section('title', 'Revisión de preguntas · Mi espacio')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account.css') }}"><link rel="stylesheet" href="{{ asset('css/question-review.css') }}?v={{ hash_file('sha256', public_path('css/question-review.css')) }}">@endpush
@push('scripts')<script src="{{ asset('js/question-review.js') }}?v={{ hash_file('sha256', public_path('js/question-review.js')) }}" defer></script>@endpush
@section('content')
<section class="container page-section question-review-page">
<a class="text-link" href="{{ route('dashboard') }}">← Volver a mi espacio</a>
<div class="dashboard-heading"><div><p class="eyebrow">Administración · Cuidar cada palabra</p><h1>Revisión de preguntas</h1><p class="lead">Lee cada pregunta, comprueba sus respuestas y marca las que has revisado.</p></div></div>
@include('auth.messages')
<div class="review-overview"><div><strong>{{ $totals['all'] }}</strong><span>Preguntas diferentes</span></div><div><strong data-review-total="checked">{{ $totals['checked'] }}</strong><span>Revisadas por ti</span></div><div><strong data-review-total="pending">{{ $totals['all'] - $totals['checked'] }}</strong><span>Pendientes de revisar</span></div></div>
<p class="account-help">Las copias idénticas del catálogo antiguo se muestran una sola vez y comparten la marca de revisión. Marcar una pregunta no cambia su publicación. Si cambia su contenido, tendrás que revisarla de nuevo.</p>
<form method="get" action="{{ route('account.questions') }}" class="review-filters">
<div><label for="review-search">Buscar pregunta, referencia o código</label><input id="review-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150" placeholder="Por ejemplo: Juan, oración, GROW…"></div>
<div><label for="review-level">Nivel</label><select id="review-level" name="difficulty"><option value="">Todos los niveles</option>@foreach($levels as $key => $label)<option value="{{ $key }}" @selected(($filters['difficulty'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="review-format">Formato</label><select id="review-format" name="format"><option value="">Todos los formatos</option>@foreach($formats as $key => $label)<option value="{{ $key }}" @selected(($filters['format'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="review-status">Revisión</label><select id="review-status" name="status"><option value="all">Todas</option><option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pendientes</option><option value="checked" @selected(($filters['status'] ?? '') === 'checked')>Revisadas</option></select></div>
<div class="review-filter-actions"><button type="submit" class="button">Filtrar →</button><a class="text-link" href="{{ route('account.questions') }}">Limpiar</a></div>
</form>
<p class="account-help" role="status">{{ $questions->total() }} preguntas encontradas · 20 por página.</p>
@forelse($questions as $question)
@php($translation = $question->translations->firstWhere('lang', 'es'))
@php($hash = $review->contentHash($question))
@php($checked = $question->editorial_checked_at !== null && hash_equals($hash, $question->editorial_checked_hash ?? ''))
@php($format = collect($question->tags ?? [])->first(fn ($tag) => isset($formats[$tag])) ?? $question->qtype)
@php($labels = $question->options->mapWithKeys(fn ($option) => [$option->option_key => $option->translations['es'] ?? '']))
@php($groupLevels = $levelsByHash->get($question->editorial_content_hash)?->pluck('difficulty')->unique()->all() ?? [$question->difficulty])
<article id="question-{{ $question->id }}" class="review-question {{ $checked ? 'is-checked' : '' }}">
<header><div><p class="eyebrow">{{ $question->ref }} · {{ $formats[$format] ?? $format }}</p><div class="review-badges">@foreach($levels as $level => $label)@if(in_array($level, $groupLevels, true))<span>{{ $label }}</span>@endif @endforeach<span>{{ $question->is_active && $question->review_status === 'approved' ? 'Disponible en el quiz' : 'Sin publicar' }}</span></div></div><span class="review-status-badge" data-review-badge>{{ $checked ? '✓ Revisada' : 'Pendiente de revisión' }}</span></header>
<h2>{{ $translation->prompt }}</h2>
@if(in_array($question->qtype, ['mcq', 'multi_select'], true))
<ul class="review-answer-options">@foreach($question->options as $option)<li class="{{ $option->is_correct ? 'is-correct' : '' }}"><span class="review-option-symbol" aria-hidden="true">{{ $option->is_correct ? '✓' : '—' }}</span><div>{{ $option->translations['es'] ?? '' }}@if($option->is_correct)<strong>Respuesta correcta</strong>@endif</div></li>@endforeach</ul>
@elseif($question->qtype === 'ordering')
<h3>Orden correcto</h3><ol class="review-sequence">@foreach(json_decode($question->accepted_answers[0]['answer'] ?? '[]', true) as $key)<li>{{ $labels->get($key, $key) }}</li>@endforeach</ol>
@elseif($question->qtype === 'matching')
<h3>Parejas correctas</h3><dl class="review-pairs">@foreach(json_decode($question->accepted_answers[0]['answer'] ?? '{}', true) as $left => $right)<div><dt>{{ $labels->get($left, $left) }}</dt><dd>{{ $labels->get($right, $right) }}</dd></div>@endforeach</dl>
@elseif($question->qtype === 'true_false')
<p class="review-correct-answer"><strong>Respuesta correcta:</strong> {{ $question->is_true ? 'Verdadero' : 'Falso' }}</p>
@else
<p class="review-correct-answer"><strong>Respuesta:</strong> {{ $translation->answer_text }}</p>
@if($question->accepted_answers)<p><strong>Respuestas admitidas:</strong> {{ collect($question->accepted_answers)->pluck('answer')->implode(' · ') }}</p>@endif
@endif
<div class="review-explanation"><p><strong>Referencia bíblica:</strong> {{ $question->verses }}</p>@if($translation->message)<p><strong>Explicación:</strong> {{ $translation->message }}</p>@endif @if($translation->hint)<p class="review-hint"><strong>Pista:</strong> {{ $translation->hint }}</p>@endif</div>
<footer><form method="post" action="{{ route('account.questions.update', ['question' => $question->id] + $filters) }}" data-review-form>@csrf @method('PATCH')<input type="hidden" name="content_hash" value="{{ $hash }}"><input type="hidden" name="checked" value="0"><label class="review-check"><input type="checkbox" name="checked" value="1" @checked($checked)><span>He comprobado esta pregunta y sus respuestas</span></label><button class="button button-outline" type="submit" data-review-save>Guardar revisión →</button><span class="account-help" data-review-saving role="status"></span></form>
<p class="account-help" data-review-audit>@if($checked)Revisada por {{ $question->editorialReviewer?->name ?? 'Administrador' }} · {{ $question->editorial_checked_at->format('d/m/Y H:i T') }}@elseif($question->editorial_checked_at)El contenido ha cambiado desde la última revisión. Compruébalo de nuevo.@endif</p></footer>
</article>
@empty<div class="dashboard-empty"><span aria-hidden="true">✓</span><h2>No hay preguntas con estos filtros</h2><p>Prueba otra búsqueda o cambia el estado de revisión.</p><a class="text-link" href="{{ route('account.questions') }}">Ver todas las preguntas →</a></div>@endforelse
@include('account.partials.pagination', ['paginator' => $questions])
</section>
@endsection
