<div class="attempt-list">
@forelse($attempts as $attempt)
    <a class="attempt-row" href="{{ route('account.attempt', $attempt->id) }}">
        <span class="attempt-score {{ $attempt->percentage() >= 70 ? 'high-score' : '' }}">{{ $attempt->percentage() }}<small>%</small></span>
        <span class="attempt-description"><strong>{{ $levels[$attempt->difficulty] ?? $attempt->difficulty }}</strong><span>{{ $attempt->score }} de {{ $attempt->question_count }} respuestas correctas</span><time datetime="{{ $attempt->completed_at->toIso8601String() }}">{{ $attempt->completed_at->timezone('Europe/Rome')->format('d/m/Y · H:i T') }}</time></span>
        <span class="attempt-arrow" aria-hidden="true">→</span>
    </a>
@empty
    <div class="dashboard-empty"><span aria-hidden="true">✧</span><h3>Tu próximo descubrimiento empieza aquí</h3><p>Completa un reto con tu sesión iniciada y encontrarás aquí tu resultado y los pasajes para volver a leer.</p><a class="text-link" href="{{ route('quiz') }}">Empezar mi primer reto →</a></div>
@endforelse
</div>
