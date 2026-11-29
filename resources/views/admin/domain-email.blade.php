@php
    $baris = [
        ['domain' => 'mhs.unesa.ac.id', 'ket' => 'Domain email mahasiswa (default)', 'aktif' => 'true'],
        ['domain' => 'unesa.ac.id', 'ket' => 'Staf dan pengelola', 'aktif' => 'true'],
        ['domain' => 'alumni.unesa.ac.id', 'ket' => 'Belum digunakan', 'aktif' => 'false'],
    ];
@endphp
<x-layouts.admin judul="Domain Email">
<div x-data="halamanDomain(@js($baris))">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-medium text-navy">Domain email yang diizinkan</h2>
            <p class="text-sm text-muted">Hanya email dengan domain aktif yang bisa mendaftar atau masuk sebagai mahasiswa.</p>
        </div>
        <button type="button" @click="buka('form', { aktif: true })" class="btn-primary !w-auto px-5 !py-2.5">+ Tambah Domain</button>
    </div>

    <ul class="mt-4 space-y-3">
        <template x-for="r in rows" :key="r.domain">
            <li class="flex flex-wrap items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-line">
                <span class="grid size-10 place-items-center rounded-xl bg-pill font-bold text-navy">@</span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-ink" x-text="r.domain"></p>
                    <p class="text-xs text-muted" x-text="r.ket"></p>
                </div>
                <span :class="kelasBadge(r.aktif === 'true' ? 'hijau' : 'abu')" x-text="r.aktif === 'true' ? 'Aktif' : 'Nonaktif'"></span>
                <button type="button" role="switch" :aria-checked="r.aktif === 'true'" @click="ubahAktif(r)" :class="r.aktif === 'true' ? 'bg-success' : 'bg-line'" class="relative h-6 w-11 rounded-full transition" :aria-label="'Aktifkan ' + r.domain">
                    <span :class="r.aktif === 'true' ? 'translate-x-5' : 'translate-x-0.5'" class="absolute left-0 top-0.5 size-5 rounded-full bg-white shadow transition"></span>
                </button>
                <button type="button" @click="ubah(r)" class="text-xs font-bold text-navy hover:underline">Ubah</button>
            </li>
        </template>
    </ul>

    <x-admin.modal nama="form" judul="Domain Email">
        <form @submit.prevent="simpan" novalidate class="space-y-3">
            <div><label class="field-label" for="d-domain">Nama domain</label><input id="d-domain" x-model="form.domain" placeholder="contoh.unesa.ac.id" class="field-input" :class="{ 'is-invalid': galat.domain }"><p class="field-error" x-show="galat.domain" x-text="galat.domain" x-cloak></p></div>
            <label class="flex items-center gap-2 text-sm" x-show="!form.ref"><input type="checkbox" x-model="form.aktif" class="size-4 accent-navy"> Aktifkan domain sekarang</label>
            <button type="submit" class="btn-primary mt-2">Simpan Domain</button>
        </form>
    </x-admin.modal>
</div>
</x-layouts.admin>