@php
    $faviconPath = ($globalSettings ?? collect())->get('site_favicon');
    $faviconUrl = $faviconPath ? asset('storage/'.$faviconPath) : asset('favicon.ico');
    $faviconType = match (strtolower(pathinfo($faviconPath ?: 'favicon.ico', PATHINFO_EXTENSION))) {
        'png' => 'image/png',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        default => 'image/x-icon',
    };
@endphp
<link rel="icon" type="{{ $faviconType }}" href="{{ $faviconUrl }}">
<link rel="shortcut icon" href="{{ $faviconUrl }}">
@if($faviconPath)
<link rel="apple-touch-icon" href="{{ $faviconUrl }}">
@endif
