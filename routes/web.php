<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/masuk');

// Frontend login & registrasi 
Route::view('/masuk', 'autentikasi.masuk')->name('login');
Route::view('/daftar-stand', 'autentikasi.daftar-penjual')->name('daftar.penjual');
Route::get('/status-pendaftaran/{status?}', fn (string $status = 'terkirim') => view('penjual.status-pendaftaran', compact('status')))
    ->whereIn('status', ['terkirim', 'menunggu', 'revisi', 'ditolak', 'disetujui'])
    ->name('penjual.status-pendaftaran');

Route::resource('stan', \App\Http\Controllers\Admin\StanController::class);
Route::resource('menu', \App\Http\Controllers\Penjual\MenuController::class);

// Frontend dashboard admin (data contoh, belum ada backend)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('/tenant', 'admin.tenant')->name('tenant');
    Route::view('/mahasiswa', 'admin.mahasiswa')->name('mahasiswa');
    Route::view('/meja', 'admin.meja')->name('meja');
    Route::view('/pesanan', 'admin.pesanan')->name('pesanan');
    Route::view('/laporan', 'admin.laporan')->name('laporan');
    Route::view('/pengumuman', 'admin.pengumuman')->name('pengumuman');
    Route::view('/domain-email', 'admin.domain-email')->name('domain-email');
    Route::view('/log-aktivitas', 'admin.log-aktivitas')->name('log-aktivitas');
    Route::view('/pemulihan', 'admin.pemulihan')->name('pemulihan');
});