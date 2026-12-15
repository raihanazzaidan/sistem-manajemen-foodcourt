<?php

use App\Http\Controllers\Admin\InertiaDashboardController;
use App\Http\Controllers\Admin\InertiaDomainEmailController;
use App\Http\Controllers\Admin\InertiaMahasiswaController;
use App\Http\Controllers\Admin\InertiaPengumumanController;
use App\Http\Controllers\Admin\InertiaPesananController;
use App\Http\Controllers\Admin\InertiaTenantController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\PendaftaranTenantController;
use App\Http\Controllers\WebAuthController;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\PengaturanPembayaran;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\Ulasan;
use App\Services\StanAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

$captureScannedMeja = static function (Request $request): bool {
    if (! $request->filled('meja')) {
        return false;
    }

    $mejaNomor = trim((string) $request->query('meja', ''));
    if ($mejaNomor === '') {
        return false;
    }

    $meja = Meja::query()
        ->whereRaw('LOWER(nomor) = ?', [mb_strtolower($mejaNomor)])
        ->first();

    if ($meja !== null && $meja->is_active) {
        $request->session()->put('scanned_meja', [
            'id' => $meja->id,
            'nomor' => $meja->nomor,
            'keterangan' => $meja->keterangan,
            'scanned_at' => now()->timestamp,
        ]);
    } else {
        $request->session()->forget('scanned_meja');
        $request->session()->flash(
            'warning',
            $meja !== null
                ? "Meja {$meja->nomor} sedang tidak aktif. Silakan pilih meja lain saat checkout."
                : "QR Meja '{$mejaNomor}' tidak terdaftar atau tidak valid."
        );
    }

    return true;
};

Route::get('/', function (Request $request) use ($captureScannedMeja) {
    $hasMejaQuery = $captureScannedMeja($request);

    $user = $request->user();

    if ($user !== null) {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'penjual' => redirect()->route('stan.dashboard'),
            'mahasiswa' => $hasMejaQuery
                ? redirect()->route('mahasiswa.menu')
                : redirect()->route('mahasiswa.home'),
            default => redirect()->route('login'),
        };
    }

    return redirect()->route('login', $request->only(['meja']));
});

Route::redirect('/login', '/masuk');
Route::redirect('/register', '/daftar-stand');

Route::middleware('guest')->group(function () use ($captureScannedMeja) {
    Route::get('/masuk', function (Request $request) use ($captureScannedMeja) {
        $captureScannedMeja($request);

        return Inertia::render('Auth/Login');
    })->name('login');
    Route::post('/masuk', [WebAuthController::class, 'login'])->name('login.attempt');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');
});

Route::post('/keluar', [WebAuthController::class, 'logout'])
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
        Route::delete('/tenant/{stan}', [InertiaTenantController::class, 'destroy'])->name('tenant.destroy');
        Route::patch('/tenant/{stan}/status', [InertiaTenantController::class, 'toggleStatus'])->name('tenant.toggle-status');
        Route::patch('/tenant/{stan}/rekening/verifikasi', [InertiaTenantController::class, 'verifyBankAccount'])->name('tenant.verify-bank');
        Route::post('/tenant/{stan}/reset-password', [InertiaTenantController::class, 'resetPassword'])->name('tenant.reset-password');
        Route::patch('/pengajuan-tenant/{application}/rekening/verifikasi', [InertiaTenantController::class, 'verifyApplicationBankAccount'])->name('pengajuan-tenant.verify-bank');
        Route::patch('/pengajuan-tenant/{application}/rekening/revisi', [InertiaTenantController::class, 'requestApplicationBankRevision'])->name('pengajuan-tenant.revise-bank');
        Route::post('/pengajuan-tenant/{application}/setujui', [InertiaTenantController::class, 'approveApplication'])->name('pengajuan-tenant.approve');
        Route::patch('/pengajuan-tenant/{application}/keputusan', [InertiaTenantController::class, 'decideApplication'])->name('pengajuan-tenant.decide');
        Route::get('/meja', fn () => Inertia::render('Admin/Meja', ['mejas' => Meja::query()->orderBy('nomor')->get()]))->name('meja');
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
        Route::get('/verifikasi-email', fn (Request $request) => Inertia::render('Auth/VerifyOtp', ['email' => $request->query('email', '')]))->name('email.verify');
    });

