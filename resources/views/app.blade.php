<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b3c6f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Foodcourt UNESA">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/pwa-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/apple-touch-icon.png">
    <meta name="description" content="Sistem Manajemen dan Pemesanan Foodcourt Universitas Negeri Surabaya (UNESA).">
    <meta property="og:title" content="Foodcourt UNESA">
    <meta property="og:description" content="Sistem Manajemen dan Pemesanan Foodcourt Universitas Negeri Surabaya (UNESA).">
    <meta property="og:image" content="/images/eatery-unesa.webp">

    @vite([
    'resources/css/app.css',
    'resources/js/app.js'
    ])

    <x-inertia::head />
</head>

<body class="font-sans antialiased">
    <x-inertia::app />

    <script>
        window.__pwaDeferredPrompt = null;
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            window.__pwaDeferredPrompt = event;
            window.dispatchEvent(new CustomEvent('pwa-install-available'));
        });
        window.addEventListener('appinstalled', () => {
            window.__pwaDeferredPrompt = null;
            window.dispatchEvent(new CustomEvent('pwa-installed'));
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
            });
        }
    </script>
</body>

</html>