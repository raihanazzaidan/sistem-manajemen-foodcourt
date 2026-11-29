import Alpine from 'alpinejs';

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const DOMAIN_RE = /^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/;


const BADGE = {
    hijau: 'bg-success-bg text-success',
    kuning: 'bg-warn-bg text-warn',
    merah: 'bg-danger-bg text-danger',
    biru: 'bg-pill text-pill-text',
    abu: 'bg-line text-muted',
};
window.kelasBadge = (nada) => 'inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold ' + (BADGE[nada] || BADGE.abu);

/* Status pesanan sesuai state machine di rancangan sistem. */
window.NADA_STATUS = {
    'Menunggu Pembayaran': 'kuning', 'Menunggu Konfirmasi': 'kuning', 'Dibayar': 'biru', 'Diproses': 'biru',
    'Siap Diambil': 'hijau', 'Selesai': 'hijau', 'Tidak Diambil': 'abu', 'Kedaluwarsa': 'abu',
    'Dibatalkan': 'merah', 'Ditolak': 'merah', 'Menunggu Refund': 'kuning', 'Direfund': 'abu',
};

const acak = (n = 10) => {
    const c = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    return Array.from({ length: n }, () => c[Math.floor(Math.random() * c.length)]).join('');
};


const extend = (base, extra) => Object.defineProperties({}, {
    ...Object.getOwnPropertyDescriptors(base),
    ...Object.getOwnPropertyDescriptors(extra),
});

/* Dasar semua halaman daftar: cari, filter chip, modal, form. */
const daftar = (rows, cfg = {}) => ({
    rows,
    q: '',
    f: cfg.awal ?? 'semua',
    modal: null,
    form: {},
    galat: {},
    get tampil() {
        const q = this.q.trim().toLowerCase();
        return this.rows.filter((r) =>
            (this.f === 'semua' || String(r[cfg.kunci]) === this.f) &&
            (!q || (cfg.cari || []).some((k) => String(r[k]).toLowerCase().includes(q))));
    },
    hitung(nilai) { return this.rows.filter((r) => String(r[cfg.kunci]) === nilai).length; },
    buka(nama, data = {}) { this.form = { ...data }; this.galat = {}; this.modal = nama; },
    tutup() { this.modal = null; },
    toast(pesan) { window.dispatchEvent(new CustomEvent('toast', { detail: pesan })); },
    cekGalat(g) { this.galat = g; return Object.keys(g).length === 0; },
});

/* Kelola Tenant */
Alpine.data('halamanTenant', (rows) => extend(daftar(rows, { kunci: 'status', cari: ['id', 'toko', 'pemilik', 'lapak'] }), {
    sandi: '',
    simpan() {
        const f = this.form, g = {};
        if (!f.pemilik?.trim()) g.pemilik = 'Nama pemilik wajib diisi.';
        if (!EMAIL_RE.test(f.email || '')) g.email = 'Isi alamat email yang valid.';
        if (!f.toko?.trim()) g.toko = 'Nama toko wajib diisi.';
        if (!f.kategori) g.kategori = 'Pilih kategori.';
        if (!f.lapak?.trim()) g.lapak = 'Nomor lapak wajib diisi.';
        if (!this.cekGalat(g)) return;

        if (f.id) {
            Object.assign(this.rows.find((r) => r.id === f.id), { toko: f.toko, pemilik: f.pemilik, email: f.email, kategori: f.kategori, lapak: f.lapak });
            this.tutup(); this.toast('Data tenant diperbarui.');
        } else {
            const id = 'TEN-' + String(this.rows.length + 1).padStart(3, '0');
            this.rows.unshift({ id, toko: f.toko, pemilik: f.pemilik, email: f.email, kategori: f.kategori, lapak: f.lapak, rating: '-', status: 'Aktif' });
            this.sandi = acak();
            this.modal = 'sandi';
        }
    },
    resetSandi(r) { this.sandi = acak(); this.form = { toko: r.toko }; this.modal = 'sandi'; },
    ubahStatus(r) { r.status = r.status === 'Aktif' ? 'Nonaktif' : 'Aktif'; this.toast(`${r.toko} ${r.status === 'Aktif' ? 'diaktifkan' : 'dinonaktifkan'}.`); },
    hapus(r) { this.rows = this.rows.filter((x) => x !== r); this.toast(`${r.toko} dipindahkan ke Pemulihan Data.`); },
}));

