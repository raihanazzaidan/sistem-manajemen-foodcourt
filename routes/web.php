<?php

use App\Http\Controllers\Admin\InertiaDashboardController;
use App\Http\Controllers\Admin\InertiaMahasiswaController;
use App\Http\Controllers\Admin\InertiaPengumumanController;
use App\Http\Controllers\Admin\InertiaPesananController;
use App\Http\Controllers\Admin\InertiaTenantController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\PendaftaranTenantController;
use App\Http\Controllers\WebAuthController;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');
});

Route::redirect('/', '/masuk');

// Frontend login dan registrasi
Route::view('/masuk', 'autentikasi.masuk')->name('login');
Route::post('/masuk', [WebAuthController::class, 'login'])->name('login.attempt');
Route::post('/keluar', [WebAuthController::class, 'logout'])->name('logout');
Route::get('/daftar-stand', [PendaftaranTenantController::class, 'create'])->name('daftar.penjual');
Route::post('/daftar-stand', [PendaftaranTenantController::class, 'store'])->name('daftar.penjual.store');
Route::post('/daftar-stand/{kodePendaftaran}/perbarui', [PendaftaranTenantController::class, 'updateRevision'])->name('daftar.penjual.update');

Route::get('/status-pendaftaran/{kode?}', [PendaftaranTenantController::class, 'status'])
    ->name('penjual.status-pendaftaran');

// Frontend dashboard admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::redirect('/', '/admin/dashboard');

        // Dashboard & Manajemen Tenant
        Route::get('/dashboard', InertiaDashboardController::class)->name('dashboard');
        Route::get('/tenant', [InertiaTenantController::class, 'index'])->name('tenant');
        Route::put('/tenant/{stan}', [InertiaTenantController::class, 'update'])->name('tenant.update');
        Route::patch('/tenant/{stan}/status', [InertiaTenantController::class, 'toggleStatus'])->name('tenant.toggle-status');
        Route::patch('/tenant/{stan}/rekening/verifikasi', [InertiaTenantController::class, 'verifyBankAccount'])->name('tenant.verify-bank');
        Route::post('/tenant/{stan}/reset-password', [InertiaTenantController::class, 'resetPassword'])->name('tenant.reset-password');
        Route::patch('/pengajuan-tenant/{application}/rekening/verifikasi', [InertiaTenantController::class, 'verifyApplicationBankAccount'])->name('pengajuan-tenant.verify-bank');
        Route::patch('/pengajuan-tenant/{application}/rekening/revisi', [InertiaTenantController::class, 'requestApplicationBankRevision'])->name('pengajuan-tenant.revise-bank');
        Route::post('/pengajuan-tenant/{application}/setujui', [InertiaTenantController::class, 'approveApplication'])->name('pengajuan-tenant.approve');
        Route::patch('/pengajuan-tenant/{application}/keputusan', [InertiaTenantController::class, 'decideApplication'])->name('pengajuan-tenant.decide');
        Route::get('/meja', fn () => Inertia::render('Admin/Meja'))->name('meja');
        Route::get('/mahasiswa', [InertiaMahasiswaController::class, 'index'])->name('mahasiswa');
        Route::patch('/mahasiswa/{mahasiswa}/status', [InertiaMahasiswaController::class, 'toggleStatus'])->name('mahasiswa.toggle-status');
        Route::get('/pesanan', InertiaPesananController::class)->name('pesanan');
        Route::get('/pembayaran', fn () => Inertia::render('Admin/PengaturanPembayaran'))->name('pembayaran');
        Route::get('/pengumuman', [InertiaPengumumanController::class, 'index'])->name('pengumuman');
        Route::post('/pengumuman', [InertiaPengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{pengumuman}', [InertiaPengumumanController::class, 'update'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [InertiaPengumumanController::class, 'destroy'])->name('pengumuman.destroy');
        Route::get('/log-aktivitas', fn () => Inertia::render('Admin/LogAktivitas'))->name('log-aktivitas');
        Route::get('/pemulihan', fn () => Inertia::render('Admin/Pemulihan'))->name('pemulihan');
        Route::get('/laporan', fn () => Inertia::render('Admin/Laporan'))->name('laporan');

    });

// Frontend Tenant
Route::prefix('tenant')
    ->name('tenant.')
    ->middleware(['auth', 'role:penjual,admin'])
    ->group(function () {
        Route::redirect('/', '/tenant/dashboard');

        Route::get('/dashboard', function (Request $request) {
            $stan = $request->user()->stan;
            $pesanans = $stan
                ? Pesanan::with(['meja:id,nomor,keterangan', 'menuPesanans'])
                    ->where('id_stan', $stan->id)
                    ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
                    ->latest()
                    ->take(10)
                    ->get()
                : collect();

            return Inertia::render('Tenant/Dashboard', [
                'stan' => $stan,
                'pesanans' => $pesanans,
                'pengumumans' => Pengumuman::query()->aktif()->latest()->get(['id', 'judul', 'isi', 'mulai', 'selesai']),
            ]);
        })->name('dashboard');

        Route::get('/menu', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Menu', [
                'stan' => $stan,
                'menus' => $stan ? $stan->menus()->latest()->get() : collect(),
            ]);
        })->name('menu');

        Route::get('/pesanan', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Pesanan', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor,keterangan', 'pembeli:id,name', 'menuPesanans'])
                        ->where('id_stan', $stan->id)
                        ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
                        ->oldest()
                        ->get()
                    : collect(),
                'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
            ]);
        })->name('pesanan');

        Route::get('/riwayat', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Riwayat', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor', 'transaksi:id,kode_transaksi,status_pembayaran,paid_at', 'menuPesanans'])
                        ->where('id_stan', $stan->id)
                        ->whereIn('status', ['selesai', 'dibatalkan'])
                        ->latest()
                        ->get()
                    : collect(),
            ]);
        })->name('riwayat');

        Route::get('/profil', fn (Request $request) => Inertia::render('Tenant/Profil', [
            'stan' => $request->user()->stan,
        ]))->name('profil');
    });

