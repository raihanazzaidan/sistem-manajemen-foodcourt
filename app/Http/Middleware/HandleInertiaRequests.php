<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\Meja;
use App\Models\PengajuanPencairan;
use App\Models\PengajuanTenant;
use App\Models\Refund;
use App\Models\Stan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => function () use ($request) {
                    $user = $request->user();

                    if ($user === null) {
                        return null;
                    }

                    if ($user->role === 'mahasiswa') {
                        $user->loadMissing('mahasiswa');
                    } elseif ($user->role === 'penjual') {
                        $user->loadMissing('stan');
                    }

                    return $user;
                },
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'adminNotifications' => fn () => $this->resolveAdminNotifications($request),
            'scannedMeja' => fn () => $this->resolveScannedMeja($request),
        ];
    }

    /**
     * Ringkasan notifikasi tindakan dan aktivitas terbaru untuk topbar Admin.
     *
     * @return array{
     *     pendingCount: int,
     *     items: array<int, array{id: string, title: string, description: string, count: int, href: string, tone: string}>,
     *     recentActivities: array<int, array{id: int, aktivitas: string, pengguna: string, peran: string, waktu: string}>
     * }|null
     */
    protected function resolveAdminNotifications(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null || $user->role !== 'admin') {
            return null;
        }

        $items = [];

        $pendingApplications = PengajuanTenant::query()
            ->whereIn('status', ['terkirim', 'menunggu', 'peninjauan', 'revisi'])
            ->count();

        if ($pendingApplications > 0) {
            $items[] = [
                'id' => 'pengajuan-tenant',
                'title' => 'Pengajuan Tenant Menunggu',
                'description' => "{$pendingApplications} pengajuan pendaftaran stan perlu ditinjau.",
                'count' => $pendingApplications,
                'href' => '/admin/tenant?tab=pengajuan',
                'tone' => 'amber',
            ];
        }

        $unverifiedBanks = Stan::query()
            ->where('bank_account_status', 'menunggu')
            ->count();

        if ($unverifiedBanks > 0) {
            $items[] = [
                'id' => 'verifikasi-rekening',
                'title' => 'Verifikasi Rekening Tenant',
                'description' => "{$unverifiedBanks} rekening pencairan stan menunggu verifikasi.",
                'count' => $unverifiedBanks,
                'href' => '/admin/tenant',
                'tone' => 'blue',
            ];
        }

        if (class_exists(PengajuanPencairan::class) && Schema::hasTable('pengajuan_pencairans')) {
            $pendingWithdrawals = PengajuanPencairan::query()
                ->where('status', 'menunggu')
                ->count();

            if ($pendingWithdrawals > 0) {
                $items[] = [
                    'id' => 'pengajuan-pencairan',
                    'title' => 'Pengajuan Pencairan Dana',
                    'description' => "{$pendingWithdrawals} permintaan pencairan saldo tenant menunggu diproses.",
                    'count' => $pendingWithdrawals,
                    'href' => '/admin/laporan?tab=pencairan',
                    'tone' => 'emerald',
                ];
            }
        }

        $pendingRefunds = Refund::query()
            ->where('status', 'pending')
            ->count();

        if ($pendingRefunds > 0) {
            $items[] = [
                'id' => 'permintaan-refund',
                'title' => 'Permintaan Refund Pembeli',
                'description' => "{$pendingRefunds} pengajuan pengembalian dana menunggu keputusan.",
                'count' => $pendingRefunds,
                'href' => '/admin/pembayaran?tab=refund',
                'tone' => 'rose',
            ];
        }

        $recentActivities = ActivityLog::query()
            ->latest()
            ->limit(5)
            ->get(['id', 'pengguna', 'peran', 'aktivitas', 'created_at'])
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'aktivitas' => $log->aktivitas,
                'pengguna' => $log->pengguna,
                'peran' => $log->peran,
                'waktu' => $log->created_at?->diffForHumans() ?? '-',
            ])
            ->all();

        $pendingCount = array_sum(array_column($items, 'count'));

        return [
            'pendingCount' => $pendingCount,
            'items' => $items,
            'recentActivities' => $recentActivities,
        ];
    }

    /**
     * Resolusi meja hasil scan QR yang tersimpan di session untuk Mahasiswa (berlaku maksimal 2 jam).
     *
     * @return array{id: int, nomor: string, keterangan: string|null}|null
     */
    protected function resolveScannedMeja(Request $request): ?array
    {
        $user = $request->user();

        if ($user !== null && $user->role !== 'mahasiswa') {
            return null;
        }

        $sessionData = $request->session()->get('scanned_meja');

        if (! is_array($sessionData) || ! isset($sessionData['id'], $sessionData['scanned_at'])) {
            return null;
        }

        // Kedaluwarsa setelah 2 jam agar tidak terbawa ke kunjungan berikutnya.
        if (now()->timestamp - (int) $sessionData['scanned_at'] > 7200) {
            $request->session()->forget('scanned_meja');

            return null;
        }

        $meja = Meja::query()
            ->where('id', (int) $sessionData['id'])
            ->where('is_active', true)
            ->first(['id', 'nomor', 'keterangan']);

        if ($meja === null) {
            $request->session()->forget('scanned_meja');

            return null;
        }

        return [
            'id' => $meja->id,
            'nomor' => (string) $meja->nomor,
            'keterangan' => $meja->keterangan,
        ];
    }
}
