@php
    $baris = [
        ['nomor' => 'A01', 'lokasi' => 'Area jendela', 'aktif' => 'true'], ['nomor' => 'A02', 'lokasi' => 'Area jendela', 'aktif' => 'true'],
        ['nomor' => 'A03', 'lokasi' => 'Area jendela', 'aktif' => 'true'], ['nomor' => 'A04', 'lokasi' => 'Area tengah', 'aktif' => 'true'],
        ['nomor' => 'A05', 'lokasi' => 'Area tengah', 'aktif' => 'true'], ['nomor' => 'A06', 'lokasi' => 'Area tengah', 'aktif' => 'false'],
        ['nomor' => 'B01', 'lokasi' => 'Dekat pintu', 'aktif' => 'true'], ['nomor' => 'B02', 'lokasi' => 'Dekat pintu', 'aktif' => 'true'],
    ];
@endphp
<x-layouts.admin judul="Kelola Meja">
<div x-data="halamanMeja(@js($baris))">
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari nomor atau lokasi…" class="field-input !w-full sm:!w-72" aria-label="Cari meja">
        <div class="flex gap-2">
            <button type="button" @click="f = 'semua'" :class="f === 'semua' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Semua <span x-text="rows.length"></span></button>
            <button type="button" @click="f = 'true'" :class="f === 'true' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Aktif <span x-text="hitung('true')"></span></button>
            <button type="button" @click="f = 'false'" :class="f === 'false' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Nonaktif <span x-text="hitung('false')"></span></button>
        </div>
        <button type="button" @click="buka('form')" class="btn-primary !w-auto ml-auto px-5 !py-2.5">+ Tambah Meja</button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">Nomor meja</th><th class="p-4">Lokasi</th><th class="p-4">Aktif</th><th class="p-4 text-right">Aksi</th></tr>
            </thead>
            <tbody>
                <template x-for="r in tampil" :key="r.nomor">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4 font-bold text-navy" x-text="r.nomor"></td>
                        <td class="p-4" x-text="r.lokasi"></td>
                        <td class="p-4">
                            <button type="button" role="switch" :aria-checked="r.aktif === 'true'" @click="ubahAktif(r)" :class="r.aktif === 'true' ? 'bg-success' : 'bg-line'" class="relative h-6 w-11 rounded-full transition" :aria-label="'Aktifkan meja ' + r.nomor">
                                <span :class="r.aktif === 'true' ? 'translate-x-5' : 'translate-x-0.5'" class="absolute left-0 top-0.5 size-5 rounded-full bg-white shadow transition"></span>
                            </button>
                        </td>
                        <td class="p-4"><div class="flex justify-end gap-3 text-xs font-bold text-navy">
                            <button type="button" @click="buka('qr', r)" class="hover:underline">Cetak QR</button>
                            <button type="button" @click="buka('form', { ...r, asal: r.nomor })" class="hover:underline">Ubah</button>
                            <button type="button" @click="hapus(r)" class="text-danger hover:underline">Hapus</button>
                        </div></td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="4" class="p-10 text-center text-muted">Tidak ada meja yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 rounded-xl bg-pill px-4 py-3 text-xs text-pill-text">Sistem tidak mengelola status kosong atau terisi. Satu meja boleh dipakai banyak pesanan, dan QR hanya jalan pintas yang mengisi nomor meja otomatis.</p>

    <x-admin.modal nama="form" judul="Data Meja">
        <form @submit.prevent="simpan" novalidate class="space-y-3">
            <div><label class="field-label" for="m-nomor">Nomor meja</label><input id="m-nomor" x-model="form.nomor" placeholder="A07" class="field-input" :class="{ 'is-invalid': galat.nomor }"><p class="field-error" x-show="galat.nomor" x-text="galat.nomor" x-cloak></p></div>
            <div><label class="field-label" for="m-lokasi">Lokasi</label><input id="m-lokasi" x-model="form.lokasi" placeholder="Area tengah" class="field-input" :class="{ 'is-invalid': galat.lokasi }"><p class="field-error" x-show="galat.lokasi" x-text="galat.lokasi" x-cloak></p></div>
            <button type="submit" class="btn-primary mt-2">Simpan</button>
        </form>
    </x-admin.modal>

    <x-admin.modal nama="qr" judul="QR Meja" lebar="max-w-sm">
        <div class="text-center">
            <div class="mx-auto grid w-48 gap-0 rounded-xl border border-line bg-white p-3" style="grid-template-columns: repeat(21, 1fr)">
                <template x-for="(sel, i) in pola(form)" :key="i"><i :class="sel ? 'bg-ink' : 'bg-white'" class="block aspect-square"></i></template>
            </div>
            <p class="mt-3 text-lg font-bold text-navy" x-text="'MEJA ' + form.nomor"></p>
            <p class="break-all text-[11px] text-muted" x-text="alamat(form)"></p>
            <p class="mt-2 text-[11px] text-muted">Pratinjau pola. QR asli dibuat oleh backend.</p>
            <button type="button" @click="window.print()" class="btn-primary mt-4">Cetak</button>
        </div>
    </x-admin.modal>
</div>
</x-layouts.admin>