// Frontend Stan
Route::prefix('stan')
    ->name('stan.')
    ->middleware(['auth', 'role:penjual,admin'])
    ->group(function () {
        Route::redirect('/', '/stan/dashboard');

        $resolveStan = static function (Request $request): ?Stan {
            $user = $request->user();

            if ($user->role === 'admin' && $request->filled('id_stan')) {
                return Stan::find($request->integer('id_stan'));
            }

            return $user->stan;
        };

        Route::get('/dashboard', function (Request $request) use ($resolveStan) {
            $stan = $resolveStan($request);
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

        Route::get('/menu', function (Request $request) use ($resolveStan) {
            $stan = $resolveStan($request);

            return Inertia::render('Stan/Menu', [
                'stan' => $stan,
                'menus' => $stan ? $stan->menus()->with('addonGroups.options')->latest()->get() : collect(),
            ]);
        })->name('menu');

        Route::get('/pesanan', function (Request $request) use ($resolveStan) {
            $stan = $resolveStan($request);

            return Inertia::render('Stan/Pesanan', [
                'stan' => $stan,
                'pesanans' => $stan
                    ? Pesanan::with(['meja:id,nomor,keterangan', 'pembeli:id,name', 'transaksi:id,kode_transaksi,status_pembayaran,status,paid_at', 'menuPesanans.menu'])
                        ->where('id_stan', $stan->id)
                        ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
                        ->latest()
                        ->orderByDesc('id')
                        ->get()
                    : collect(),
                'mejas' => Meja::query()->where('is_active', true)->orderBy('nomor')->get(),
            ]);
        })->name('pesanan');

        Route::get('/riwayat', function (Request $request) use ($resolveStan) {
            $stan = $resolveStan($request);

            $search = trim((string) $request->query('search', ''));
            $statusFilter = (string) $request->query('status', 'semua');
            if (! in_array($statusFilter, ['semua', 'selesai', 'dibatalkan'], true)) {
                $statusFilter = 'semua';
            }
            $typeFilter = (string) $request->query('type', 'semua');
            if (! in_array($typeFilter, ['semua', 'online', 'walk-in'], true)) {
                $typeFilter = 'semua';
            }
            $periodFilter = (string) $request->query('period', 'semua');
            if (! in_array($periodFilter, ['semua', 'hari_ini', '7_hari', 'bulan_ini', 'custom'], true)) {
                $periodFilter = 'semua';
            }
            $parseValidDate = static function (string $value): string {
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    return '';
                }

                try {
                    $parsed = Carbon::createFromFormat('Y-m-d', $value, 'Asia/Jakarta');

                    return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : '';
                } catch (Throwable) {
                    return '';
                }
            };

            $startDate = $parseValidDate(trim((string) $request->query('start_date', '')));
            $endDate = $parseValidDate(trim((string) $request->query('end_date', '')));

            if (! $stan) {
                return Inertia::render('Stan/Riwayat', [
                    'stan' => null,
                    'pesanans' => [],
                    'summary' => ['total' => 0, 'selesai' => 0, 'dibatalkan' => 0, 'total_omzet' => 0],
                    'filters' => [
                        'search' => $search,
                        'status' => $statusFilter,
                        'type' => $typeFilter,
                        'period' => $periodFilter,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ],
                    'pagination' => null,
                ]);
            }

            $baseQuery = Pesanan::query()
                ->where('id_stan', $stan->id)
                ->whereIn('status', ['selesai', 'dibatalkan']);

            $summary = [
                'total' => (clone $baseQuery)->count(),
                'selesai' => (clone $baseQuery)->where('status', 'selesai')->count(),
                'dibatalkan' => (clone $baseQuery)->where('status', 'dibatalkan')->count(),
                'total_omzet' => (int) round((float) (clone $baseQuery)->where('status', 'selesai')->sum('total_harga')),
            ];

            $appTimezone = (string) config('app.timezone', 'UTC');
            $nowJakarta = now('Asia/Jakarta');
            $todayStart = $nowJakarta->copy()->startOfDay()->setTimezone($appTimezone);
            $todayEnd = $nowJakarta->copy()->endOfDay()->setTimezone($appTimezone);
            $sevenDaysStart = $nowJakarta->copy()->subDays(6)->startOfDay()->setTimezone($appTimezone);
            $monthStart = $nowJakarta->copy()->startOfMonth()->startOfDay()->setTimezone($appTimezone);
            $monthEnd = $nowJakarta->copy()->endOfMonth()->endOfDay()->setTimezone($appTimezone);
            $customStart = $startDate !== '' ? Carbon::createFromFormat('Y-m-d', $startDate, 'Asia/Jakarta')->startOfDay()->setTimezone($appTimezone) : null;
            $customEnd = $endDate !== '' ? Carbon::createFromFormat('Y-m-d', $endDate, 'Asia/Jakarta')->endOfDay()->setTimezone($appTimezone) : null;

            $filteredQuery = (clone $baseQuery)
                ->with(['meja:id,nomor', 'pembeli:id,name', 'transaksi:id,kode_transaksi,status_pembayaran,paid_at', 'menuPesanans.menu'])
                ->when($statusFilter !== 'semua', fn ($q) => $q->where('status', $statusFilter))
                ->when($typeFilter !== 'semua', fn ($q) => $q->where('tipe_pesanan', $typeFilter))
                ->when($periodFilter === 'hari_ini', fn ($q) => $q->whereDate('created_at', today()))
                ->when($periodFilter === '7_hari', fn ($q) => $q->whereDate('created_at', '>=', now()->subDays(6)->toDateString()))
                ->when($periodFilter === 'bulan_ini', fn ($q) => $q->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month))
                ->when($periodFilter === 'custom' && $startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($periodFilter === 'custom' && $endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $endDate))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('nomor_antrean', 'like', "%{$search}%")
                            ->orWhereHas('pembeli', fn ($pq) => $pq->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('transaksi', fn ($tq) => $tq->where('kode_transaksi', 'like', "%{$search}%"))
                            ->orWhereHas('menuPesanans', fn ($mq) => $mq->where('nama_menu', 'like', "%{$search}%"));
                    });
                });

            $paginator = $filteredQuery->latest()->paginate(15)->withQueryString();

            return Inertia::render('Stan/Riwayat', [
                'stan' => $stan,
                'pesanans' => $paginator->items(),
                'summary' => $summary,
                'filters' => [
                    'search' => $search,
                    'status' => $statusFilter,
                    'type' => $typeFilter,
                    'period' => $periodFilter,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ],
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                    'prev_page_url' => $paginator->previousPageUrl(),
                    'next_page_url' => $paginator->nextPageUrl(),
                ],
            ]);
        })->name('riwayat');

        Route::get('/profil', fn (Request $request) => Inertia::render('Stan/Profil', [
            'stan' => $resolveStan($request),
        ]))->name('profil');

        Route::get('/pendapatan', fn (Request $request) => Inertia::render('Stan/Pendapatan', [
            'stan' => $resolveStan($request),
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
                ->with(['pengaturanOperasional', 'menus' => fn ($q) => $q->where('kategori', '!=', 'add on')->with('addonGroups.options')->orderBy('nama_menu')])
                ->withAvg('ulasans', 'rating')
                ->withCount('ulasans')
                ->where('status', 'aktif')
                ->orderBy('nama_stan')
                ->get()
                ->each(function (Stan $stan) use ($availabilityService): void {
                    $stan->setAttribute('is_open', $availabilityService->isCurrentlyOpen($stan));
                    $stan->setAttribute('estimasi_siap', $stan->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');
                    $stan->setAttribute('rating_avg', $stan->ulasans_avg_rating !== null ? round((float) $stan->ulasans_avg_rating, 1) : 0);
                    $stan->setAttribute('rating_count', (int) ($stan->ulasans_count ?? 0));
                });

            $menus = Menu::query()
                ->with(['stan', 'addonGroups.options'])
                ->where('kategori', '!=', 'add on')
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
                ->with(['stan.pengaturanOperasional', 'addonGroups.options', 'stan.menus' => fn ($q) => $q->where('kategori', '!=', 'add on')->with('addonGroups.options')->orderBy('nama_menu')])
                ->whereHas('stan', fn ($q) => $q->where('status', 'aktif'))
                ->findOrFail($menu);

            if ($menuModel->stan !== null) {
                $menuModel->stan->setAttribute('is_open', $availabilityService->isCurrentlyOpen($menuModel->stan));
                $menuModel->stan->setAttribute('estimasi_siap', $menuModel->stan->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');
                $stanCount = $menuModel->stan->ulasans()->count();
                $menuModel->stan->setAttribute('rating_count', $stanCount);
                $menuModel->stan->setAttribute('rating_avg', $stanCount > 0 ? round((float) $menuModel->stan->ulasans()->avg('rating'), 1) : 0);
            }

            $menuReviewQuery = Ulasan::query()
                ->whereHas('pesanan.menuPesanans', fn ($q) => $q->where('id_menu', $menuModel->id));

            $menuRatingCount = (clone $menuReviewQuery)->count();
            $menuRatingAvg = $menuRatingCount > 0 ? round((float) (clone $menuReviewQuery)->avg('rating'), 1) : 0;
            $menuReviews = (clone $menuReviewQuery)
                ->with('user:id,name')
                ->latest()
                ->take(6)
                ->get()
                ->map(fn (Ulasan $ulasan): array => [
                    'id' => $ulasan->id,
                    'rating' => (int) $ulasan->rating,
                    'komentar' => $ulasan->komentar,
                    'user_name' => $ulasan->user?->name ?? 'Mahasiswa',
                    'created_at' => $ulasan->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '',
                ])
                ->values();

            return Inertia::render('Mahasiswa/DetailMenu', [
                'menuId' => $menuModel->id,
                'menu' => $menuModel,
                'ratingSummary' => [
                    'avg' => $menuRatingAvg,
                    'count' => $menuRatingCount,
                    'reviews' => $menuReviews,
                ],
            ]);
        })->name('menu.detail');

        Route::get('/tenant/{stan}', function (int $stan, StanAvailabilityService $availabilityService) {
            $stanModel = Stan::query()
                ->with(['pengaturanOperasional', 'menus' => fn ($q) => $q->where('kategori', '!=', 'add on')->with('addonGroups.options')->orderBy('nama_menu')])
                ->where('status', 'aktif')
                ->findOrFail($stan);

            $stanModel->setAttribute('is_open', $availabilityService->isCurrentlyOpen($stanModel));
            $stanModel->setAttribute('estimasi_siap', $stanModel->pengaturanOperasional?->estimasi_siap ?? '10-15 mnt');

            $stanReviewQuery = Ulasan::query()->where('id_stan', $stanModel->id);
            $stanRatingCount = (clone $stanReviewQuery)->count();
            $stanRatingAvg = $stanRatingCount > 0 ? round((float) (clone $stanReviewQuery)->avg('rating'), 1) : 0;
            $stanReviews = (clone $stanReviewQuery)
                ->with('user:id,name')
                ->latest()
                ->take(6)
                ->get()
                ->map(fn (Ulasan $ulasan): array => [
                    'id' => $ulasan->id,
                    'rating' => (int) $ulasan->rating,
                    'komentar' => $ulasan->komentar,
                    'user_name' => $ulasan->user?->name ?? 'Mahasiswa',
                    'created_at' => $ulasan->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '',
                ])
                ->values();

            return Inertia::render('Mahasiswa/DetailTenant', [
                'tenantId' => $stanModel->id,
                'stan' => $stanModel,
                'ratingSummary' => [
                    'avg' => $stanRatingAvg,
                    'count' => $stanRatingCount,
                    'reviews' => $stanReviews,
                ],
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
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'pesanans.ulasan', 'refunds'])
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
                ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'pesanans.ulasan', 'refunds'])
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
                    $q->whereIn('status_pembayaran', ['expired', 'cancelled', 'failed', 'refunded'])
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

        Route::get('/struk/{kodeTransaksi}', function (Request $request, string $kodeTransaksi) {
            $transaksi = Transaksi::query()
                ->with(['pembeli.mahasiswa', 'pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans'])
                ->where('kode_transaksi', $kodeTransaksi)
                ->where('id_pembeli', $request->user()->id)
                ->firstOrFail();

            return Inertia::render('Mahasiswa/Struk', [
                'transaksi' => $transaksi,
            ]);
        })->name('struk');

        Route::get('/profil', fn () => Inertia::render('Mahasiswa/Profil'))->name('profil');

        Route::delete('/meja-scan', function (Request $request) {
            $request->session()->forget('scanned_meja');

            return back();
        })->name('meja-scan.clear');
    });
