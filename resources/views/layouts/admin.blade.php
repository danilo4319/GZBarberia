<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070709">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel Barbero — GZ Barber Studio')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gz-theme.css') }}">
    @stack('styles')
</head>
<body class="gz-body">
    <div class="gz-admin-shell">
        @yield('content')
    </div>

    <div class="gz-toast-region" id="gz-toast-region" aria-live="polite" aria-atomic="true"></div>

    @stack('scripts')
</body>
</html>
