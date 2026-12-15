
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/unesa.png">
    <meta name="description" content="Sistem Manajemen dan Pemesanan Foodcourt Universitas Negeri Surabaya (UNESA).">
    <meta property="og:title" content="Foodcourt UNESA">
    <meta property="og:description" content="Sistem Manajemen dan Pemesanan Foodcourt Universitas Negeri Surabaya (UNESA).">
    <meta property="og:image" content="/images/Eatery-unesa.png">

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <x-inertia::head />
</head>

<body class="font-sans antialiased">
    <x-inertia::app />
</body>
</html>
