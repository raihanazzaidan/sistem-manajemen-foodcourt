@php
    $baris = [
        ['nim' => '22050034001', 'nama' => 'Raka Pratama', 'email' => 'raka.22001@mhs.unesa.ac.id', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Teknik Informatika', 'status' => 'Aktif', 'terakhir' => '26 Nov 2026'],
        ['nim' => '22050034022', 'nama' => 'Nadia Putri', 'email' => 'nadia.22022@mhs.unesa.ac.id', 'fakultas' => 'Fakultas Ekonomika', 'prodi' => 'Manajemen', 'status' => 'Suspend', 'terakhir' => '25 Nov 2026'],
        ['nim' => '21050034110', 'nama' => 'Dimas Aji', 'email' => 'dimas.21110@mhs.unesa.ac.id', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Sistem Informasi', 'status' => 'Aktif', 'terakhir' => '26 Nov 2026'],
        ['nim' => '23050034055', 'nama' => 'Salsa Maharani', 'email' => 'salsa.23055@mhs.unesa.ac.id', 'fakultas' => 'Fakultas Bahasa', 'prodi' => 'Sastra Inggris', 'status' => 'Aktif', 'terakhir' => '24 Nov 2026'],
    ];
@endphp
<x-layouts.admin judul="Kelola Mahasiswa">
<div x-data="halamanMahasiswa(@js($baris))">
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari nama, NIM, atau email…" class="field-input !w-full sm:!w-80" aria-label="Cari mahasiswa">
        <div class="flex gap-2">
            <button type="button" @click="f = 'semua'" :class="f === 'semua' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Semua status</button>
            <button type="button" @click="f = 'Aktif'" :class="f === 'Aktif' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Aktif <span x-text="hitung('Aktif')"></span></button>
            <button type="button" @click="f = 'Suspend'" :class="f === 'Suspend' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Suspend <span x-text="hitung('Suspend')"></span></button>
        </div>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">NIM</th><th class="p-4">Nama</th><th class="p-4">Fakultas / Prodi</th><th class="p-4">Status</th><th class="p-4">Terakhir aktif</th><th class="p-4 text-right">Aksi</th></tr>
            </thead>
            <tbody>
                <template x-for="r in tampil" :key="r.nim">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4 text-muted" x-text="r.nim"></td>
                        <td class="p-4"><p class="font-semibold text-ink" x-text="r.nama"></p><p class="text-xs text-muted" x-text="r.email"></p></td>
                        <td class="p-4"><p x-text="r.fakultas"></p><p class="text-xs text-muted" x-text="r.prodi"></p></td>
                        <td class="p-4"><span :class="kelasBadge(r.status === 'Aktif' ? 'hijau' : 'merah')" x-text="r.status"></span></td>
                        <td class="p-4 text-muted" x-text="r.terakhir"></td>
                        <td class="p-4"><div class="flex justify-end gap-3 text-xs font-bold text-navy">
                            <button type="button" @click="buka('detail', r)" class="hover:underline">Detail</button>
                            <button type="button" @click="ubahStatus(r)" :class="r.status === 'Aktif' ? 'text-danger' : ''" class="hover:underline" x-text="r.status === 'Aktif' ? 'Suspend' : 'Aktifkan'"></button>
                        </div></td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="6" class="p-10 text-center text-muted">Tidak ada mahasiswa yang cocok.</td></tr>
            </tbody>
        </table>
    </div>

    <x-admin.modal nama="detail" judul="Detail Mahasiswa">
        <dl class="grid grid-cols-3 gap-y-3 text-sm">
            <dt class="text-muted">Nama</dt><dd class="col-span-2 font-semibold" x-text="form.nama"></dd>
            <dt class="text-muted">NIM</dt><dd class="col-span-2" x-text="form.nim"></dd>
            <dt class="text-muted">Email</dt><dd class="col-span-2" x-text="form.email"></dd>
            <dt class="text-muted">Fakultas</dt><dd class="col-span-2" x-text="form.fakultas"></dd>
            <dt class="text-muted">Prodi</dt><dd class="col-span-2" x-text="form.prodi"></dd>
            <dt class="text-muted">Status</dt><dd class="col-span-2" x-text="form.status"></dd>
        </dl>
        <button type="button" @click="tutup()" class="btn-ghost mt-5 w-full">Tutup</button>
    </x-admin.modal>
</div>
</x-layouts.admin>