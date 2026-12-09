<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Stan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PendapatanController extends Controller
{
    /**
     * Rekap pendapatan & riwayat status settlement khusus Stan milik Penjual yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'admin' && $request->filled('id_stan')) {
            $stan = Stan::find($request->integer('id_stan'));
        } else {
            $stan = $user->stan;
        }

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        $validated = $request->validate([
            'status_settlement' => ['nullable', Rule::in(['belum_dicairkan', 'sudah_dicairkan'])],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalSelesai = $validated['tanggal_selesai'] ?? null;
        $statusSettlement = $validated['status_settlement'] ?? null;

        $baseQuery = Pesanan::query()
            ->where('id_stan', $stan->id)
            ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            ->whereHas('transaksi', function (Builder $query) use ($tanggalMulai, $tanggalSelesai): void {
                $query->where('status_pembayaran', 'paid')
                    ->when($tanggalMulai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '>=', $tanggalMulai))
                    ->when($tanggalSelesai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '<=', $tanggalSelesai));
            });

        $allPaidOrders = (clone $baseQuery)->get(['id', 'total_harga', 'status_settlement']);

        $totalPendapatan = (int) round((float) $allPaidOrders->sum('total_harga'));
        $saldoBelumDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'belum_dicairkan')
            ->sum('total_harga'));
        $saldoSudahDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'sudah_dicairkan')
            ->sum('total_harga'));

        $pesanans = (clone $baseQuery)
            ->with([
                'transaksi:id,kode_transaksi,status_pembayaran,paid_at',
                'pembeli:id,name',
                'meja:id,nomor',
                'menuPesanans',
            ])
            ->when($statusSettlement !== null, fn (Builder $q): Builder => $q->where('status_settlement', $statusSettlement))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Rekap pendapatan stan berhasil diambil.',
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
}
