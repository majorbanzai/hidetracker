<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#6f4727">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Hides">
@php
    $manifest = public_path('build/manifest.json');
    $buildVersion = is_file($manifest) ? substr(md5_file($manifest), 0, 12) : 'dev';
@endphp
<script src="/version.js?v={{ $buildVersion }}" data-navigate-track></script>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
