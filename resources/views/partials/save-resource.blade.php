<div class="save-resource">
    @auth
        @if(auth()->user()->hasVerifiedEmail())
            @php($savedResource = auth()->user()->savedResources()->where('resource_type', $saveType)->where('resource_key', $saveKey)->first())
            @if($savedResource)
                <form method="post" action="{{ route('account.unsave', $savedResource->id) }}">@csrf @method('DELETE')<button type="submit" class="save-resource-button is-saved" aria-label="Quitar de mis favoritos">★ Guardado · Quitar</button></form>
            @else
                <form method="post" action="{{ route('account.save') }}">@csrf<input type="hidden" name="type" value="{{ $saveType }}"><input type="hidden" name="key" value="{{ $saveKey }}"><button type="submit" class="save-resource-button">☆ Guardar en mis favoritos</button></form>
            @endif
        @else
            <a class="text-link" href="{{ route('verification.notice') }}">Verifica tu correo para guardar favoritos →</a>
        @endif
    @else
        <a class="text-link" href="{{ route('login') }}">☆ Accede para guardar en tus favoritos</a>
    @endauth
    @if(session('saved_status'))<p class="save-resource-status" role="status">{{ session('saved_status') }}</p>@endif
</div>
