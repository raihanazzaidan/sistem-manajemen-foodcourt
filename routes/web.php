<?php

use App\Http\Controllers\Admin\InertiaDashboardController;
use App\Http\Controllers\Admin\InertiaDomainEmailController;
use App\Http\Controllers\Admin\InertiaMahasiswaController;
use App\Http\Controllers\Admin\InertiaPengumumanController;
use App\Http\Controllers\Admin\InertiaPesananController;
use App\Http\Controllers\Admin\InertiaTenantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\PendaftaranTenantController;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\PengaturanPembayaran;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Services\StanAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/masuk');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', fn () => Inertia::render('Auth/Login'))->name('login');
    Route::post('/masuk', [AuthController::class, 'webLogin'])->name('login.attempt');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');
});

Route::post('/keluar', [AuthController::class, 'webLogout'])
    ->middleware('auth')
    ->name('logout');

// Pendaftaran & Cek Status Tenant
Route::get('/daftar-stand', [PendaftaranTenantController::class, 'create'])->name('daftar.penjual');
Route::post('/daftar-stand', [PendaftaranTenantController::class, 'store'])->name('daftar.penjual.store');
Route::post('/daftar-stand/{kodePendaftaran}/perbarui', [PendaftaranTenantController::class, 'updateRevision'])->name('daftar.penjual.update');

Route::get('/status-pendaftaran/{kode?}', [PendaftaranTenantController::class, 'status'])
    ->name('penjual.status-pendaftaran');

// Frontend Dashboard Admin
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
        Route::get('/domain-email', [InertiaDomainEmailController::class, 'index'])->name('domain-email');
        Route::post('/domain-email', [InertiaDomainEmailController::class, 'store'])->name('domain-email.store');
        Route::put('/domain-email/{domainEmail}', [InertiaDomainEmailController::class, 'update'])->name('domain-email.update');
        Route::patch('/domain-email/{domainEmail}/status', [InertiaDomainEmailController::class, 'toggleStatus'])->name('domain-email.toggle-status');
        Route::delete('/domain-email/{domainEmail}', [InertiaDomainEmailController::class, 'destroy'])->name('domain-email.destroy');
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

