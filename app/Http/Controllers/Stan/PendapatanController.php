<?php

namespace App\Http\Controllers\Stan;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPencairan;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PendapatanController extends Controller
{
    /**
     * Rekap pendapatan, status settlement, dan riwayat pengajuan pencairan Stan milik Penjual.
     */
    public function index(Request $request): JsonResponse
    {
        $stan = $this->resolveOwnedStan($request);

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

        $baseQuery = $this->paidOrdersQuery($stan->id, $tanggalMulai, $tanggalSelesai);

        $allPaidOrders = (clone $baseQuery)->get(['id', 'total_harga', 'status_settlement']);

        $totalPendapatan = (int) round((float) $allPaidOrders->sum('total_harga'));
        $saldoBelumDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'belum_dicairkan')
            ->sum('total_harga'));
        $saldoSudahDicairkan = (int) round((float) $allPaidOrders
            ->where('status_settlement', 'sudah_dicairkan')
            ->sum('total_harga'));

        $walkInOrders = Pesanan::query()
            ->where('id_stan', $stan->id)
            ->where('tipe_pesanan', 'walk-in')
            ->where('status', '!=', 'dibatalkan')
            ->when($tanggalMulai !== null, fn (Builder $q): Builder => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== null, fn (Builder $q): Builder => $q->whereDate('created_at', '<=', $tanggalSelesai))
            ->get(['id', 'total_harga']);

        $totalWalkIn = (int) round((float) $walkInOrders->sum('total_harga'));

        $pesanans = (clone $baseQuery)
            ->with([
                'transaksi:id,kode_transaksi,status_pembayaran,paid_at',
                'pembeli:id,name',
                'meja:id,nomor',
                'menuPesanans.menu',
            ])
            ->when($statusSettlement !== null, fn (Builder $q): Builder => $q->where('status_settlement', $statusSettlement))
            ->latest()
            ->get();

        $pengajuanPencairans = collect();
        $pengajuanAktif = null;

        if (Schema::hasTable('pengajuan_pencairans')) {
            $pengajuanPencairans = PengajuanPencairan::query()
                ->with('processor:id,name')
                ->where('id_stan', $stan->id)
                ->latest()
                ->get();

            $pengajuanAktif = $pengajuanPencairans->firstWhere('status', 'menunggu');
        }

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
                    'jumlah_walk_in' => $walkInOrders->count(),
                    'total_walk_in' => $totalWalkIn,
                    'total_omzet_gabungan' => $totalPendapatan + $totalWalkIn,
                ],
                'pesanans' => $pesanans,
                'pengajuan_aktif' => $pengajuanAktif,
                'pengajuan_pencairans' => $pengajuanPencairans,
            ],
        ]);
    }

    /**
     * Mengajukan permintaan pencairan seluruh saldo pesanan online lunas yang belum dicairkan.
     */
    public function storeWithdrawalRequest(Request $request): JsonResponse
    {
        $stan = $this->resolveOwnedStan($request);

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        $validated = $request->validate([
            'catatan_tenant' => ['nullable', 'string', 'max:500'],
        ]);

        if ($stan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'stan' => ['Stan Anda belum aktif. Hanya stan aktif yang dapat mengajukan pencairan dana.'],
            ]);
        }

        if (blank($stan->bank_name) || blank($stan->bank_account_name) || blank($stan->bank_account_number)) {
            throw ValidationException::withMessages([
                'rekening' => ['Lengkapi data rekening pencairan pada menu Pengaturan Toko terlebih dahulu.'],
            ]);
        }

        if ($stan->bank_account_status !== 'terverifikasi') {
            throw ValidationException::withMessages([
                'rekening' => ['Rekening pencairan harus terverifikasi oleh administrator sebelum mengajukan pencairan.'],
            ]);
        }

        $user = $request->user();

        $pengajuan = DB::transaction(function () use ($stan, $user, $validated): PengajuanPencairan {
            $existingPending = PengajuanPencairan::query()
                ->where('id_stan', $stan->id)
                ->where('status', 'menunggu')
                ->lockForUpdate()
                ->exists();

            if ($existingPending) {
                throw ValidationException::withMessages([
                    'pengajuan' => ['Masih ada pengajuan pencairan yang sedang menunggu proses administrator.'],
                ]);
            }

            $unsettledOrders = $this->paidOrdersQuery($stan->id)
                ->where('status_settlement', 'belum_dicairkan')
                ->lockForUpdate()
                ->get(['id', 'total_harga']);

            if ($unsettledOrders->isEmpty()) {
                throw ValidationException::withMessages([
                    'saldo' => ['Tidak ada saldo pesanan online lunas yang dapat diajukan pencairannya.'],
                ]);
            }

            $totalNominal = (int) round((float) $unsettledOrders->sum('total_harga'));
            $pesananIds = $unsettledOrders->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

            $prefix = sprintf('WD-%s-', now()->format('Ymd'));
            $latestKode = PengajuanPencairan::query()
                ->where('kode_pengajuan', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('kode_pengajuan');

            $sequence = ($latestKode !== null ? (int) Str::afterLast($latestKode, '-') : 0) + 1;
            $kodePengajuan = sprintf('%s%04d', $prefix, $sequence);

            return PengajuanPencairan::query()->create([
                'kode_pengajuan' => $kodePengajuan,
                'id_stan' => $stan->id,
                'id_user' => $user?->id,
                'jumlah_pesanan' => count($pesananIds),
                'total_nominal' => $totalNominal,
                'pesanan_ids' => $pesananIds,
                'bank_name' => (string) $stan->bank_name,
                'bank_account_name' => (string) $stan->bank_account_name,
                'bank_account_number' => (string) $stan->bank_account_number,
                'catatan_tenant' => trim((string) ($validated['catatan_tenant'] ?? '')) ?: null,
                'status' => 'menunggu',
            ]);
        });

        ActivityLogger::log(
            'Tambah',
            'Settlement',
            "Mengajukan pencairan dana stan {$stan->nama_stan} ({$pengajuan->kode_pengajuan}) sejumlah Rp".number_format($pengajuan->total_nominal, 0, ',', '.'),
            $user,
            [
                'stan_id' => $stan->id,
                'pengajuan_pencairan_id' => $pengajuan->id,
                'total_nominal' => $pengajuan->total_nominal,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan pencairan dana berhasil dikirim ke administrator.',
            'data' => $pengajuan,
        ], 201);
    }

    protected function resolveOwnedStan(Request $request): ?Stan
    {
        $user = $request->user();

        if ($user->role === 'admin' && $request->filled('id_stan')) {
            return Stan::find($request->integer('id_stan'));
        }

        return $user->stan()->first();
    }

    protected function paidOrdersQuery(int $stanId, ?string $tanggalMulai = null, ?string $tanggalSelesai = null): Builder
    {
        return Pesanan::query()
            ->where('id_stan', $stanId)
            ->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            ->whereHas('transaksi', function (Builder $query) use ($tanggalMulai, $tanggalSelesai): void {
                $query->where('status_pembayaran', 'paid')
                    ->when($tanggalMulai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '>=', $tanggalMulai))
                    ->when($tanggalSelesai !== null, fn (Builder $q): Builder => $q->whereDate('paid_at', '<=', $tanggalSelesai));
            })
            ->whereDoesntHave('transaksi.refunds', function (Builder $refundQuery) use ($stanId): void {
                $refundQuery->whereIn('status', ['pending', 'approved', 'processed'])
                    ->where(function (Builder $scopeQuery) use ($stanId): void {
                        $scopeQuery->whereNull('id_stan')
                            ->orWhere('id_stan', $stanId);
                    });
            });
    }
}
