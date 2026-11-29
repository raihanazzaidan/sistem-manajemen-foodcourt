@php
    $baris = [
        ['kode' => 'ORD-0042', 'tenant' => 'Warung Cak Man', 'tipe' => 'Makan di tempat · Meja A07', 'total' => 32000, 'status' => 'Diproses', 'tgl' => '2026-11-29', 'waktu' => '12.42'],
        ['kode' => 'ORD-0041', 'tenant' => 'Soto Bu Ning', 'tipe' => 'Bungkus', 'total' => 18000, 'status' => 'Siap Diambil', 'tgl' => '2026-11-29', 'waktu' => '12.38'],
        ['kode' => 'ORD-0040', 'tenant' => 'Kopi Rektorat', 'tipe' => 'Bungkus', 'total' => 24000, 'status' => 'Selesai', 'tgl' => '2026-11-29', 'waktu' => '12.31'],
        ['kode' => 'ORD-0039', 'tenant' => 'Warung Cak Man', 'tipe' => 'Makan di tempat · Meja B02', 'total' => 27000, 'status' => 'Menunggu Konfirmasi', 'tgl' => '2026-11-29', 'waktu' => '12.28'],
        ['kode' => 'ORD-0038', 'tenant' => 'Dapur Bu Siti', 'tipe' => 'Bungkus', 'total' => 15000, 'status' => 'Menunggu Pembayaran', 'tgl' => '2026-11-29', 'waktu' => '12.25'],
        ['kode' => 'ORD-0037', 'tenant' => 'Soto Bu Ning', 'tipe' => 'Makan di tempat · Meja A03', 'total' => 21000, 'status' => 'Ditolak', 'tgl' => '2026-11-28', 'waktu' => '19.10'],
        ['kode' => 'ORD-0036', 'tenant' => 'Kopi Rektorat', 'tipe' => 'Bungkus', 'total' => 12000, 'status' => 'Kedaluwarsa', 'tgl' => '2026-11-28', 'waktu' => '18.02'],
        ['kode' => 'ORD-0035', 'tenant' => 'Dapur Bu Siti', 'tipe' => 'Bungkus', 'total' => 16000, 'status' => 'Menunggu Refund', 'tgl' => '2026-11-28', 'waktu' => '16.44'],
    ];
@endphp
<x-layouts.admin judul="Pemantauan Pesanan">
<div x-data="halamanPesanan(@js($baris))">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.statistik label="Pesanan masuk" nilai="1.284" />
        <x-admin.statistik label="Sedang diproses" nilai="42" />
        <x-admin.statistik label="Selesai" nilai="1.198" />
        <x-admin.statistik label="Dibatalkan / ditolak" nilai="44" />
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari kode pesanan atau tenant…" class="field-input !w-full sm:!w-64" aria-label="Cari pesanan">
        <select x-model="tenant" class="field-input !w-auto" aria-label="Filter tenant"><option value="semua">Semua tenant</option><template x-for="t in daftarTenant" :key="t"><option :value="t" x-text="t"></option></template></select>
        <select x-model="f" class="field-input !w-auto" aria-label="Filter status"><option value="semua">Semua status</option><template x-for="s in daftarStatus" :key="s"><option :value="s" x-text="s"></option></template></select>
        <input type="date" x-model="tgl" class="field-input !w-auto" aria-label="Filter tanggal">
        <button type="button" @click="toast('Data pesanan diekspor (simulasi).')" class="btn-ghost ml-auto">Ekspor Data</button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">Kode</th><th class="p-4">Tenant</th><th class="p-4">Tipe</th><th class="p-4">Total</th><th class="p-4">Status</th><th class="p-4">Waktu</th></tr>
            </thead>
            <tbody>
                <template x-for="r in tampil" :key="r.kode">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4 font-semibold text-navy" x-text="r.kode"></td>
                        <td class="p-4" x-text="r.tenant"></td>
                        <td class="p-4 text-muted" x-text="r.tipe"></td>
                        <td class="p-4" x-text="rupiah(r.total)"></td>
                        <td class="p-4"><span :class="kelasBadge(NADA_STATUS[r.status])" x-text="r.status"></span></td>
                        <td class="p-4 text-muted" x-text="r.tgl.split('-').reverse().join('/') + ', ' + r.waktu"></td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="6" class="p-10 text-center text-muted">Tidak ada pesanan yang cocok dengan filter.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-muted">Admin hanya memantau. Verifikasi pembayaran dan pembatalan dilakukan oleh tenant.</p>
</div>
</x-layouts.admin>