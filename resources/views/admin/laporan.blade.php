@php
    $data = [
        'hari' => ['pesanan' => '1.198', 'omzet' => 'Rp18,4 jt', 'rata' => 'Rp15.360', 'rating' => '4,7', 'tenant' => [['Warung Cak Man', 243, 'Rp4,8 jt', '4,8'], ['Soto Bu Ning', 204, 'Rp4,1 jt', '4,7'], ['Kopi Rektorat', 166, 'Rp3,4 jt', '4,9'], ['Dapur Bu Siti', 151, 'Rp3,0 jt', '4,6']]],
        'minggu' => ['pesanan' => '7.940', 'omzet' => 'Rp121,6 jt', 'rata' => 'Rp15.310', 'rating' => '4,7', 'tenant' => [['Warung Cak Man', 1610, 'Rp31,9 jt', '4,8'], ['Soto Bu Ning', 1352, 'Rp27,2 jt', '4,7'], ['Kopi Rektorat', 1104, 'Rp22,5 jt', '4,9'], ['Dapur Bu Siti', 1003, 'Rp19,8 jt', '4,6']]],
        'bulan' => ['pesanan' => '33.870', 'omzet' => 'Rp518,2 jt', 'rata' => 'Rp15.300', 'rating' => '4,7', 'tenant' => [['Warung Cak Man', 6890, 'Rp136,5 jt', '4,8'], ['Soto Bu Ning', 5770, 'Rp116,0 jt', '4,7'], ['Kopi Rektorat', 4710, 'Rp95,9 jt', '4,9'], ['Dapur Bu Siti', 4280, 'Rp84,4 jt', '4,6']]],
    ];
@endphp
<x-layouts.admin judul="Laporan Foodcourt">
<div x-data="{ p: 'hari', d: @js($data), toast(m) { window.dispatchEvent(new CustomEvent('toast', { detail: m })) } }">
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex gap-2">
            <button type="button" @click="p = 'hari'" :class="p === 'hari' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Hari ini</button>
            <button type="button" @click="p = 'minggu'" :class="p === 'minggu' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">7 hari</button>
            <button type="button" @click="p = 'bulan'" :class="p === 'bulan' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Bulan ini</button>
        </div>
        <div class="ml-auto flex gap-2">
            <button type="button" @click="toast('Laporan PDF diunduh (simulasi).')" class="btn-ghost">Ekspor PDF</button>
            <button type="button" @click="toast('Laporan Excel diunduh (simulasi).')" class="btn-ghost">Ekspor Excel</button>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 ring-1 ring-line"><p class="text-xs text-muted">Pesanan selesai</p><p class="mt-2 text-3xl font-semibold text-navy" x-text="d[p].pesanan"></p></div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-line"><p class="text-xs text-muted">Pendapatan</p><p class="mt-2 text-3xl font-semibold text-navy" x-text="d[p].omzet"></p></div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-line"><p class="text-xs text-muted">Rata-rata per pesanan</p><p class="mt-2 text-3xl font-semibold text-navy" x-text="d[p].rata"></p></div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-line"><p class="text-xs text-muted">Rating rata-rata</p><p class="mt-2 text-3xl font-semibold text-navy" x-text="d[p].rating"></p></div>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">Tenant</th><th class="p-4">Pesanan selesai</th><th class="p-4">Pendapatan</th><th class="p-4">Rating</th></tr>
            </thead>
            <tbody>
                <template x-for="t in d[p].tenant" :key="t[0]">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4 font-semibold text-ink" x-text="t[0]"></td>
                        <td class="p-4" x-text="t[1].toLocaleString('id-ID')"></td>
                        <td class="p-4 font-semibold text-navy" x-text="t[2]"></td>
                        <td class="p-4" x-text="t[3]"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-muted">Pendapatan dihitung hanya dari pesanan berstatus Selesai. Seluruh waktu memakai WIB.</p>
</div>
</x-layouts.admin>