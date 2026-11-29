@php
    $baris = [
        ['jenis' => 'Tenant', 'nama' => 'Kedai Seblak Mbak Ayu', 'oleh' => 'Admin Foodcourt', 'tgl' => '27 Nov 2026'],
        ['jenis' => 'Mahasiswa', 'nama' => 'Bima Saputra (22050034099)', 'oleh' => 'Admin Foodcourt', 'tgl' => '26 Nov 2026'],
        ['jenis' => 'Menu', 'nama' => 'Es Teh Jumbo (Kopi Rektorat)', 'oleh' => 'Rudi Hartono', 'tgl' => '25 Nov 2026'],
        ['jenis' => 'Meja', 'nama' => 'Meja B09', 'oleh' => 'Admin Foodcourt', 'tgl' => '27 Nov 2026'],
        ['jenis' => 'Pengumuman', 'nama' => 'Libur akhir pekan', 'oleh' => 'Admin Foodcourt', 'tgl' => '20 Nov 2026'],
    ];
    $jenis = ['Tenant', 'Mahasiswa', 'Menu', 'Meja', 'Pengumuman'];
@endphp
<x-layouts.admin judul="Pemulihan Data">
<div x-data="halamanPemulihan(@js($baris))">
    <p class="mb-4 text-sm text-muted">Data yang dihapus tidak hilang permanen (soft delete). Admin dapat memulihkan data dari semua peran.</p>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari nama data…" class="field-input !w-full sm:!w-64" aria-label="Cari data terhapus">
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="f = 'semua'" :class="f === 'semua' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Semua <span x-text="rows.length"></span></button>
            @foreach ($jenis as $j)
                <button type="button" @click="f = '{{ $j }}'" :class="f === '{{ $j }}' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">{{ $j }}</button>
            @endforeach
        </div>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">Jenis</th><th class="p-4">Nama data</th><th class="p-4">Dihapus oleh</th><th class="p-4">Tanggal hapus</th><th class="p-4 text-right">Aksi</th></tr>
            </thead>
            <tbody>
                <template x-for="r in tampil" :key="r.jenis + r.nama">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4"><span :class="kelasBadge('biru')" x-text="r.jenis"></span></td>
                        <td class="p-4 font-semibold text-ink" x-text="r.nama"></td>
                        <td class="p-4 text-muted" x-text="r.oleh"></td>
                        <td class="p-4 text-muted" x-text="r.tgl"></td>
                        <td class="p-4 text-right"><button type="button" @click="pulihkan(r)" class="btn-ghost !px-4 !py-2 text-xs">Pulihkan</button></td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="5" class="p-10 text-center text-muted">Tidak ada data terhapus.</td></tr>
            </tbody>
        </table>
    </div>
</div>
</x-layouts.admin>