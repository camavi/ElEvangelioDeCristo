@extends('layout')
@section('title', 'Prueba de correo · El Evangelio de Cristo')
@push('styles')<link rel="stylesheet" href="{{ asset('css/mail-diagnostics.css') }}">@endpush
@section('content')
<section class="container page-section mail-test">
    <p class="eyebrow">Herramienta privada · Enlace temporal</p>
    <h1>Probemos el correo.</h1>
    <p class="lead">Una comprobación sencilla antes de preparar el registro, la verificación de cuentas y la recuperación de contraseñas.</p>
    @if(session('mail_test_success'))
        <div class="mail-status mail-status-success" role="status"><h2>El servidor SMTP aceptó el mensaje</h2><p>Revisa <strong>{{ session('mail_test_recipient', $recipient) }}</strong>, tanto la bandeja de entrada como spam. La aceptación SMTP no confirma que el correo haya llegado a la bandeja de entrada.</p><p class="mail-reference">Referencia del intento: {{ session('mail_test_success') }}</p></div>
    @endif
    @if($errors->any())
        <div class="mail-status mail-status-error" role="alert"><h2>No se ha completado el envío</h2>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        @if(session('mail_test_reference'))<p class="mail-reference">Referencia del intento: {{ session('mail_test_reference') }}</p>@endif</div>
    @endif
    <div class="mail-test-grid">
        <section class="mail-test-card" aria-labelledby="mail-send-title"><p class="eyebrow">01 · Enviar una prueba</p><h2 id="mail-send-title">De tu servidor a tu bandeja</h2><p>Se enviará un único mensaje con un asunto de prueba y una referencia para que puedas identificarlo.</p>
            <form method="post" action="{{ $formUrl }}">
                @csrf
                <label for="mail-recipient">¿A qué dirección enviamos la prueba?</label><input id="mail-recipient" name="recipient" type="email" value="{{ old('recipient', $recipient) }}" autocomplete="email" maxlength="254" required>
                <p class="mail-small">Puedes cambiar el destinatario aquí. El remitente se configura en el .env del servidor.</p>
                <button type="submit" class="button">Enviar correo de prueba <span aria-hidden="true">→</span></button>
            </form>
            <p class="mail-small">El envío se realiza al pulsar el botón, sin esperar a una tarea en segundo plano. Máximo tres intentos por minuto.</p>
        </section>
        <section class="mail-test-card mail-test-settings" aria-labelledby="mail-settings-title"><p class="eyebrow">02 · Configuración activa</p><h2 id="mail-settings-title">Lo que está usando Laravel</h2>
            <dl><div><dt>Transporte</dt><dd>{{ $smtp['mailer'] }}</dd></div><div><dt>Servidor SMTP</dt><dd>{{ $smtp['host'] }}</dd></div><div><dt>Puerto</dt><dd>{{ $smtp['port'] }}</dd></div><div><dt>Esquema</dt><dd>{{ $smtp['scheme'] }}</dd></div><div><dt>Remitente</dt><dd>{{ $smtp['from'] }}</dd></div><div><dt>Usuario configurado</dt><dd>{{ $smtp['username_configured'] ? 'Sí' : 'No' }}</dd></div><div><dt>Contraseña configurada</dt><dd>{{ $smtp['password_configured'] ? 'Sí' : 'No' }}</dd></div></dl>
            @if($smtp['sender_domain_mismatch'])<p class="mail-config-note">El dominio del remitente no coincide con el de la cuenta SMTP de OVH. Configura <code>MAIL_FROM_ADDRESS</code> con la misma dirección de <code>MAIL_USERNAME</code>.</p>@endif
            @if($smtp['mailer'] !== 'smtp')<p class="mail-config-note">El transporte actual no es SMTP. Configura <code>MAIL_MAILER=smtp</code> para enviar un mensaje real.</p>@endif
            <p class="mail-small">Las credenciales no se muestran. Después de modificar el .env del servidor, ejecuta <code>php artisan config:clear</code>.</p>
        </section>
    </div>
    <aside class="mail-test-help"><h2>Si llega a spam</h2><p>La conexión funciona, pero todavía hay que revisar la entrega: comprueba SPF y DKIM en el proveedor de la cuenta y que el remitente corresponda a una dirección autorizada. Prueba también la recepción en una segunda cuenta antes de activar el registro.</p><p>Este enlace es privado y caduca automáticamente. Si ha caducado, genera otro con <code>php artisan mail:test-link tu-correo@ejemplo.com</code>.</p></aside>
</section>
@endsection
