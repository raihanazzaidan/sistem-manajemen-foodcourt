<?php

use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PemulihanController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\IpaymuWebhookController;
use App\Http\Controllers\Mahasiswa\CheckoutController;
use App\Http\Controllers\Mahasiswa\KeranjangController;
use App\Http\Controllers\Mahasiswa\ProfilController;
use App\Http\Controllers\MejaController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\Penjual\MenuController;
use App\Http\Controllers\Penjual\OperasionalController;
use App\Http\Controllers\Penjual\PendapatanController;
use App\Http\Controllers\Penjual\PesananController;
use App\Http\Controllers\Penjual\StanController;
use App\Models\Pengumuman;
use Illuminate\Support\Facades\Route;

// Route Auth Publik
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Route Webhook Midtrans (Publik, divalidasi dengan SHA-512 signature_key)
Route::post('webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');

// Route Webhook iPaymu (Publik, divalidasi dengan HMAC-SHA256 X-Signature & konfirmasi ulang ke iPaymu)
Route::post('webhooks/ipaymu', IpaymuWebhookController::class)->name('webhooks.ipaymu');

// Route Katalog Publik (Bisa dilihat tanpa login)
Route::get('stan', [StanController::class, 'index']);
Route::get('stan/{stan}', [StanController::class, 'show']);
Route::get('menu', [MenuController::class, 'index']);
Route::get('menu/{menu}', [MenuController::class, 'show']);
Route::get('meja', [MejaController::class, 'index']);
Route::get('pengumuman', function () {
    $pengumumans = Pengumuman::query()
        ->aktif()
        ->latest()
        ->get(['id', 'judul', 'isi', 'mulai', 'selesai', 'created_at']);

    return response()->json([
        'success' => true,
        'message' => 'Daftar pengumuman aktif berhasil diambil.',
        'data' => $pengumumans,
    ]);
});

// Route Wajib Login (Header: Authorization: Bearer <token>)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Keranjang, Multi-Stan Checkout QRIS Dinamis, Profil & Keamanan Mahasiswa
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('keranjang', [KeranjangController::class, 'index']);
        Route::post('keranjang/items', [KeranjangController::class, 'storeItem']);
        Route::put('keranjang/items/{itemKeranjang}', [KeranjangController::class, 'updateItem']);
        Route::delete('keranjang/items/{itemKeranjang}', [KeranjangController::class, 'destroyItem']);
        Route::delete('keranjang', [KeranjangController::class, 'clear']);

        Route::post('checkout', [CheckoutController::class, 'store']);
        Route::get('transaksi', [CheckoutController::class, 'index']);
        Route::get('transaksi/{kodeTransaksi}', [CheckoutController::class, 'show']);
        Route::get('transaksi/{kodeTransaksi}/status', [CheckoutController::class, 'checkStatus']);
        Route::post('transaksi/{kodeTransaksi}/batal', [CheckoutController::class, 'cancel']);
        Route::post('transaksi/{kodeTransaksi}/refund', [CheckoutController::class, 'requestRefund']);

        Route::put('mahasiswa/profil', [ProfilController::class, 'updateProfile']);
        Route::put('mahasiswa/password', [ProfilController::class, 'updatePassword']);
        Route::put('mahasiswa/preferensi', [ProfilController::class, 'updatePreferences']);
    });

    // Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('user', UserController::class);
        Route::delete('stan/{stan}', [StanController::class, 'destroy']);

        // Rekap Pendapatan & Pencairan Dana (Settlement) per Stan
        Route::get('admin/settlement', [SettlementController::class, 'index']);
        Route::get('admin/settlement/pengajuan', [SettlementController::class, 'withdrawalRequests']);
        Route::post('admin/settlement/pengajuan/{pengajuanPencairan}/setujui', [SettlementController::class, 'approveWithdrawal']);
        Route::post('admin/settlement/pengajuan/{pengajuanPencairan}/tolak', [SettlementController::class, 'rejectWithdrawal']);
        Route::get('admin/settlement/stan/{stan}', [SettlementController::class, 'show']);
        Route::post('admin/settlement/stan/{stan}/cairkan', [SettlementController::class, 'settle']);

        // Master Meja Kantin (Lokasi Pengantaran)
        Route::get('admin/meja', [MejaController::class, 'adminIndex']);
        Route::apiResource('admin/meja', MejaController::class)->except(['index'])->parameters(['meja' => 'meja']);

        // Pemulihan Data (Soft Deletes) & Log Aktivitas Audit
        Route::get('admin/pemulihan', [PemulihanController::class, 'index']);
        Route::post('admin/pemulihan/{tipe}/{id}/restore', [PemulihanController::class, 'restore']);
        Route::get('admin/log-aktivitas', [LogAktivitasController::class, 'index']);
        Route::get('admin/log-aktivitas/export', [LogAktivitasController::class, 'export']);

        // Pengaturan Pembayaran, Monitoring Transaksi, Refund & Integrasi Midtrans
        Route::get('admin/pengaturan-pembayaran', [PembayaranController::class, 'settings']);
        Route::put('admin/pengaturan-pembayaran', [PembayaranController::class, 'updateSettings']);
        Route::get('admin/pembayaran/transaksi', [PembayaranController::class, 'transactions']);
        Route::post('admin/pembayaran/transaksi/{transaksi}/sinkronisasi', [PembayaranController::class, 'syncTransaction']);
        Route::get('admin/pembayaran/refund', [PembayaranController::class, 'refunds']);
        Route::post('admin/pembayaran/refund/{refund}/setujui', [PembayaranController::class, 'approveRefund']);
        Route::post('admin/pembayaran/refund/{refund}/tolak', [PembayaranController::class, 'rejectRefund']);
        Route::get('admin/pembayaran/integrasi', [PembayaranController::class, 'integration']);
        Route::get('admin/pembayaran/log-aktivitas', [PembayaranController::class, 'activities']);
    });

    // Khusus Penjual & Admin
    Route::middleware('role:penjual,admin')->group(function () {
        Route::post('stan', [StanController::class, 'store']);
        Route::put('stan/{stan}', [StanController::class, 'update']);
        Route::apiResource('menu', MenuController::class)->except(['index', 'show']);

        // Pengaturan outlet, jam operasional, layanan, dan notifikasi.
        Route::get('penjual/operasional', [OperasionalController::class, 'index']);
        Route::put('penjual/operasional', [OperasionalController::class, 'update']);
        Route::put('penjual/password', [StanController::class, 'updatePassword']);

        // Operasional Pesanan & Walk-In Stan
        Route::get('penjual/pesanan', [PesananController::class, 'index']);
        Route::post('penjual/pesanan/walk-in', [PesananController::class, 'storeWalkIn']);
        Route::match(['put', 'patch'], 'penjual/pesanan/{pesanan}/status', [PesananController::class, 'updateStatus']);

        // Rekap Pendapatan & Status Settlement Stan milik Penjual
        Route::get('penjual/pendapatan', [PendapatanController::class, 'index']);
        Route::post('penjual/pendapatan/ajukan-pencairan', [PendapatanController::class, 'storeWithdrawalRequest']);
    });
});
