@php
    $baris = [
        ['id' => 'TEN-001', 'toko' => 'Warung Cak Man', 'pemilik' => 'Cak Man', 'email' => 'cakman@gmail.com', 'kategori' => 'Makanan Berat', 'lapak' => 'A-04', 'rating' => '4,8', 'status' => 'Aktif'],
        ['id' => 'TEN-002', 'toko' => 'Soto Bu Ning', 'pemilik' => 'Ning Rahayu', 'email' => 'buning@gmail.com', 'kategori' => 'Bakso & Mi', 'lapak' => 'A-06', 'rating' => '4,7', 'status' => 'Aktif'],
        ['id' => 'TEN-003', 'toko' => 'Kopi Rektorat', 'pemilik' => 'Rudi Hartono', 'email' => 'kopirektorat@gmail.com', 'kategori' => 'Minuman', 'lapak' => 'B-02', 'rating' => '4,9', 'status' => 'Aktif'],
        ['id' => 'TEN-004', 'toko' => 'Kedai Mie 45', 'pemilik' => 'Dewi Sartika', 'email' => 'mie45@gmail.com', 'kategori' => 'Bakso & Mi', 'lapak' => 'B-05', 'rating' => '4,5', 'status' => 'Nonaktif'],
    ];
    $kategori = ['Makanan Indonesia', 'Makanan Berat', 'Bakso & Mi', 'Minuman', 'Snack & Camilan', 'Dessert'];
@endphp
<x-layouts.admin judul="Kelola Tenant">
<div x-data="halamanTenant(@js($baris))">

    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari tenant, pemilik, atau lapak…" class="field-input !w-full sm:!w-72" aria-label="Cari tenant">
        <div class="flex gap-2">
            <button type="button" @click="f = 'semua'" :class="f === 'semua' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Semua <span x-text="rows.length"></span></button>
            <button type="button" @click="f = 'Aktif'" :class="f === 'Aktif' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Aktif <span x-text="hitung('Aktif')"></span></button>
            <button type="button" @click="f = 'Nonaktif'" :class="f === 'Nonaktif' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Nonaktif <span x-text="hitung('Nonaktif')"></span></button>
        </div>
        <button type="button" @click="buka('form')" class="btn-primary !w-auto ml-auto px-5 !py-2.5">+ Tambah Tenant</button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wide text-muted">
                <tr class="border-b border-line"><th class="p-4">ID</th><th class="p-4">Nama tenant</th><th class="p-4">Lapak</th><th class="p-4">Rating</th><th class="p-4">Status</th><th class="p-4 text-right">Aksi</th></tr>
            </thead>
            <tbody>
                <template x-for="r in tampil" :key="r.id">
                    <tr class="border-b border-line last:border-0">
                        <td class="p-4 text-muted" x-text="r.id"></td>
                        <td class="p-4"><p class="font-semibold text-ink" x-text="r.toko"></p><p class="text-xs text-muted" x-text="r.pemilik + ' · ' + r.email"></p></td>
                        <td class="p-4" x-text="r.lapak"></td>
                        <td class="p-4" x-text="r.rating"></td>
                        <td class="p-4"><span :class="kelasBadge(r.status === 'Aktif' ? 'hijau' : 'kuning')" x-text="r.status"></span></td>
                        <td class="p-4">
                            <div class="flex flex-wrap justify-end gap-3 text-xs font-bold text-navy">
                                <button type="button" @click="buka('form', r)" class="hover:underline">Ubah</button>
                                <button type="button" @click="resetSandi(r)" class="hover:underline">Reset password</button>
                                <button type="button" @click="ubahStatus(r)" class="hover:underline" x-text="r.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                <button type="button" @click="hapus(r)" class="text-danger hover:underline">Hapus</button>
                            </div>
                        </td>
                    </tr>
                </template>
                <tr x-show="tampil.length === 0"><td colspan="6" class="p-10 text-center text-muted">Tidak ada tenant yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 rounded-xl bg-pill px-4 py-3 text-xs text-pill-text">Akun tenant hanya dibuat oleh admin. Tenant wajib mengganti password saat login pertama. Data yang dihapus dapat dipulihkan di menu Pemulihan Data.</p>

    {{-- Tambah / ubah tenant --}}
    <x-admin.modal nama="form" judul="Data Tenant">
        <form @submit.prevent="simpan" novalidate class="space-y-3">
            <div><label class="field-label" for="t-pemilik">Nama pemilik</label><input id="t-pemilik" x-model="form.pemilik" class="field-input" :class="{ 'is-invalid': galat.pemilik }"><p class="field-error" x-show="galat.pemilik" x-text="galat.pemilik" x-cloak></p></div>
            <div><label class="field-label" for="t-email">Email akun tenant</label><input id="t-email" type="email" x-model="form.email" class="field-input" :class="{ 'is-invalid': galat.email }"><p class="field-error" x-show="galat.email" x-text="galat.email" x-cloak></p></div>
            <div><label class="field-label" for="t-toko">Nama toko</label><input id="t-toko" x-model="form.toko" class="field-input" :class="{ 'is-invalid': galat.toko }"><p class="field-error" x-show="galat.toko" x-text="galat.toko" x-cloak></p></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label" for="t-kat">Kategori</label>
                    <select id="t-kat" x-model="form.kategori" class="field-input" :class="{ 'is-invalid': galat.kategori }"><option value="">Pilih</option>@foreach ($kategori as $k)<option>{{ $k }}</option>@endforeach</select>
                    <p class="field-error" x-show="galat.kategori" x-text="galat.kategori" x-cloak></p></div>
                <div><label class="field-label" for="t-lapak">Nomor lapak</label><input id="t-lapak" x-model="form.lapak" placeholder="A-04" class="field-input" :class="{ 'is-invalid': galat.lapak }"><p class="field-error" x-show="galat.lapak" x-text="galat.lapak" x-cloak></p></div>
            </div>
            <button type="submit" class="btn-primary mt-2" x-text="form.id ? 'Simpan Perubahan' : 'Buat Akun Tenant'"></button>
        </form>
    </x-admin.modal>

    {{-- Password sementara --}}
    <x-admin.modal nama="sandi" judul="Password Sementara">
        <p class="text-sm text-muted">Berikan password ini ke pemilik <b class="text-ink" x-text="form.toko"></b>. Tenant wajib menggantinya saat login pertama.</p>
        <p class="mt-4 rounded-xl bg-surface p-4 text-center font-mono text-xl font-bold tracking-widest text-navy" x-text="sandi"></p>
        <button type="button" @click="tutup()" class="btn-primary mt-4">Selesai</button>
    </x-admin.modal>
</div>
</x-layouts.admin>