/* Kelola Mahasiswa */
Alpine.data('halamanMahasiswa', (rows) => extend(daftar(rows, { kunci: 'status', cari: ['nim', 'nama', 'email'] }), {
    ubahStatus(r) { r.status = r.status === 'Aktif' ? 'Suspend' : 'Aktif'; this.toast(`Akun ${r.nama} ${r.status === 'Aktif' ? 'diaktifkan kembali' : 'disuspend'}.`); },
}));

/* Kelola Meja  */
Alpine.data('halamanMeja', (rows) => extend(daftar(rows, { kunci: 'aktif', cari: ['nomor', 'lokasi'] }), {
    simpan() {
        const f = this.form, g = {};
        if (!f.nomor?.trim()) g.nomor = 'Nomor meja wajib diisi.';
        else if (this.rows.some((r) => r.nomor.toLowerCase() === f.nomor.trim().toLowerCase() && r.nomor !== f.asal)) g.nomor = 'Nomor meja sudah dipakai.';
        if (!f.lokasi?.trim()) g.lokasi = 'Lokasi wajib diisi.';
        if (!this.cekGalat(g)) return;
        if (f.asal) Object.assign(this.rows.find((r) => r.nomor === f.asal), { nomor: f.nomor.trim(), lokasi: f.lokasi.trim() });
        else this.rows.push({ nomor: f.nomor.trim(), lokasi: f.lokasi.trim(), aktif: 'true' });
        this.tutup(); this.toast(f.asal ? 'Meja diperbarui.' : 'Meja ditambahkan.');
    },
    ubahAktif(r) { r.aktif = r.aktif === 'true' ? 'false' : 'true'; this.toast(`Meja ${r.nomor} ${r.aktif === 'true' ? 'diaktifkan' : 'dinonaktifkan'}.`); },
    hapus(r) { this.rows = this.rows.filter((x) => x !== r); this.toast(`Meja ${r.nomor} dipindahkan ke Pemulihan Data.`); },
    alamat(r) { return 'https://foodcourt.unesa.ac.id/?meja=' + encodeURIComponent(r.nomor); },
    /* Pratinjau pola QR (bukan QR asli; QR asli dibuat backend). */
    pola(r) {
        const n = 21, seed = [...r.nomor].reduce((a, c) => a + c.charCodeAt(0), 7), out = [];
        const finder = (x, y) => (x < 7 && y < 7) || (x > 13 && y < 7) || (x < 7 && y > 13);
        const kotak = (x, y) => { const d = Math.max(Math.abs((x % 14 > 6 ? x - 14 : x) - 3), Math.abs((y > 13 ? y - 14 : y) - 3)); return d === 3 || d <= 1; };
        for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) out.push(finder(x, y) ? kotak(x, y) : ((x * 7 + y * 13 + seed) % 3 === 0));
        return out;
    },
}));

/* Pemantauan Pesanan */
Alpine.data('halamanPesanan', (rows) => extend(daftar(rows, { kunci: 'status', cari: ['kode', 'tenant'] }), {
    tenant: 'semua',
    tgl: '',
    get tampil() {
        const q = this.q.trim().toLowerCase();
        return this.rows.filter((r) =>
            (this.f === 'semua' || r.status === this.f) &&
            (this.tenant === 'semua' || r.tenant === this.tenant) &&
            (!this.tgl || r.tgl === this.tgl) &&
            (!q || r.kode.toLowerCase().includes(q) || r.tenant.toLowerCase().includes(q)));
    },
    get daftarTenant() { return [...new Set(this.rows.map((r) => r.tenant))]; },
    get daftarStatus() { return Object.keys(window.NADA_STATUS); },
    rupiah: (n) => 'Rp' + Number(n).toLocaleString('id-ID'),
}));

