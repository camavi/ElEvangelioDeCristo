@extends('layout')
@section('private_page', '1')
@section('title', 'Mi espacio · El Evangelio de Cristo')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/account.css') }}">
@can('review-bible-questions')
<link rel="stylesheet" href="{{ asset('css/daily-readings.css') }}?v={{ hash_file('sha256', public_path('css/daily-readings.css')) }}">
<link rel="stylesheet" href="{{ asset('css/question-review.css') }}?v={{ hash_file('sha256', public_path('css/question-review.css')) }}">
@endcan
@endpush
@push('scripts')<script src="{{ asset('js/account.js') }}" defer></script>@endpush
@section('content')
<section class="container account-dashboard page-section">
<div class="dashboard-heading"><div><p class="eyebrow">Tu camino, paso a paso</p><h1>Hola, {{ auth()->user()->name }}.</h1><p class="lead">Qué bueno seguir creciendo juntos en Su Palabra.</p></div><form method="post" action="{{ route('logout') }}">@csrf<button class="button button-outline" type="submit">Cerrar sesión ↗</button></form></div>
@include('auth.messages')
@can('review-bible-questions')
<aside class="dashboard-panel review-admin-panel"><div><p class="eyebrow">Administración</p><h2>Revisar las preguntas bíblicas</h2><p>Comprueba las respuestas y guarda tu avance en la revisión del catálogo.</p></div><a class="button" href="{{ route('account.questions') }}">Revisar preguntas →</a></aside>
@endcan
@can('manage-users')
<aside class="dashboard-panel"><p class="eyebrow">Administración</p><h2>Usuarios</h2><p>Busca cuentas, actualiza sus datos y reenvía la confirmación del correo.</p><a class="button" href="{{ route('account.users') }}">Administrar usuarios →</a></aside>
@endcan
@can('manage-daily-readings')
<aside class="daily-admin-link"><div><p class="eyebrow">Una nueva Palabra, cada día</p><h2>Una Palabra para Hoy</h2><p>Prepara las 365 lecturas, prueba el calendario y decide cuándo compartirlas con todos.</p></div><a class="button" href="{{ route('account.daily') }}">Abrir calendario editorial →</a></aside>
@endcan
<div class="dashboard-identity"><span class="verified-pill">✓ Correo verificado</span><span>{{ auth()->user()->email }}</span><span>Miembro desde {{ auth()->user()->created_at->format('d/m/Y') }}</span></div>
<nav class="dashboard-nav" aria-label="Secciones de mi espacio"><a href="#resumen">Mi recorrido</a><a href="{{ route('account.attempts') }}">Mis retos</a><a href="{{ route('account.saved') }}">Mis favoritos</a><a href="#mi-cuenta">Mi cuenta</a></nav>
<section id="resumen" class="dashboard-overview" aria-label="Resumen de tu recorrido">
<div class="dashboard-stats"><div><span>Retos completados</span><strong>{{ $stats['attempts'] }}</strong><small>Un descubrimiento cada vez</small></div><div><span>Preguntas respondidas</span><strong>{{ $stats['questions'] }}</strong><small>Pasos para seguir aprendiendo</small></div><div><span>Respuestas correctas</span><strong>{{ $stats['accuracy'] !== null ? $stats['accuracy'].'%' : '—' }}</strong><small>Sobre todas tus respuestas</small></div><div><span>Mejor resultado</span><strong>{{ $stats['best'] !== null ? $stats['best'].'%' : '—' }}</strong><small>En un reto completado</small></div></div>
</section>
<div class="dashboard-main-grid"><section class="dashboard-panel"><div class="dashboard-panel-heading"><div><p class="eyebrow">Aprender y volver a descubrir</p><h2>Tus últimos retos</h2></div><a class="text-link" href="{{ route('account.attempts') }}">Ver todos →</a></div>@include('account.partials.attempt-list', ['attempts' => $recent])</section>
<section class="dashboard-panel level-panel"><p class="eyebrow">Cada nivel, un nuevo camino</p><h2>Tu precisión por nivel</h2><div class="level-progress-list">@foreach($levels as $key => $label)
@php($levelResult = $perLevel->get($key))
@php($accuracy = $levelResult ? (int) round($levelResult->correct / $levelResult->questions * 100) : null)
<div class="level-progress-item"><div><strong>{{ $label }}</strong><span>{{ $accuracy !== null ? $accuracy.'%' : '—' }}</span></div><div class="level-meter" role="progressbar" aria-label="Precisión: {{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $accuracy ?? 0 }}" aria-valuetext="{{ $accuracy !== null ? $accuracy.'% de respuestas correctas' : 'Todavía sin retos completados' }}"><span style="width:{{ $accuracy ?? 0 }}%"></span></div><p>{{ $levelResult ? $levelResult->attempts.' retos · '.$levelResult->questions.' preguntas' : 'Todavía no has jugado este nivel.' }}</p></div>
@endforeach</div><a class="button button-outline" href="{{ route('quiz') }}">Elegir mi próximo reto →</a></section></div>
<section class="dashboard-panel learning-panel" aria-labelledby="learning-title">
<div class="dashboard-panel-heading"><div><p class="eyebrow">Una nueva forma de descubrir</p><h2 id="learning-title">Tu precisión por formato</h2></div><span class="learning-discoveries">{{ count($learning['seen']) }} preguntas diferentes respondidas</span></div>
<p class="account-help">Calculada con los retos completados que conservan el detalle de sus preguntas.</p>
<div class="learning-formats">@foreach($formats as $key => $label)
@php($formatResult = $learning['formats'][$key] ?? null)
@if($formatResult)
@php($accuracy = (int) round($formatResult['correct'] / $formatResult['questions'] * 100))
<div class="level-progress-item"><div><strong>{{ $label }}</strong><span>{{ $accuracy }}%</span></div><div class="level-meter" role="progressbar" aria-label="Precisión: {{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $accuracy }}"><span style="width:{{ $accuracy }}%"></span></div><p>{{ $formatResult['correct'] }} aciertos de {{ $formatResult['questions'] }} respuestas</p></div>
@endif
@endforeach</div>
@if(!$learning['formats'])<p class="account-help">Completa tu próximo reto para empezar a descubrir tus puntos fuertes.</p>@endif
</section>
<section class="dashboard-panel practice-panel" aria-labelledby="practice-title"><div><p class="eyebrow">Cada error abre una puerta</p><h2 id="practice-title">Otra oportunidad para aprender</h2><p>{{ count($learning['pending']) }} preguntas pendientes de repaso. Al responderlas correctamente en un nuevo reto, dejarán de aparecer aquí.</p></div>
<div class="practice-actions">@foreach($levels as $key => $label)
@php($pendingCount = collect($learning['pending'])->where('difficulty', $key)->count())
@if($pendingCount)<a class="button button-outline" href="{{ route('account.practice', ['repaso' => $key]) }}">Repasar {{ $label }} · {{ $pendingCount }} →</a>@endif
@endforeach</div>
@if(!$learning['pending'])<p class="account-help">No tienes errores pendientes con preguntas disponibles para repasar. ¡Sigue descubriendo!</p>@else<p class="account-help">Hasta 20 preguntas en cada repaso, con las opciones mezcladas.</p>@endif
</section>
<section class="dashboard-favorites"><div class="dashboard-panel-heading"><div><p class="eyebrow">Lo que quieres tener cerca</p><h2>Mis favoritos <span class="dashboard-count">{{ $stats['saved'] }}</span></h2></div><a class="text-link" href="{{ route('account.saved') }}">Ver todos →</a></div>@if(session('saved_status'))<p class="account-message account-message-success" role="status">{{ session('saved_status') }}</p>@endif @include('account.partials.saved-list', ['savedItems' => $saved])</section>
<div class="dashboard-links">
<a href="{{ route('studies') }}"><span class="eyebrow">Lee y reflexiona</span><h2>Profundiza en la Palabra</h2><p>Estudios para conocer a Jesús y crecer en tu fe.</p><span class="text-link">Explorar estudios →</span></a>
<a href="{{ route('quiz') }}"><span class="eyebrow">Despierta tu curiosidad</span><h2>Un reto bíblico para hoy</h2><p>Elige tu nivel y descubre algo nuevo en cada respuesta.</p><span class="text-link">Comenzar el reto →</span></a>
<a href="{{ route('music') }}"><span class="eyebrow">Un corazón que canta</span><h2>Alabanzas para tu camino</h2><p>Canciones que te invitan a poner la mirada en Cristo.</p><span class="text-link">Escuchar alabanzas →</span></a>
</div>
<div class="dashboard-settings" id="mi-cuenta">
<section class="dashboard-card" aria-labelledby="profile-title"><p class="eyebrow">Tu cuenta</p><h2 id="profile-title">Tus datos</h2><form method="post" action="{{ route('account.profile') }}" class="account-form">@csrf @method('PATCH')
<div class="account-field"><label for="profile-name">Nombre</label><input id="profile-name" name="name" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" maxlength="80" required></div>
<div class="account-field"><label for="profile-email">Correo electrónico</label><input id="profile-email" type="email" value="{{ auth()->user()->email }}" readonly aria-describedby="profile-email-help"></div>
<p class="account-help" id="profile-email-help">El correo electrónico está vinculado a tu cuenta y no se puede modificar.</p><button class="button account-submit" type="submit">Guardar mis datos →</button></form></section>
<section class="dashboard-card" aria-labelledby="security-title"><p class="eyebrow">Cuida tu acceso</p><h2 id="security-title">Cambia tu contraseña</h2><form method="post" action="{{ route('account.password') }}" class="account-form">@csrf @method('PUT')
@include('auth.password-field', ['fieldId' => 'security-current-password', 'fieldName' => 'current_password', 'label' => 'Contraseña actual', 'autocomplete' => 'current-password'])
@include('auth.password-field', ['fieldId' => 'security-password', 'fieldName' => 'password', 'label' => 'Nueva contraseña', 'autocomplete' => 'new-password'])
<p class="account-help">Al menos 12 caracteres, con letras y números.</p>
@include('auth.password-field', ['fieldId' => 'security-password-confirmation', 'fieldName' => 'password_confirmation', 'label' => 'Repite la nueva contraseña', 'autocomplete' => 'new-password'])
<button class="button account-submit" type="submit">Actualizar contraseña →</button></form></section>
</div>
</section>
@endsection
