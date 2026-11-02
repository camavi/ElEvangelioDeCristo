<div class="saved-grid">
@forelse($savedItems as $item)
    <article class="saved-card">
        @if($item['content'])
            <a href="{{ $item['content']['url'] }}" tabindex="-1" aria-hidden="true"><img @if(str_starts_with($item['content']['image'], 'https://i.ytimg.com/')) src="{{ asset('images/sea.jpg') }}" data-consent-src="{{ $item['content']['image'] }}" @else src="{{ $item['content']['image'] }}" @endif alt="" width="480" height="270" loading="lazy" referrerpolicy="no-referrer"></a>
            <div class="saved-card-body"><p class="eyebrow">{{ $item['content']['type'] === 'study' ? 'Estudio bíblico' : 'Alabanza' }}</p><h3><a href="{{ $item['content']['url'] }}">{{ $item['content']['title'] }}</a></h3><div class="saved-card-actions"><a class="text-link" href="{{ $item['content']['url'] }}">{{ $item['content']['type'] === 'study' ? 'Leer' : 'Escuchar' }} →</a><form method="post" action="{{ route('account.unsave', $item['saved']->id) }}">@csrf @method('DELETE')<button type="submit" class="account-text-button" aria-label="Quitar {{ $item['content']['title'] }} de favoritos">Quitar</button></form></div></div>
        @else
            <div class="saved-card-body"><p class="eyebrow">Contenido no disponible</p><h3>Este contenido ya no está en el catálogo</h3><form method="post" action="{{ route('account.unsave', $item['saved']->id) }}">@csrf @method('DELETE')<button class="account-text-button" type="submit">Quitar de mis favoritos</button></form></div>
        @endif
    </article>
@empty
    <div class="dashboard-empty"><span aria-hidden="true">☆</span><h3>Un lugar para lo que te inspira</h3><p>Guarda estudios y alabanzas con el botón de favoritos y vuelve a ellos cuando quieras.</p><a class="text-link" href="{{ route('studies') }}">Descubrir estudios →</a></div>
@endforelse
</div>
