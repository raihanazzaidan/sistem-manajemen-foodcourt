<?php

use App\Http\Controllers\Admin\InertiaDashboardController;
use App\Http\Controllers\Admin\InertiaTenantController;
use App\Http\Controllers\WebAuthController;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\GoogleAuthController;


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
Route::view('/daftar-stand', 'autentikasi.daftar-penjual')->name('daftar.penjual');

Route::get('/status-pendaftaran/{status?}', fn(string $status = 'terkirim') => view('penjual.status-pendaftaran', compact('status')))
    ->whereIn('status', ['terkirim', 'menunggu', 'revisi', 'ditolak', 'disetujui'])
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
        Route::get('/meja', fn() => Inertia::render('Admin/Meja'))->name('meja');
        Route::get('/meja', fn() => Inertia::render('Admin/Meja'))->name('meja');
        Route::get('/mahasiswa', fn() => Inertia::render('Admin/Mahasiswa'))->name('mahasiswa');
        Route::get('/pesanan', fn () => Inertia::render('Admin/Pesanan'))->name('pesanan');
        Route::get('/pembayaran', fn () => Inertia::render('Admin/PengaturanPembayaran'))->name('pembayaran');
        Route::get('/pengumuman', fn() => Inertia::render('Admin/Pengumuman'))->name('pengumuman');
        Route::get('/log-aktivitas', fn() => Inertia::render('Admin/LogAktivitas'))->name('log-aktivitas');
        Route::get('/pemulihan', fn() => Inertia::render('Admin/Pemulihan'))->name('pemulihan');
        Route::get('/laporan', fn() => Inertia::render('Admin/Laporan'))->name('laporan');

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

        Route::get('/profil', fn(Request $request) => Inertia::render('Tenant/Profil', [
            'stan' => $request->user()->stan,
        ]))->name('profil');
    });

// Frontend Customer / Mahasiswa (Inertia + Vue 3)
Route::prefix('customer')
    ->name('customer.')
    ->middleware(['auth', 'role:mahasiswa,admin'])
    ->group(function () {
        Route::redirect('/', '/customer/home');

        Route::get('/home', fn() => Inertia::render('Customer/Home', [
            'stans' => Stan::query()->where('status', 'aktif')->withCount('menus')->latest()->get(),
        ]))->name('home');

        Route::get('/menu', fn() => Inertia::render('Customer/Menu', [
            'stans' => Stan::query()->where('status', 'aktif')->orderBy('nama_stan')->get(),
            'menus' => Menu::query()->with('stan')->whereHas('stan', fn($q) => $q->where('status', 'aktif'))->latest()->get(),
        ]))->name('menu');

        Route::get('/cart', fn() => Inertia::render('Customer/Cart', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('cart');

        Route::get('/checkout', fn() => Inertia::render('Customer/Checkout', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('checkout');

        Route::get('/riwayat-pesanan', fn(Request $request) => Inertia::render('Customer/RiwayatPesanan', [
            'transaksis' => Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans'])
                ->where('id_pembeli', $request->user()->id)
                ->latest()
                ->get(),
        ]))->name('riwayat-pesanan');

        Route::get('/profil', fn() => Inertia::render('Customer/Profil'))->name('profil');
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

        Route::get('/profil', fn(Request $request) => Inertia::render('Tenant/Profil', [
            'stan' => $request->user()->stan,
        ]))->name('profil');
    });

// Frontend Customer / Mahasiswa (Inertia + Vue 3)
Route::prefix('customer')
    ->name('customer.')
    ->middleware(['auth', 'role:mahasiswa,admin'])
    ->group(function () {
        Route::redirect('/', '/customer/home');

        Route::get('/home', fn() => Inertia::render('Customer/Home', [
            'stans' => Stan::query()->where('status', 'aktif')->withCount('menus')->latest()->get(),
        ]))->name('home');

        Route::get('/menu', fn() => Inertia::render('Customer/Menu', [
            'stans' => Stan::query()->where('status', 'aktif')->orderBy('nama_stan')->get(),
            'menus' => Menu::query()->with('stan')->whereHas('stan', fn($q) => $q->where('status', 'aktif'))->latest()->get(),
        ]))->name('menu');

        Route::get('/cart', fn() => Inertia::render('Customer/Cart', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('cart');

        Route::get('/checkout', fn() => Inertia::render('Customer/Checkout', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('checkout');

        Route::get('/riwayat-pesanan', fn(Request $request) => Inertia::render('Customer/RiwayatPesanan', [
            'transaksis' => Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans'])
                ->where('id_pembeli', $request->user()->id)
                ->latest()
                ->get(),
        ]))->name('riwayat-pesanan');

        Route::get('/profil', fn() => Inertia::render('Customer/Profil'))->name('profil');
    });
