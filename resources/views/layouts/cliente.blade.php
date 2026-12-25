<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070709">
    <title>@yield('title', 'GZ Barber Studio — Tarjeta de Fidelidad')</title>
    <meta name="description" content="Tarjeta de Fidelidad Virtual de GZ Barber Studio - Art & Style en San José Guayabal, Cuscatlán Norte.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gz-theme.css') }}">
    @stack('styles')
</head>
<body class="gz-body">
    <main class="gz-client-shell">
        @yield('content')

        <footer class="gz-footer">
            <div class="gz-eyebrow">GZ Barber Studio · Art &amp; Style</div>
            <p class="gz-footer__address">
                {{ $studio['direccion'] ?? 'San José Guayabal, departamento de Cuscatlán Norte, caserío Altos de la Bolsa, casa #2.' }}
                <br>
                <span class="tabular-nums">Tel / WhatsApp: {{ $studio['telefono_display'] ?? '(503) 6312-5586' }}</span>
            </p>

            <div class="gz-social-row">
                <a class="gz-social-pill" href="{{ $studio['whatsapp_url'] ?? 'https://wa.me/50363125586' }}" target="_blank" rel="noopener noreferrer">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    WhatsApp
                </a>
                <a class="gz-social-pill" href="{{ $studio['instagram_url'] ?? 'https://www.instagram.com/gzbarberstudio/' }}" target="_blank" rel="noopener noreferrer">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="2" width="20" height="20" rx="5"/>
                        <circle cx="12" cy="12" r="4"/>
                        <circle cx="17.5" cy="6.5" r="0.8" fill="currentColor" stroke="none"/>
                    </svg>
                    Instagram
                </a>
                <a class="gz-social-pill" href="{{ $studio['tiktok_url'] ?? 'https://www.tiktok.com/@gzbarberstudio' }}" target="_blank" rel="noopener noreferrer">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>
                    </svg>
                    TikTok
                </a>
            </div>

            <div class="gz-footer__copy">
                © {{ date('Y') }} GZ Barber Studio · Programa de Fidelidad Virtual
            </div>
        </footer>
    </main>

    @stack('scripts')
</body>
</html>