/*  Pengumuman */
Alpine.data('halamanPengumuman', (rows) => extend(daftar(rows, { kunci: 'status', cari: ['judul', 'isi'] }), {
    hariIni: new Date().toISOString().slice(0, 10),
    status(r) {
        if (r.mulai && r.mulai > this.hariIni) return 'Terjadwal';
        if (r.selesai && r.selesai < this.hariIni) return 'Berakhir';
        return 'Aktif';
    },
    get tampil() {
        const q = this.q.trim().toLowerCase();
        return this.rows.filter((r) => (this.f === 'semua' || this.status(r) === this.f) &&
            (!q || r.judul.toLowerCase().includes(q) || r.isi.toLowerCase().includes(q)));
    },
    nada(r) { return { Aktif: 'hijau', Terjadwal: 'kuning', Berakhir: 'abu' }[this.status(r)]; },
    periode(r) { return r.mulai || r.selesai ? `${r.mulai || 'sekarang'} s/d ${r.selesai || 'tanpa batas'}` : 'Tayang terus'; },
    simpan() {
        const f = this.form, g = {};
        if (!f.judul?.trim()) g.judul = 'Judul wajib diisi.';
        if (!f.isi?.trim()) g.isi = 'Isi pengumuman wajib diisi.';
        if (f.mulai && f.selesai && f.selesai < f.mulai) g.selesai = 'Tanggal selesai harus setelah tanggal mulai.';
        if (!this.cekGalat(g)) return;
        const data = { judul: f.judul.trim(), isi: f.isi.trim(), mulai: f.mulai || '', selesai: f.selesai || '' };
        if (f.ref) Object.assign(f.ref, data); else this.rows.unshift({ ...data });
        this.tutup(); this.toast(f.ref ? 'Pengumuman diperbarui.' : 'Pengumuman diterbitkan.');
    },
    ubah(r) { this.buka('form', { ...r, ref: r }); },
    hapus(r) { this.rows = this.rows.filter((x) => x !== r); this.toast('Pengumuman dipindahkan ke Pemulihan Data.'); },
}));

/* Domain Email */
Alpine.data('halamanDomain', (rows) => extend(daftar(rows, { kunci: 'aktif', cari: ['domain', 'ket'] }), {
    simpan() {
        const d = (this.form.domain || '').trim().toLowerCase().replace(/^@/, ''), g = {};
        if (!DOMAIN_RE.test(d)) g.domain = 'Format domain tidak valid, contoh: mhs.unesa.ac.id';
        else if (this.rows.some((r) => r.domain === d && r !== this.form.ref)) g.domain = 'Domain sudah ada dalam daftar.';
        if (!this.cekGalat(g)) return;
        if (this.form.ref) this.form.ref.domain = d;
        else this.rows.push({ domain: d, ket: this.form.ket || 'Domain tambahan', aktif: this.form.aktif ? 'true' : 'false' });
        this.tutup(); this.toast('Domain disimpan.');
    },
    ubah(r) { this.buka('form', { domain: r.domain, ref: r }); },
    ubahAktif(r) { r.aktif = r.aktif === 'true' ? 'false' : 'true'; this.toast(`@${r.domain} ${r.aktif === 'true' ? 'diaktifkan' : 'dinonaktifkan'}.`); },
}));

/* Log Aktivitas */
Alpine.data('halamanLog', (rows) => extend(daftar(rows, { kunci: 'jenis', cari: ['pengguna', 'aktivitas', 'objek'] }), {
    pengguna: 'semua',
    tgl: '',
    get daftarPengguna() { return [...new Set(this.rows.map((r) => r.pengguna))]; },
    get tampil() {
        const q = this.q.trim().toLowerCase();
        return this.rows.filter((r) =>
            (this.f === 'semua' || r.jenis === this.f) &&
            (this.pengguna === 'semua' || r.pengguna === this.pengguna) &&
            (!this.tgl || r.tgl === this.tgl) &&
            (!q || r.aktivitas.toLowerCase().includes(q) || r.objek.toLowerCase().includes(q)));
    },
}));

/* Pemulihan Data  */
Alpine.data('halamanPemulihan', (rows) => extend(daftar(rows, { kunci: 'jenis', cari: ['nama', 'oleh'] }), {
    pulihkan(r) { this.rows = this.rows.filter((x) => x !== r); this.toast(`${r.jenis} "${r.nama}" berhasil dipulihkan.`); },
}));