<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/masuk');

// Frontend login dan registrasi
Route::view('/masuk', 'autentikasi.masuk')->name('login');
Route::view('/daftar-stand', 'autentikasi.daftar-penjual')->name('daftar.penjual');

Route::get('/status-pendaftaran/{status?}', fn (string $status = 'terkirim') => view('penjual.status-pendaftaran', compact('status')))
    ->whereIn('status', ['terkirim', 'menunggu', 'revisi', 'ditolak', 'disetujui'])
    ->name('penjual.status-pendaftaran');

// Frontend dashboard admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::redirect('/', '/admin/dashboard');

        // Dashboard Admin
        Route::get('/dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
        Route::get('/tenant', fn () => Inertia::render('Admin/Tenant'))->name('tenant');
        Route::get('/mahasiswa', fn () => Inertia::render('Admin/Mahasiswa'))->name('mahasiswa');

        // Halaman lainnya sementara masih menggunakan Blade
        Route::view('/meja', 'admin.meja')->name('meja');
        Route::view('/pesanan', 'admin.pesanan')->name('pesanan');
        Route::view('/laporan', 'admin.laporan')->name('laporan');
        Route::view('/pengumuman', 'admin.pengumuman')->name('pengumuman');
        Route::view('/domain-email', 'admin.domain-email')->name('domain-email');
        Route::view('/log-aktivitas', 'admin.log-aktivitas')->name('log-aktivitas');
        Route::view('/pemulihan', 'admin.pemulihan')->name('pemulihan');
    });