# Sistem Manajemen Foodcourt UNESA

Aplikasi web terintegrasi untuk operasional pemesanan makanan dan minuman di Foodcourt Universitas Negeri Surabaya (UNESA). Dibangun menggunakan **Laravel 13**, **Inertia.js**, **Vue 3**, dan **Tailwind CSS v4** dengan alur transaksi lintas tiga peran (**Mahasiswa**, **Tenant/Penjual**, dan **Admin**).

## Fitur Utama

- **Portal Mahasiswa:** Katalog stan & menu real-time, keranjang multi-stan, pilihan _dine-in_ (pilih meja) atau _take-away_, pembayaran QRIS dinamis (**Midtrans** / **iPaymu**), pelacakan status pesanan, riwayat transaksi, dan pengajuan _refund_.
- **Dashboard Tenant (Penjual):** Manajemen menu & stok, pengaturan jam operasional & status buka/tutup outlet, antrean pesanan _online_ & input pesanan _walk-in_, rekap pendapatan, serta pengajuan pencairan dana (_settlement_).
- **Dashboard Admin:** Persetujuan pendaftaran tenant baru & verifikasi rekening, manajemen master meja & cetak QR meja, pengaturan domain email mahasiswa (`@mhs.unesa.ac.id`), pengaturan payment gateway, persetujuan _refund_ & _settlement_, pemulihan data terhapus (_soft deletes_), serta log aktivitas audit.

## Prasyarat Sistem

- **PHP** `8.5` (ekstensi: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `bcmath`, `intl`)
- **Composer**
- **Node.js** dan **npm**
- **MariaDB**
- **Kredensial Google Cloud Console** (Client ID & Client Secret)
- **Kredensial iPaymu** (Virtual Account & API Key)

## Instalasi Lokal

1. **Clone repositori dan masuk ke direktori proyek:**
    ```bash
    git clone <url-repositori>
    cd sistem-manajemen-foodcourt
    ```
