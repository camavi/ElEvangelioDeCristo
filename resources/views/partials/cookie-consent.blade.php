<section class="cookie-banner" data-cookie-banner hidden aria-label="Tus preferencias de cookies">
    <div class="cookie-banner-copy"><p class="eyebrow">Tú decides</p><h2>Un espacio que respeta tu privacidad</h2><p>Usamos cookies necesarias para que el sitio funcione. Solo cargamos videos y miniaturas de YouTube si lo permites. Puedes cambiar tu elección cuando quieras.</p><a href="{{ route('cookies') }}">Información de cookies</a></div>
    <div class="cookie-banner-actions"><button class="button button-outline" type="button" data-cookie-reject>Rechazar opcionales</button><button class="button button-outline" type="button" data-cookie-accept>Aceptar todas</button><button class="cookie-text-button" type="button" data-cookie-settings>Elegir preferencias</button></div>
</section>
<dialog class="cookie-dialog" id="cookie-preferences" aria-labelledby="cookie-preferences-title" aria-describedby="cookie-preferences-description">
    <div class="cookie-dialog-heading"><p class="eyebrow">Tus preferencias</p><button class="icon-button" type="button" data-cookie-close aria-label="Cerrar preferencias">×</button></div>
    <h2 id="cookie-preferences-title">Tu privacidad, tu elección</h2><p id="cookie-preferences-description">Los servicios opcionales están desactivados hasta que los aceptes. Puedes retirarlos desde el pie de página.</p>
    <form data-cookie-form>
        <div class="cookie-category"><div><h3>Necesarias</h3><p>Permiten iniciar sesión, proteger formularios, guardar esta elección y mantener tus partidas. Siempre están activas.</p></div><span class="cookie-required">Siempre activas</span></div>
        <div class="cookie-category"><div><h3>Contenido de YouTube</h3><p>Permite conectar con YouTube y Google para mostrar miniaturas y reproducir videos. El proveedor puede utilizar cookies y almacenamiento propio.</p></div><label class="cookie-toggle"><input type="checkbox" name="media" value="1"><span>Permitir YouTube</span></label></div>
        <p class="cookie-details">Los tipos de letra se sirven desde este sitio. No incorporamos herramientas propias de publicidad ni de analítica. Tu elección se conserva durante 6 meses.</p>
        <div class="cookie-dialog-actions"><button type="button" class="button button-outline" data-cookie-reject>Solo necesarias</button><button type="submit" class="button">Guardar preferencias</button></div>
    </form>
</dialog>
<p class="cookie-announcement" data-cookie-status role="status" aria-live="polite"></p>
<noscript><p class="container cookie-noscript">Sin JavaScript, el contenido de YouTube permanece desactivado. Puedes leer la <a href="{{ route('cookies') }}">información de cookies</a> y abrir los videos mediante sus enlaces externos.</p></noscript>
