<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettlementController extends Controller
{
    /**
     * Rekap pendapatan & saldo pencairan (settlement) seluruh Stan untuk Admin Foodcourt.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'hanya_belum_cair' => ['nullable', 'boolean'],
        ]);

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalSelesai = $validated['tanggal_selesai'] ?? null;
        $hanyaBelumCair = filter_var($validated['hanya_belum_cair'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rekapByStan = $this->paidOrdersQuery($tanggalMulai, $tanggalSelesai)
            ->selectRaw("
                id_stan,
                COUNT(*) as jumlah_pesanan_lunas,
                SUM(CASE WHEN status_settlement = 'belum_dicairkan' THEN 1 ELSE 0 END) as jumlah_pesanan_belum_dicairkan,
                SUM(CASE WHEN status_settlement = 'sudah_dicairkan' THEN 1 ELSE 0 END) as jumlah_pesanan_sudah_dicairkan,
                COALESCE(SUM(total_harga), 0) as total_pendapatan,
                COALESCE(SUM(CASE WHEN status_settlement = 'belum_dicairkan' THEN total_harga ELSE 0 END), 0) as saldo_belum_dicairkan,
                COALESCE(SUM(CASE WHEN status_settlement = 'sudah_dicairkan' THEN total_harga ELSE 0 END), 0) as saldo_sudah_dicairkan
            ")
            ->groupBy('id_stan')
            ->get()
            ->keyBy('id_stan');

        $stans = Stan::query()
            ->with('user:id,name,email')
            ->orderBy('nama_stan')
            ->get()
            ->map(function (Stan $stan) use ($rekapByStan): array {
                $rekap = $rekapByStan->get($stan->id);

                return [
                    'id_stan' => $stan->id,
                    'nama_stan' => $stan->nama_stan,
                    'status_stan' => $stan->status,
                    'pemilik' => $stan->user,
                    'jumlah_pesanan_lunas' => (int) ($rekap->jumlah_pesanan_lunas ?? 0),
                    'jumlah_pesanan_belum_dicairkan' => (int) ($rekap->jumlah_pesanan_belum_dicairkan ?? 0),
                    'jumlah_pesanan_sudah_dicairkan' => (int) ($rekap->jumlah_pesanan_sudah_dicairkan ?? 0),
                    'total_pendapatan' => (int) round((float) ($rekap->total_pendapatan ?? 0)),
                    'saldo_belum_dicairkan' => (int) round((float) ($rekap->saldo_belum_dicairkan ?? 0)),
                    'saldo_sudah_dicairkan' => (int) round((float) ($rekap->saldo_sudah_dicairkan ?? 0)),
                ];
            });

        if ($hanyaBelumCair) {
            $stans = $stans
                ->filter(fn (array $item): bool => $item['saldo_belum_dicairkan'] > 0)
                ->values();
        }

        return response()->json([
            'success' => true,
            'message' => 'Rekap pendapatan dan settlement per stan berhasil diambil.',
            'data' => [
                'ringkasan_foodcourt' => [
                    'total_pendapatan_lunas' => (int) $stans->sum('total_pendapatan'),
                    'total_belum_dicairkan' => (int) $stans->sum('saldo_belum_dicairkan'),
                    'total_sudah_dicairkan' => (int) $stans->sum('saldo_sudah_dicairkan'),
                    'total_pesanan_lunas' => (int) $stans->sum('jumlah_pesanan_lunas'),
                ],
                'stans' => $stans,
            ],
        ]);
    }

    /**
     * Detail rincian pesanan lunas & status settlement untuk satu Stan tertentu.
     */
    public function show(Request $request, Stan $stan): JsonResponse
    {
        $validated = $request->validate([
            'status_settlement' => ['nullable', Rule::in(['belum_dicairkan', 'sudah_dicairkan'])],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalSelesai = $validated['tanggal_selesai'] ?? null;
        $statusSettlement = $validated['status_settlement'] ?? null;

        $baseStanQuery = $this->paidOrdersQuery($tanggalMulai, $tanggalSelesai)
            ->where('id_stan', $stan->id);

        $allPaidOrders = (clone $baseStanQuery)->get(['id', 'total_harga', 'status_settlement']);

        $totalPendapatan = (int) round((float) $allPaidOrders->sum('total_harga'));
        $saldoBelumDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'belum_dicairkan')
            ->sum('total_harga'));
        $saldoSudahDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'sudah_dicairkan')
            ->sum('total_harga'));

        $pesanans = (clone $baseStanQuery)
            ->with([
                'transaksi:id,kode_transaksi,total_bayar,status_pembayaran,paid_at',
                'pembeli:id,name,email',
                'meja:id,nomor',
                'menuPesanans',
            ])
            ->when($statusSettlement !== null, fn (Builder $q): Builder => $q->where('status_settlement', $statusSettlement))
            ->latest()
            ->get();

        $stan->loadMissing('user:id,name,email');

        ActivityLogger::log(
            'Ubah',
            'Settlement',
            "Mencairkan dana stan {$stan->nama_stan} sejumlah Rp".number_format($hasilPencairan['total_dana_dicairkan'], 0, ',', '.'),
            $request->user(),
            ['stan_id' => $stan->id, 'jumlah_pesanan' => $hasilPencairan['jumlah_pesanan_dicairkan']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail settlement stan berhasil diambil.',
            'data' => [
                'stan' => $stan,
                'ringkasan' => [
                    'jumlah_pesanan_lunas' => $allPaidOrders->count(),
                    'jumlah_belum_dicairkan' => $allPaidOrders->where('status_settlement', 'belum_dicairkan')->count(),
                    'jumlah_sudah_dicairkan' => $allPaidOrders->where('status_settlement', 'sudah_dicairkan')->count(),
                    'total_pendapatan' => $totalPendapatan,
                    'saldo_belum_dicairkan' => $saldoBelumDicairkan,
                    'saldo_sudah_dicairkan' => $saldoSudahDicairkan,
                ],
                'pesanans' => $pesanans,
            ],
        ]);
    }

    /**
     * Menandai pesanan lunas milik suatu Stan sebagai 'sudah_dicairkan' (Settled).
     *
     * Mendukung pencairan seluruh saldo belum cair (opsional filter tanggal)
     * maupun pencairan parsial berdasarkan `pesanan_ids`.
     */
    public function settle(Request $request, Stan $stan): JsonResponse
    {
        $validated = $request->validate([
            'pesanan_ids' => ['nullable', 'array', 'min:1'],
            'pesanan_ids.*' => ['required_with:pesanan_ids', 'integer', 'exists:pesanans,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalSelesai = $validated['tanggal_selesai'] ?? null;
        $pesananIds = $validated['pesanan_ids'] ?? null;

        $hasilPencairan = DB::transaction(function () use ($stan, $tanggalMulai, $tanggalSelesai, $pesananIds): array {
            $query = $this->paidOrdersQuery($tanggalMulai, $tanggalSelesai)
                ->where('id_stan', $stan->id)
                ->where('status_settlement', 'belum_dicairkan')
                ->when($pesananIds !== null, fn (Builder $q): Builder => $q->whereIn('id', $pesananIds))
                ->lockForUpdate();

            $pesanansToSettle = $query->get();

            if ($pesanansToSettle->isEmpty()) {
                throw ValidationException::withMessages([
                    'settlement' => ['Tidak ada saldo pesanan lunas yang belum dicairkan untuk kriteria tersebut.'],
                ]);
            }

            $settledIds = $pesanansToSettle->pluck('id')->all();
            $totalDicairkan = (int) round((float) $pesanansToSettle->sum('total_harga'));

            Pesanan::query()
                ->whereIn('id', $settledIds)
                ->update([
                    'status_settlement' => 'sudah_dicairkan',
                    'updated_at' => now(),
                ]);

            return [
                'id_stan' => $stan->id,
                'nama_stan' => $stan->nama_stan,
                'jumlah_pesanan_dicairkan' => count($settledIds),
                'total_dana_dicairkan' => $totalDicairkan,
                'dicairkan_pada' => now()->toIso8601String(),
                'pesanan_ids' => $settledIds,
            ];
        });

        ActivityLogger::log(
            'Ubah',
            'Settlement',
            "Mencairkan dana stan {$stan->nama_stan} sejumlah Rp".number_format($hasilPencairan['total_dana_dicairkan'], 0, ',', '.'),
            $request->user(),
            ['stan_id' => $stan->id, 'jumlah_pesanan' => $hasilPencairan['jumlah_pesanan_dicairkan']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pencairan dana (settlement) ke stan berhasil diproses.',
            'data' => $hasilPencairan,
        ]);
    }

    /**
     * Query dasar pesanan yang pembayarannya sudah lunas (paid) di kasir terpusat QRIS dan tidak dibatalkan.
     */
    protected function paidOrdersQuery(?string $tanggalMulai = null, ?string $tanggalSelesai = null): Builder
    {
        return Pesanan::query()
            ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            ->whereHas('transaksi', function (Builder $query) use ($tanggalMulai, $tanggalSelesai): void {
                $query->where('status_pembayaran', 'paid')
                    ->when($tanggalMulai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '>=', $tanggalMulai))
                    ->when($tanggalSelesai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '<=', $tanggalSelesai));
            });
    }
}
