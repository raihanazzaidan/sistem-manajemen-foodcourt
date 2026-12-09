@props(['judul' => 'Dashboard'])
@php
    // [nama route, label, path ikon SVG, jumlah badge]
    $menu = [
        ['admin.dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10', null],
        ['admin.tenant', 'Kelola Tenant', 'M3 9l1-5h16l1 5M4 9v11h16V9M9 20v-6h6v6', null],
        ['admin.mahasiswa', 'Kelola Mahasiswa', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21c0-4 4-6 8-6s8 2 8 6', null],
        ['admin.meja', 'Kelola Meja', 'M3 9h18M5 9v11M19 9v11M7 9V6h10v3', null],
        ['admin.pesanan', 'Pesanan', 'M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6', 8],
        ['admin.pembayaran', 'Manajemen Pembayaran', 'M2 5h20v14H2zM2 10h20M6 15h4', null],
        ['admin.laporan', 'Laporan', 'M4 20V10M10 20V4M16 20v-7M22 20H2', null],
        ['admin.pengumuman', 'Pengumuman', 'M18 16v-5a6 6 0 10-12 0v5l-2 2h16l-2-2zM10 21h4', null],
        ['admin.domain-email', 'Domain Email', 'M16 12a4 4 0 11-8 0 4 4 0 018 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-3.5 7', null],
        ['admin.log-aktivitas', 'Log Aktivitas', 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', null],
        ['admin.pemulihan', 'Pemulihan Data', 'M3 12a9 9 0 109-9M3 4v5h5', null],
    ];
    $notifikasi = [
        ['Mahasiswa baru mendaftar', '3 akun baru hari ini', '8 mnt lalu'],
        ['Pesanan perlu perhatian', '8 pesanan menunggu refund', '25 mnt lalu'],
        ['Tenant baru dibuat', 'Kedai Mie 45 siap dipakai', '1 jam lalu'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} | Admin Foodcourt UNESA</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink antialiased">
<div x-data="{ menu: false }" class="min-h-screen lg:flex">

    {{-- Latar gelap saat menu mobile terbuka --}}
    <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-30 bg-ink/50 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside :class="menu ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col bg-sidebar px-4 py-6 text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <x-logo terang href="{{ route('admin.dashboard') }}" class="px-2" />
        <p class="mt-8 px-2 text-[10px] font-bold tracking-[0.2em] text-white/50">PENGELOLA FOODCOURT</p>

        <div class="mt-3 flex items-center gap-3 rounded-xl bg-sidebar-2 p-3">
            <span class="grid size-9 place-items-center rounded-full bg-pill text-xs font-bold text-navy">AD</span>
            <div class="leading-tight">
                <p class="text-xs font-bold">Admin Foodcourt</p>
                <p class="text-[10px] text-white/60">Administrator</p>
            </div>
        </div>

        <nav class="mt-4 flex-1 space-y-1 overflow-y-auto" aria-label="Menu admin">
            @foreach ($menu as [$rute, $label, $ikon, $badge])
                @php($aktif = $rute === 'admin.pembayaran' ? request()->is('admin/pembayaran', 'admin/pembayaran/*') : request()->routeIs($rute, $rute.'.*'))
                <a href="{{ $rute === 'admin.pembayaran' ? '/admin/pembayaran' : route($rute) }}" @if ($aktif) aria-current="page" @endif
                   @class([
                       'flex items-center gap-3 rounded-xl border-l-4 px-3 py-2.5 text-[13px] font-medium transition',
                       'border-[#d4af37] bg-[#d4af37] text-[#0b3c6f]' => $aktif,
                       'border-transparent text-white/70 hover:bg-sidebar-2/60 hover:text-white' => ! $aktif,
                   ])>
                    <svg class="size-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ikon }}"/></svg>
                    <span class="flex-1">{{ $label }}</span>
                    @if ($badge)<span class="grid size-5 place-items-center rounded-full bg-white text-[10px] font-bold text-danger">{{ $badge }}</span>@endif
                </a>
            @endforeach
        </nav>

        <a href="{{ route('login') }}" class="mt-4 flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium text-white/70 hover:bg-sidebar-2/60 hover:text-white">
            <svg class="size-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></svg>
            Keluar
        </a>
    </aside>

    {{-- Konten --}}
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-line bg-white/90 px-4 py-3 backdrop-blur sm:px-8">
            <div class="flex items-center gap-3">
                <button type="button" @click="menu = true" class="rounded-lg p-2 text-navy ring-1 ring-line lg:hidden" aria-label="Buka menu">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-muted">Pusat kendali</p>
                    <h1 class="text-xl font-medium leading-tight text-navy">{{ $judul }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden items-center gap-1.5 text-xs text-muted sm:flex"><span class="size-2 rounded-full bg-success"></span>Data live</span>
                <div x-data="{ buka: false }" class="relative">
                    <button type="button" @click="buka = !buka" class="relative grid size-10 place-items-center rounded-xl text-navy ring-1 ring-line hover:bg-surface" aria-label="Notifikasi">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 16v-5a6 6 0 10-12 0v5l-2 2h16l-2-2zM10 21h4"/></svg>
                        <span class="absolute -right-1 -top-1 grid size-4 place-items-center rounded-full bg-danger text-[9px] font-bold text-white">3</span>
                    </button>
                    <div x-show="buka" x-cloak @click.outside="buka = false" class="absolute right-0 mt-2 w-72 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-line">
                        @foreach ($notifikasi as [$judulN, $isiN, $waktuN])
                            <div class="rounded-xl p-3 hover:bg-surface">
                                <p class="text-xs font-bold text-ink">{{ $judulN }}</p>
                                <p class="text-xs text-muted">{{ $isiN }}</p>
                                <p class="mt-1 text-[10px] text-muted/80">{{ $waktuN }}</p>
                            </div>
                        @endforeach
                        <button type="button" @click="buka = false" class="w-full rounded-xl p-2 text-xs font-bold text-navy hover:bg-surface">Tandai semua dibaca</button>
                    </div>
                </div>
                <button type="button" class="hidden rounded-xl px-4 py-2.5 text-sm font-bold text-navy ring-1 ring-line hover:bg-surface sm:block">Bantuan</button>
            </div>
        </header>

        <main class="p-4 sm:p-8">
            {{ $slot }}
        </main>
    </div>

    {{-- Toast --}}
    <div x-data="{ pesan: '', tampil: false, t: null }"
         @toast.window="pesan = $event.detail; tampil = true; clearTimeout(t); t = setTimeout(() => tampil = false, 2600)"
         x-show="tampil" x-cloak x-transition
         class="fixed bottom-6 left-1/2 z-[60] -translate-x-1/2 rounded-xl bg-ink px-4 py-3 text-sm font-medium text-white shadow-lg" role="status">
        <span x-text="pesan"></span>
    </div>
</div>
</body>
</html>
