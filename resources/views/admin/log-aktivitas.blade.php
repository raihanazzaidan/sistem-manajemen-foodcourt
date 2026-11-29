@php
    $baris = [
        ['pengguna' => 'Admin Foodcourt', 'peran' => 'Admin', 'aktivitas' => 'Membuat akun tenant TEN-004', 'objek' => 'Tenant', 'jenis' => 'Tambah', 'tgl' => '2026-11-29', 'waktu' => '12.33'],
        ['pengguna' => 'Cak Man', 'peran' => 'Tenant', 'aktivitas' => 'Mengubah harga menu Nasi Pecel', 'objek' => 'Menu', 'jenis' => 'Ubah', 'tgl' => '2026-11-29', 'waktu' => '12.20'],
        ['pengguna' => 'Admin Foodcourt', 'peran' => 'Admin', 'aktivitas' => 'Menonaktifkan meja A06', 'objek' => 'Meja', 'jenis' => 'Ubah', 'tgl' => '2026-11-29', 'waktu' => '12.16'],
        ['pengguna' => 'Admin Foodcourt', 'peran' => 'Admin', 'aktivitas' => 'Menerbitkan pengumuman jam operasional', 'objek' => 'Pengumuman', 'jenis' => 'Tambah', 'tgl' => '2026-11-29', 'waktu' => '11.52'],
        ['pengguna' => 'Raka Pratama', 'peran' => 'Mahasiswa', 'aktivitas' => 'Login ke aplikasi', 'objek' => 'Akun', 'jenis' => 'Login', 'tgl' => '2026-11-28', 'waktu' => '19.05'],
        ['pengguna' => 'Admin Foodcourt', 'peran' => 'Admin', 'aktivitas' => 'Memulihkan menu Es Teh Jumbo', 'objek' => 'Menu', 'jenis' => 'Pulihkan', 'tgl' => '2026-11-28', 'waktu' => '15.40'],
        ['pengguna' => 'Admin Foodcourt', 'peran' => 'Admin', 'aktivitas' => 'Menghapus meja B09', 'objek' => 'Meja', 'jenis' => 'Hapus', 'tgl' => '2026-11-27', 'waktu' => '10.12'],
    ];
@endphp
<x-layouts.admin judul="Log Aktivitas">
<div x-data="halamanLog(@js($baris))">
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari aktivitas atau objek…" class="field-input !w-full sm:!w-64" aria-label="Cari aktivitas">
        <select x-model="pengguna" class="field-input !w-auto" aria-label="Filter pengguna"><option value="semua">Semua pengguna</option><template x-for="p in daftarPengguna" :key="p"><option :value="p" x-text="p"></option></template></select>
        <select x-model="f" class="field-input !w-auto" aria-label="Filter jenis aksi"><option value="semua">Semua aksi</option><option>Tambah</option><option>Ubah</option><option>Hapus</option><option>Pulihkan</option><option>Login</option></select>
        <input type="date" x-model="tgl" class="field-input !w-auto" aria-label="Filter tanggal">
        <button type="button" @click="toast('Log aktivitas diekspor (simulasi).')" class="btn-ghost ml-auto">Ekspor Log</button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">Pengguna</th><th class="p-4">Aktivitas</th><th class="p-4">Objek</th><th class="p-4">Aksi</th><th class="p-4">Waktu</th></tr>
            </thead>
            <tbody>
                <template x-for="(r, i) in tampil" :key="i">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4"><p class="font-semibold text-ink" x-text="r.pengguna"></p><p class="text-xs text-muted" x-text="r.peran"></p></td>
                        <td class="p-4" x-text="r.aktivitas"></td>
                        <td class="p-4 text-muted" x-text="r.objek"></td>
                        <td class="p-4"><span :class="kelasBadge({ Tambah: 'hijau', Ubah: 'biru', Hapus: 'merah', Pulihkan: 'kuning', Login: 'abu' }[r.jenis])" x-text="r.jenis"></span></td>
                        <td class="p-4 text-muted" x-text="r.tgl.split('-').reverse().join('/') + ', ' + r.waktu"></td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="5" class="p-10 text-center text-muted">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 rounded-xl bg-pill px-4 py-3 text-xs text-pill-text">Log audit tidak dapat diubah. Seluruh aktivitas admin, tenant, dan mahasiswa tercatat untuk keamanan dan kepatuhan sistem.</p>
</div>
</x-layouts.admin>