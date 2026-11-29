@php
    $tren = [['07.00', 45], ['08.00', 62], ['09.00', 52], ['10.00', 82], ['11.00', 70], ['12.00', 98], ['13.00', 78], ['14.00', 86], ['15.00', 72], ['16.00', 96], ['17.00', 90], ['18.00', 68]];
    $minggu = [['Sen', 52], ['Sel', 70], ['Rab', 58], ['Kam', 88], ['Jum', 80], ['Sab', 100], ['Min', 86]];
    $terlaris = [['Warung Cak Man', 243, 'Rp4,8 jt'], ['Soto Bu Ning', 204, 'Rp4,1 jt'], ['Kopi Rektorat', 166, 'Rp3,4 jt'], ['Dapur Bu Siti', 151, 'Rp3,0 jt']];
    $aktivitas = [['Tenant Kedai Mie 45 dibuat oleh admin', '8 menit lalu'], ['Akun mahasiswa 22050034022 disuspend', '12 menit lalu'], ['Pengumuman "Jam operasional baru" diterbitkan', '16 menit lalu'], ['Meja A07 dinonaktifkan', '31 menit lalu']];
@endphp
<x-layouts.admin judul="Dashboard Analitik">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.statistik label="Tenant aktif" nilai="24" catatan="+2 bulan ini" />
        <x-admin.statistik label="Pesanan hari ini" nilai="1.284" catatan="+18,2% dari kemarin" />
        <x-admin.statistik label="Pendapatan hari ini" nilai="Rp18,4 jt" catatan="Hanya dari pesanan Selesai" nada="abu" />
        <x-admin.statistik label="Mahasiswa aktif" nilai="12.420" catatan="3 akun baru hari ini" />
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <section class="rounded-2xl bg-white p-5 ring-1 ring-line xl:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink">Tren pesanan hari ini</h2>
                <x-admin.badge nada="hijau">↑ 12,8%</x-admin.badge>
            </div>
            <div class="mt-6 flex h-44 items-end gap-2">
                @foreach ($tren as [$jam, $tinggi])
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <div class="w-full rounded-t-lg bg-gradient-to-t from-blue-500 to-navy" @style(['height: ' . $tinggi . '%']) title="{{ $jam }}"></div>
                        <span class="text-[9px] text-muted">{{ $jam }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-line">
            <h2 class="text-sm font-bold text-ink">Tenant terlaris</h2>
            <ol class="mt-4 divide-y divide-line">
                @foreach ($terlaris as $i => [$nama, $pesanan, $omzet])
                    <li class="flex items-center gap-3 py-3">
                        <span class="grid size-7 place-items-center rounded-lg bg-warn-bg text-xs font-bold text-warn">{{ $i + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $nama }}</p>
                            <p class="text-[11px] text-muted">{{ $pesanan }} pesanan</p>
                        </div>
                        <span class="text-sm font-bold text-navy">{{ $omzet }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <section class="rounded-2xl bg-white p-5 ring-1 ring-line xl:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink">Pesanan 7 hari terakhir</h2>
                <x-admin.badge nada="hijau">↑ 12,8%</x-admin.badge>
            </div>
            <div class="mt-6 flex h-44 items-end gap-3">
                @foreach ($minggu as [$hari, $tinggi])
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <div class="w-full rounded-t-lg bg-gradient-to-t from-blue-500 to-navy" @style(['height: ' . $tinggi . '%'])></div>
                        <span class="text-[10px] text-muted">{{ $hari }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-line">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink">Aktivitas terbaru</h2>
                <a href="{{ route('admin.log-aktivitas') }}" class="text-xs font-bold text-navy hover:underline">Lihat semua</a>
            </div>
            <ul class="mt-4 space-y-4">
                @foreach ($aktivitas as [$teks, $waktu])
                    <li class="flex gap-3">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-blue-500"></span>
                        <div><p class="text-sm text-ink">{{ $teks }}</p><p class="text-[11px] text-muted">{{ $waktu }}</p></div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.admin>