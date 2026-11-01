@php
    $metadataTitle = html_entity_decode(trim($__env->yieldContent('title', 'El Evangelio de Cristo · Hay esperanza en Jesús')), ENT_QUOTES, 'UTF-8');
    $metadataDescription = html_entity_decode(trim($__env->yieldContent('description', 'Descubre el Evangelio de Jesús, la gracia de Dios y la esperanza para tu vida. Estudios bíblicos y reflexiones en español.')), ENT_QUOTES, 'UTF-8');
    $metadataUrl = trim($__env->yieldContent('canonical', url()->current()));
    $metadataImage = trim($__env->yieldContent('og_image', asset('images/og-home-v1.jpg')));
    $metadataImageAlt = html_entity_decode(trim($__env->yieldContent('og_image_alt', 'El Evangelio de Cristo · Hay esperanza. Hay perdón. Hay vida en Cristo.')), ENT_QUOTES, 'UTF-8');
    $metadataType = trim($__env->yieldContent('og_type', 'website'));
@endphp
<title>{{ $metadataTitle }}</title>
<meta name="description" content="{{ $metadataDescription }}">
<link rel="canonical" href="{{ $metadataUrl }}">
<meta property="og:site_name" content="El Evangelio de Cristo">
<meta property="og:locale" content="es_ES">
<meta property="og:type" content="{{ $metadataType }}">
<meta property="og:title" content="{{ $metadataTitle }}">
<meta property="og:description" content="{{ $metadataDescription }}">
<meta property="og:url" content="{{ $metadataUrl }}">
<meta property="og:image" content="{{ $metadataImage }}">
<meta property="og:image:alt" content="{{ $metadataImageAlt }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metadataTitle }}">
<meta name="twitter:description" content="{{ $metadataDescription }}">
<meta name="twitter:image" content="{{ $metadataImage }}">
<meta name="twitter:image:alt" content="{{ $metadataImageAlt }}">
