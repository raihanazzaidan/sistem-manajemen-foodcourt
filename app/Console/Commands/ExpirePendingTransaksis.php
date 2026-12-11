<?php

namespace App\Console\Commands;

use App\Models\PengaturanPembayaran;
use App\Models\Transaksi;
use App\Services\MidtransQrisService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingTransaksis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transaksi:expire-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membatalkan transaksi QRIS pending yang melewati batas waktu dan mengembalikan stok menu.';

    /**
     * Execute the console command.
     */
    public function handle(MidtransQrisService $midtransQrisService): int
    {
        if (! PengaturanPembayaran::current()->auto_cancel_expired) {
            $this->info('Pembatalan otomatis transaksi kedaluwarsa sedang dinonaktifkan.');

            return self::SUCCESS;
        }

        $expiredIds = Transaksi::query()
            ->where('status_pembayaran', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->pluck('id');

        $expiredCount = 0;

        foreach ($expiredIds as $transaksiId) {
            $wasExpired = DB::transaction(function () use ($transaksiId, $midtransQrisService): bool {
                $lockedTransaksi = Transaksi::query()
                    ->whereKey($transaksiId)
                    ->lockForUpdate()
                    ->first();

                if (
                    $lockedTransaksi === null
                    || $lockedTransaksi->status_pembayaran !== 'pending'
                    || $lockedTransaksi->expires_at === null
                    || $lockedTransaksi->expires_at->isFuture()
                ) {
                    return false;
                }

                $midtransQrisService->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'expired');

                return true;
            });

            if ($wasExpired) {
                $expiredCount++;
            }
        }

        $this->info("Berhasil memproses {$expiredCount} transaksi kedaluwarsa.");

        return self::SUCCESS;
    }
}
