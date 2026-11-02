@if(session('status'))<div class="account-message account-message-success" role="status">{{ session('status') }}</div>@endif
@if(session('warning'))<div class="account-message account-message-warning" role="alert">{{ session('warning') }}</div>@endif
@if($errors->any() || $errors->getBag('passwordChange')->any())
<div class="account-message account-message-error" role="alert"><p>Revisa estos datos para continuar:</p><ul>@foreach(array_merge($errors->all(), $errors->getBag('passwordChange')->all()) as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
