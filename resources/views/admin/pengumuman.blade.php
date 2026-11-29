@php
    $baris = [
        ['judul' => 'Jam operasional baru', 'isi' => 'Mulai Senin foodcourt buka pukul 07.00 sampai 17.00 WIB.', 'mulai' => '2026-11-20', 'selesai' => '2027-01-31'],
        ['judul' => 'Pemeliharaan area timur', 'isi' => 'Area timur ditutup sementara untuk perbaikan atap.', 'mulai' => '2026-12-05', 'selesai' => '2026-12-07'],
        ['judul' => 'Pendaftaran QR meja baru', 'isi' => 'QR meja telah diperbarui, scan ulang jika perlu.', 'mulai' => '', 'selesai' => ''],
    ];
@endphp
<x-layouts.admin judul="Pengumuman">
<div x-data="halamanPengumuman(@js($baris))">
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" placeholder="Cari judul pengumuman…" class="field-input !w-full sm:!w-72" aria-label="Cari pengumuman">
        <div class="flex gap-2">
            <button type="button" @click="f = 'semua'" :class="f === 'semua' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Semua</button>
            <button type="button" @click="f = 'Aktif'" :class="f === 'Aktif' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Aktif</button>
            <button type="button" @click="f = 'Terjadwal'" :class="f === 'Terjadwal' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Terjadwal</button>
            <button type="button" @click="f = 'Berakhir'" :class="f === 'Berakhir' ? 'bg-navy text-white' : 'bg-white text-ink/70 ring-1 ring-line'" class="rounded-full px-3.5 py-2 text-xs font-semibold">Berakhir</button>
        </div>
        <button type="button" @click="buka('form')" class="btn-primary !w-auto ml-auto px-5 !py-2.5">+ Buat Pengumuman</button>
    </div>

    <ul class="mt-4 space-y-3">
        <template x-for="r in tampil" :key="r.judul">
            <li class="flex flex-wrap items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-line">
                <span class="grid size-10 place-items-center rounded-xl bg-pill text-navy">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 16v-5a6 6 0 10-12 0v5l-2 2h16l-2-2zM10 21h4"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-ink" x-text="r.judul"></p>
                    <p class="truncate text-sm text-muted" x-text="r.isi"></p>
                    <p class="text-[11px] text-muted" x-text="'Periode tayang: ' + periode(r)"></p>
                </div>
                <span :class="kelasBadge(nada(r))" x-text="status(r)"></span>
                <div class="flex gap-3 text-xs font-bold text-navy">
                    <button type="button" @click="ubah(r)" class="hover:underline">Ubah</button>
                    <button type="button" @click="hapus(r)" class="text-danger hover:underline">Hapus</button>
                </div>
            </li>
        </template>
        <li x-show="tampil.length === 0" class="rounded-2xl bg-white p-10 text-center text-muted ring-1 ring-line">Belum ada pengumuman.</li>
    </ul>

    <x-admin.modal nama="form" judul="Pengumuman">
        <form @submit.prevent="simpan" novalidate class="space-y-3">
            <div><label class="field-label" for="p-judul">Judul</label><input id="p-judul" x-model="form.judul" placeholder="Tulis judul singkat" class="field-input" :class="{ 'is-invalid': galat.judul }"><p class="field-error" x-show="galat.judul" x-text="galat.judul" x-cloak></p></div>
            <div><label class="field-label" for="p-isi">Isi pengumuman</label><textarea id="p-isi" rows="3" x-model="form.isi" placeholder="Sampaikan informasi kepada pengguna…" class="field-input" :class="{ 'is-invalid': galat.isi }"></textarea><p class="field-error" x-show="galat.isi" x-text="galat.isi" x-cloak></p></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label" for="p-mulai">Tayang mulai <span class="font-normal text-muted">(opsional)</span></label><input id="p-mulai" type="date" x-model="form.mulai" class="field-input"></div>
                <div><label class="field-label" for="p-selesai">Tayang sampai <span class="font-normal text-muted">(opsional)</span></label><input id="p-selesai" type="date" x-model="form.selesai" class="field-input" :class="{ 'is-invalid': galat.selesai }"></div>
            </div>
            <p class="field-error" x-show="galat.selesai" x-text="galat.selesai" x-cloak></p>
            <button type="submit" class="btn-primary mt-2">Terbitkan</button>
        </form>
    </x-admin.modal>
</div>
</x-layouts.admin>