// Frontend Stan
Route::prefix('stan')
    ->name('stan.')
    ->middleware(['auth', 'role:penjual,admin'])
    ->group(function () {
        Route::redirect('/', '/stan/dashboard');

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

            return Inertia::render('Stan/Dashboard', [
                'stan' => $stan,
                'pesanans' => $pesanans,
                'pengumumans' => Pengumuman::query()->aktif()->latest()->get(['id', 'judul', 'isi', 'mulai', 'selesai']),
            ]);
        })->name('dashboard');

        Route::get('/menu', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Stan/Menu', [
                'stan' => $stan,
                'menus' => $stan ? $stan->menus()->latest()->get() : collect(),
            ]);
        })->name('menu');

        Route::get('/pesanan', function (Request $request) {
            $stan = $request->user()->stan;

            return Inertia::render('Stan/Pesanan', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor,keterangan', 'mahasiswa:id,name', 'menuPesanans'])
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

            return Inertia::render('Stan/Riwayat', [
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

        Route::get('/profil', fn (Request $request) => Inertia::render('Stan/Profil', [
            'stan' => $request->user()->stan,
        ]))->name('profil');

        Route::get('/pendapatan', fn (Request $request) => Inertia::render('Tenant/Pendapatan', [
            'stan' => $request->user()->stan,
        ]))->name('pendapatan');
    });

// Frontend Mahasiswa
Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['auth', 'role:mahasiswa'])
    ->group(function () {
        Route::redirect('/', '/mahasiswa/home');

        Route::get('/home', DashboardController::class)->name('home');

        Route::get('/menu', function (StanAvailabilityService $availabilityService) {
            $stans = Stan::query()
                ->with(['pengaturanOperasional', 'menus' => fn ($q) => $q->orderBy('nama_menu')])
                ->where('status', 'aktif')
                ->orderBy('nama_stan')
                ->get()
                ->each(function (Stan $stan) use ($availabilityService): void {
                    $stan->setAttribute('is_open', $availabilityService->isCurrentlyOpen($stan));
                    $stan->setAttribute('estimasi_siap', $stan->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');
                });

            $menus = Menu::query()
                ->with('stan')
                ->whereHas('stan', fn ($q) => $q->where('status', 'aktif'))
                ->latest()
                ->get();

            return Inertia::render('Mahasiswa/Menu', [
                'stans' => $stans,
                'menus' => $menus,
            ]);
        })->name('menu');

        Route::get('/menu/{menu}', function (int $menu, StanAvailabilityService $availabilityService) {
            $menuModel = Menu::query()
                ->with(['stan.pengaturanOperasional', 'stan.menus' => fn ($q) => $q->orderBy('nama_menu')])
                ->whereHas('stan', fn ($q) => $q->where('status', 'aktif'))
                ->findOrFail($menu);

            if ($menuModel->stan !== null) {
                $menuModel->stan->setAttribute('is_open', $availabilityService->isCurrentlyOpen($menuModel->stan));
                $menuModel->stan->setAttribute('estimasi_siap', $menuModel->stan->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');
            }

            return Inertia::render('Mahasiswa/DetailMenu', [
                'menuId' => $menuModel->id,
                'menu' => $menuModel,
            ]);
        })->name('menu.detail');

        Route::get('/tenant/{stan}', function (int $stan, StanAvailabilityService $availabilityService) {
            $stanModel = Stan::query()
                ->with(['pengaturanOperasional', 'menus' => fn ($q) => $q->orderBy('nama_menu')])
                ->where('status', 'aktif')
                ->findOrFail($stan);

            $stanModel->setAttribute('is_open', $availabilityService->isCurrentlyOpen($stanModel));
            $stanModel->setAttribute('estimasi_siap', $stanModel->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');

            return Inertia::render('Mahasiswa/DetailTenant', [
                'tenantId' => $stanModel->id,
                'stan' => $stanModel,
            ]);
        })->name('tenant.detail');

        Route::get('/cart', fn () => Inertia::render('Mahasiswa/Cart', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('cart');

        Route::get('/checkout', fn () => Inertia::render('Mahasiswa/Checkout', [
            'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
        ]))->name('checkout');

        Route::get('/pembayaran', function (Request $request) {
            $kode = trim((string) $request->query('order', ''));
            $transaksi = $kode !== ''
                ? Transaksi::query()
                    ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu'])
                    ->where('kode_transaksi', $kode)
                    ->where('id_pembeli', $request->user()->id)
                    ->first()
                : null;

            return Inertia::render('Mahasiswa/Pembayaran', [
                'orderCode' => $kode,
                'transaksi' => $transaksi,
                'paymentInstructions' => PengaturanPembayaran::current()->payment_instructions,
            ]);
        })->name('pembayaran');

        Route::get('/status-pesanan/{kode?}', function (Request $request, ?string $kode = null) {
            $query = Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'refunds'])
                ->where('id_pembeli', $request->user()->id);

            $transaksi = $kode
                ? (clone $query)->where('kode_transaksi', $kode)->first()
                : (clone $query)->latest()->first();

            return Inertia::render('Mahasiswa/StatusPesanan', [
                'kode' => $kode ?? ($transaksi?->kode_transaksi ?? ''),
                'transaksi' => $transaksi,
            ]);
        })->name('status-pesanan');

        Route::get('/riwayat-pesanan', function (Request $request) {
            $allowedFilters = ['Semua', 'Menunggu pembayaran', 'Diproses', 'Selesai', 'Dibatalkan'];
            $activeFilter = (string) $request->query('status', 'Semua');
            if (! in_array($activeFilter, $allowedFilters, true)) {
                $activeFilter = 'Semua';
            }

            $query = Transaksi::query()
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'refunds'])
                ->where('id_pembeli', $request->user()->id);

            if ($activeFilter === 'Menunggu pembayaran') {
                $query->where('status_pembayaran', 'pending');
            } elseif ($activeFilter === 'Diproses') {
                $query->where('status_pembayaran', '!=', 'pending')
                    ->whereHas('pesanans', fn ($q) => $q->whereIn('status', ['sedang diproses', 'siap diambil']));
            } elseif ($activeFilter === 'Selesai') {
                $query->where('status_pembayaran', 'paid')
                    ->whereHas('pesanans')
                    ->whereDoesntHave('pesanans', fn ($q) => $q->where('status', '!=', 'selesai'));
            } elseif ($activeFilter === 'Dibatalkan') {
                $query->where(function ($q): void {
                    $q->whereIn('status_pembayaran', ['expired', 'cancelled', 'failed'])
                        ->orWhere('status', 'dibatalkan')
                        ->orWhere(function ($sub): void {
                            $sub->whereHas('pesanans')
                                ->whereDoesntHave('pesanans', fn ($pq) => $pq->where('status', '!=', 'dibatalkan'));
                        });
                });
            }

            $paginator = $query
                ->latest()
                ->paginate(15)
                ->withQueryString();

            return Inertia::render('Mahasiswa/RiwayatPesanan', [
                'transaksis' => $paginator->items(),
                'activeFilter' => $activeFilter,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                    'prev_page_url' => $paginator->previousPageUrl(),
                    'next_page_url' => $paginator->nextPageUrl(),
                ],
            ]);
        })->name('riwayat-pesanan');

        Route::get('/profil', fn () => Inertia::render('Mahasiswa/Profil'))->name('profil');
    });
