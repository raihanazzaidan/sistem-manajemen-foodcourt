<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class InertiaDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $totalTenants = Stan::query()->count();
        $activeTenants = Stan::query()->where('status', 'aktif')->count();

        $appTimezone = (string) config('app.timezone', 'UTC');
        $nowJakarta = now('Asia/Jakarta');
        $todayStart = $nowJakarta->copy()->startOfDay()->setTimezone($appTimezone);
        $todayEnd = $nowJakarta->copy()->endOfDay()->setTimezone($appTimezone);

        $paidOrdersQuery = Pesanan::query()
            ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            ->where(function (Builder $query): void {
                $query->where('tipe_pesanan', 'walk-in')
                    ->orWhereHas('transaksi', fn (Builder $q): Builder => $q->where('status_pembayaran', 'paid'));
            });

        $ordersToday = (clone $paidOrdersQuery)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $qrisPaidOrdersQuery = Pesanan::query()
            ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            ->whereHas('transaksi', fn (Builder $q): Builder => $q->where('status_pembayaran', 'paid'));

        $totalPaidRevenue = (int) round((float) (clone $qrisPaidOrdersQuery)->sum('total_harga'));

        $unsettledAmount = (int) round((float) (clone $qrisPaidOrdersQuery)
            ->where('status_settlement', 'belum_dicairkan')
            ->sum('total_harga'));

        $todayCountsByStatus = Pesanan::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $orderStatusSummary = [
            [
                'label' => 'Menunggu Pembayaran',
                'description' => 'Menunggu pembayaran mahasiswa',
                'count' => (int) ($todayCountsByStatus['menunggu pembayaran'] ?? 0),
                'dotClass' => 'bg-[#D97706]',
                'badgeClass' => 'bg-amber-50 text-[#D97706]',
            ],
            [
                'label' => 'Diproses',
                'description' => 'Pesanan sedang disiapkan tenant',
                'count' => (int) ($todayCountsByStatus['sedang diproses'] ?? 0),
                'dotClass' => 'bg-[#2563EB]',
                'badgeClass' => 'bg-blue-50 text-[#2563EB]',
            ],
            [
                'label' => 'Siap Diambil',
                'description' => 'Pesanan siap diserahkan',
                'count' => (int) ($todayCountsByStatus['siap diambil'] ?? 0),
                'dotClass' => 'bg-[#16A34A]',
                'badgeClass' => 'bg-green-50 text-[#16A34A]',
            ],
            [
                'label' => 'Selesai',
                'description' => 'Pesanan telah diselesaikan',
                'count' => (int) ($todayCountsByStatus['selesai'] ?? 0),
                'dotClass' => 'bg-[#16A34A]',
                'badgeClass' => 'bg-green-50 text-[#16A34A]',
            ],
            [
                'label' => 'Dibatalkan',
                'description' => 'Pesanan dibatalkan atau kedaluwarsa',
                'count' => (int) ($todayCountsByStatus['dibatalkan'] ?? 0),
                'dotClass' => 'bg-[#DC2626]',
                'badgeClass' => 'bg-red-50 text-[#DC2626]',
            ],
        ];

        $totalDailyOrders = collect($orderStatusSummary)->sum('count');

        $dailyTenantTransactions = Stan::query()
            ->where('status', 'aktif')
            ->whereHas('pesanans', fn (Builder $q): Builder => $q
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan']))
            ->withCount([
                'pesanans as today_orders_count' => fn (Builder $q): Builder => $q
                    ->whereBetween('created_at', [$todayStart, $todayEnd])
                    ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan']),
            ])
            ->withSum([
                'pesanans as today_completed_revenue' => fn (Builder $q): Builder => $q
                    ->whereBetween('created_at', [$todayStart, $todayEnd])
                    ->where('status', 'selesai'),
            ], 'total_harga')
            ->orderByDesc('today_orders_count')
            ->take(5)
            ->get()
            ->map(fn (Stan $stan): array => [
                'name' => $stan->nama_stan,
                'ordersToday' => (int) ($stan->today_orders_count ?? 0),
                'completedRevenue' => $this->formatRupiah((int) round((float) ($stan->today_completed_revenue ?? 0))),
            ])
            ->values();

        $incomingPayments = Transaksi::query()
            ->with('pesanans.stan:id,nama_stan')
            ->where('status_pembayaran', 'paid')
            ->latest('paid_at')
            ->take(5)
            ->get()
            ->map(function (Transaksi $transaksi): array {
                $tenantNames = $transaksi->pesanans
                    ->pluck('stan.nama_stan')
                    ->filter()
                    ->unique()
                    ->implode(', ');

                return [
                    'order' => $transaksi->kode_transaksi,
                    'tenant' => $tenantNames !== '' ? $tenantNames : '-',
                    'amount' => $this->formatRupiah((int) $transaksi->total_bayar),
                    'time' => $transaksi->paid_at
                        ? $transaksi->paid_at->timezone('Asia/Jakarta')->format('H.i').' WIB'
                        : '-',
                ];
            })
            ->values();

        return Inertia::render('Admin/Dashboard', [
            'statistics' => [
                ['label' => 'Tenant Aktif', 'value' => (string) $activeTenants, 'description' => "Dari {$totalTenants} total tenant"],
                ['label' => 'Pesanan Hari Ini', 'value' => (string) $ordersToday, 'description' => 'Pesanan masuk hari ini'],
                ['label' => 'Pembayaran Berhasil', 'value' => $this->formatRupiah($totalPaidRevenue), 'description' => 'Total Transaksi QRIS Berhasil'],
                ['label' => 'Dana Belum Dicairkan', 'value' => $this->formatRupiah($unsettledAmount), 'description' => 'Total dana tenant yang belum dicairkan'],
            ],
            'orderStatusSummary' => $orderStatusSummary,
            'totalDailyOrders' => $totalDailyOrders,
            'dailyTenantTransactions' => $dailyTenantTransactions,
            'incomingPayments' => $incomingPayments,
        ]);
    }

    protected function formatRupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
