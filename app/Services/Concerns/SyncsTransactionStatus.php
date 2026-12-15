<?php

namespace App\Services\Concerns;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait SyncsTransactionStatus
{
    /**
     * Menyinkronkan status Transaksi dan seluruh Pesanan multi-stan berdasarkan status internal
     * ('paid', 'expired', 'cancelled', 'pending').
     *
     * @param  array<string, mixed>  $context
     */
    public function syncTransactionStatus(Transaksi $transaksi, string $internalStatus, array $context = []): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $internalStatus, $context): Transaksi {
            /** @var Transaksi $lockedTransaksi */
            $lockedTransaksi = Transaksi::query()
                ->whereKey($transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($internalStatus === 'paid') {
                if ($lockedTransaksi->status_pembayaran === 'pending') {
                    $paidAt = isset($context['settlement_time'])
                        ? Carbon::parse((string) $context['settlement_time'], 'Asia/Jakarta')
                        : now();

                    $updateData = [
                        'status_pembayaran' => 'paid',
                        'status' => 'sedang diproses',
                        'paid_at' => $paidAt,
                    ];

                    if (isset($context['transaction_id'])) {
                        $updateData['midtrans_transaction_id'] = (string) $context['transaction_id'];
                    }

                    $data = is_array($context['Data'] ?? null) ? $context['Data'] : $context;
                    if (isset($data['TransactionId'])) {
                        $updateData['payment_reference'] = (string) $data['TransactionId'];
                    } elseif (isset($context['payment_reference'])) {
                        $updateData['payment_reference'] = (string) $context['payment_reference'];
                    }

                    $lockedTransaksi->update($updateData);

                    Pesanan::query()
                        ->where('id_transaksi', $lockedTransaksi->id)
                        ->where('status', 'menunggu pembayaran')
                        ->update([
                            'status' => 'sedang diproses',
                        ]);
                } elseif ($lockedTransaksi->status_pembayaran !== 'paid') {
                    Log::warning('Mengabaikan transisi status paid untuk transaksi yang tidak lagi pending.', [
                        'transaksi_id' => $lockedTransaksi->id,
                        'kode_transaksi' => $lockedTransaksi->kode_transaksi,
                        'current_status' => $lockedTransaksi->status_pembayaran,
                    ]);
                }
            } elseif ($internalStatus === 'expired' && $lockedTransaksi->status_pembayaran === 'pending') {
                $this->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'expired');
            } elseif ($internalStatus === 'cancelled' && $lockedTransaksi->status_pembayaran === 'pending') {
                $this->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'cancelled');
            } elseif ($internalStatus === 'refunded' && $lockedTransaksi->status_pembayaran !== 'refunded') {
                $activePesanans = Pesanan::query()
                    ->with('menuPesanans')
                    ->where('id_transaksi', $lockedTransaksi->id)
                    ->where('status', '!=', 'dibatalkan')
                    ->lockForUpdate()
                    ->get();

                foreach ($activePesanans as $pesanan) {
                    foreach ($pesanan->menuPesanans as $item) {
                        if ($item->id_menu !== null) {
                            Menu::withTrashed()
                                ->whereKey($item->id_menu)
                                ->increment('stok', $item->jumlah);
                        }
                    }

                    $pesanan->update(['status' => 'dibatalkan']);
                }

                $lockedTransaksi->update([
                    'status_pembayaran' => 'refunded',
                    'status' => 'dibatalkan',
                ]);
            }

            return $lockedTransaksi->fresh([
                'pembeli',
                'pesanans.stan',
                'pesanans.meja',
                'pesanans.menuPesanans.menu',
                'refunds',
            ]);
        });
    }

    /**
     * Membatalkan seluruh pesanan yang masih menunggu pembayaran dan mengembalikan stok menu.
     */
    public function cancelPendingOrdersAndRestoreStock(Transaksi $lockedTransaksi, string $newPaymentStatus): void
    {
        $pendingPesanans = Pesanan::query()
            ->with('menuPesanans')
            ->where('id_transaksi', $lockedTransaksi->id)
            ->where('status', 'menunggu pembayaran')
            ->lockForUpdate()
            ->get();

        foreach ($pendingPesanans as $pesanan) {
            foreach ($pesanan->menuPesanans as $item) {
                if ($item->id_menu !== null) {
                    Menu::query()
                        ->whereKey($item->id_menu)
                        ->increment('stok', $item->jumlah);
                }
            }

            $pesanan->update([
                'status' => 'dibatalkan',
            ]);
        }

        $lockedTransaksi->update([
            'status_pembayaran' => $newPaymentStatus,
            'status' => 'dibatalkan',
        ]);
    }
}
