<?php

namespace App\Contracts;

use App\Models\Transaksi;

interface PaymentGateway
{
    /**
     * Membuat sesi/tagihan pembayaran pada gateway aktif.
     *
     * @return array<string, mixed>
     */
    public function createPayment(Transaksi $transaksi, int $expiryMinutes = 15): array;

    /**
     * Mengambil status transaksi terkini langsung dari gateway.
     *
     * @return array<string, mixed>
     */
    public function fetchTransactionStatus(string $kodeTransaksi): array;

    /**
     * Memverifikasi keaslian payload webhook dari gateway.
     * Jika provider tidak menyediakan signature webhook, kembalikan false atau verifikasi sesuai mekanisme provider.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload): bool;

    /**
     * Memetakan payload status dari gateway ke status internal:
     * paid, pending, expired, atau cancelled.
     *
     * @param  array<string, mixed>  $payload
     */
    public function normalizeStatus(array $payload): string;

    /**
     * Menyinkronkan status Transaksi dan Pesanan berdasarkan status internal.
     *
     * @param  array<string, mixed>  $context
     */
    public function syncTransactionStatus(Transaksi $transaksi, string $internalStatus, array $context = []): Transaksi;

    /**
     * Membatalkan pesanan pending dan mengembalikan stok menu.
     */
    public function cancelPendingOrdersAndRestoreStock(Transaksi $lockedTransaksi, string $newPaymentStatus): void;

    /**
     * Memproses pengembalian dana (refund) pada payment gateway aktif.
     *
     * @return array<string, mixed>
     */
    public function refundTransaction(Transaksi $transaksi, int $amount, string $reason = ''): array;
}