// Frontend Customer / Mahasiswa 
Route::prefix('customer')
    ->name('customer.')
    ->middleware(['auth', 'role:mahasiswa,admin'])
    ->group(function () {
        Route::redirect('/', '/customer/home');

        Route::get('/home', fn () => Inertia::render('Customer/Home', [
            'stans' => Stan::query()->where('status', 'aktif')->withCount('menus')->latest()->get(),
            'pengumumans' => Pengumuman::query()->aktif()->latest()->get(['id', 'judul', 'isi', 'mulai', 'selesai']),
        ]))->name('home');

        Route::get('/menu', fn () => Inertia::render('Customer/Menu', [
            'stans' => Stan::query()->where('status', 'aktif')->orderBy('nama_stan')->get(),
            'menus' => Menu::query()->with('stan')->whereHas('stan', fn ($q) => $q->where('status', 'aktif'))->latest()->get(),
        ]))->name('menu');

        Route::get('/cart', fn () => Inertia::render('Customer/Cart', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('cart');

        Route::get('/checkout', fn () => Inertia::render('Customer/Checkout', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('checkout');

        Route::get('/riwayat-pesanan', fn (Request $request) => Inertia::render('Customer/RiwayatPesanan', [
            'transaksis' => Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans'])
                ->where('id_pembeli', $request->user()->id)
                ->latest()
                ->get(),
        ]))->name('riwayat-pesanan');

        Route::get('/profil', fn () => Inertia::render('Customer/Profil'))->name('profil');
    });

// Frontend Tenant / Penjual (Inertia + Vue 3)
Route::prefix('tenant')
    ->name('tenant.')
    ->middleware(['auth', 'role:penjual,admin'])
    ->group(function () {
        Route::redirect('/', '/tenant/dashboard');

        Route::get('/dashboard', function (Request $request) {
            $stan = $request->user()->stan;
            $pesanans = $stan
                ? Pesanan::with(['meja:id,nomor,keterangan', 'menuPesanans'])
                    ->where('id_stan', $stan->id)
                    ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
                    ->latest()
                    ->take(10)
                    ->get()
                : collect();

            return Inertia::render('Tenant/Dashboard', [
                'stan' => $stan,
                'pesanans' => $pesanans,
                'pengumumans' => Pengumuman::query()->aktif()->latest()->get(['id', 'judul', 'isi', 'mulai', 'selesai']),
            ]);
        })->name('dashboard');

        Route::get('/menu', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Menu', [
                'stan' => $stan,
                'menus' => $stan ? $stan->menus()->latest()->get() : collect(),
            ]);
        })->name('menu');

        Route::get('/pesanan', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Pesanan', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor,keterangan', 'pembeli:id,name', 'menuPesanans'])
                        ->where('id_stan', $stan->id)
                        ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
                        ->oldest()
                        ->get()
                    : collect(),
                'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
            ]);
        })->name('pesanan');

        Route::get('/riwayat', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Tenant/Riwayat', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor', 'transaksi:id,kode_transaksi,status_pembayaran,paid_at', 'menuPesanans'])
                        ->where('id_stan', $stan->id)
                        ->whereIn('status', ['selesai', 'dibatalkan'])
                        ->latest()
                        ->get()
                    : collect(),
            ]);
        })->name('riwayat');

        Route::get('/profil', fn (Request $request) => Inertia::render('Tenant/Profil', [
            'stan' => $request->user()->stan,
        ]))->name('profil');

        Route::get('/pendapatan', fn (Request $request) => Inertia::render('Tenant/Pendapatan', [
            'stan' => $request->user()->stan,
        ]))->name('pendapatan');
    });

// Frontend Customer / Mahasiswa (Inertia + Vue 3)
Route::prefix('customer')
    ->name('customer.')
    ->middleware(['auth', 'role:mahasiswa,admin'])
    ->group(function () {
        Route::redirect('/', '/customer/home');

        Route::get('/home', fn () => Inertia::render('Customer/Home', [
            'stans' => Stan::query()->where('status', 'aktif')->withCount('menus')->latest()->get(),
            'pengumumans' => Pengumuman::query()->aktif()->latest()->get(['id', 'judul', 'isi', 'mulai', 'selesai']),
        ]))->name('home');

        Route::get('/menu', fn () => Inertia::render('Customer/Menu', [
            'stans' => Stan::query()->where('status', 'aktif')->orderBy('nama_stan')->get(),
            'menus' => Menu::query()->with('stan')->whereHas('stan', fn ($q) => $q->where('status', 'aktif'))->latest()->get(),
        ]))->name('menu');

        Route::get('/cart', fn () => Inertia::render('Customer/Cart', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('cart');

        Route::get('/checkout', fn () => Inertia::render('Customer/Checkout', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('checkout');

        Route::get('/riwayat-pesanan', fn (Request $request) => Inertia::render('Customer/RiwayatPesanan', [
            'transaksis' => Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans'])
                ->where('id_pembeli', $request->user()->id)
                ->latest()
                ->get(),
        ]))->name('riwayat-pesanan');

        Route::get('/profil', fn () => Inertia::render('Customer/Profil'))->name('profil');
    });
