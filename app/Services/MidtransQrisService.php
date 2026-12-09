<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransQrisService
{
    public function baseUrl(): string
    {
        $isProduction = filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);

        return $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    protected function serverKey(): string
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada file .env.');
        }

        return $serverKey;
    }

    /**
     * Membuat tagihan QRIS Dinamis melalui Midtrans Core API (/v2/charge).
     *
     * @return array{
     *     midtrans_transaction_id: ?string,
     *     qr_string: ?string,
     *     qr_url: ?string,
     *     expires_at: Carbon,
     *     raw: array<string, mixed>
     * }
     */
    public function createQrisCharge(Transaksi $transaksi, int $expiryMinutes = 15): array
    {
        $transaksi->loadMissing(['pembeli', 'pesanans.stan', 'pesanans.menuPesanans']);

        $itemDetails = [];
        foreach ($transaksi->pesanans as $pesanan) {
            $namaStan = $pesanan->stan?->nama_stan ?? 'Stan';
            foreach ($pesanan->menuPesanans as $item) {
                $itemDetails[] = [
                    'id' => (string) $item->id,
                    'price' => (int) round((float) $item->harga),
                    'quantity' => (int) $item->jumlah,
                    'name' => mb_substr("{$item->nama_menu} ({$namaStan})", 0, 50),
                ];
            }
        }

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $transaksi->kode_transaksi,
                'gross_amount' => (int) $transaksi->total_bayar,
            ],
            'customer_details' => [
                'first_name' => $transaksi->pembeli?->name ?? 'Pembeli',
                'email' => $transaksi->pembeli?->email ?? 'pembeli@foodcourt.test',
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
            'custom_expiry' => [
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ];

        if ($itemDetails !== []) {
            $payload['item_details'] = $itemDetails;
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl().'/v2/charge', $payload);

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];
        $statusCode = (string) ($body['status_code'] ?? $response->status());

        if (! $response->successful() || $statusCode !== '201') {
            $errorMessages = isset($body['error_messages']) && is_array($body['error_messages'])
                ? implode('; ', $body['error_messages'])
                : null;
            $rawFallback = trim($response->body()) !== '' ? mb_substr(trim($response->body()), 0, 200) : null;
            $statusMessage = (string) ($body['status_message'] ?? $body['message'] ?? $errorMessages ?? $rawFallback ?? 'Gagal membuat tagihan QRIS ke Midtrans.');

            $activeKey = $this->serverKey();
            $maskedKey = mb_strlen($activeKey) > 14
                ? mb_substr($activeKey, 0, 14).'...'.mb_substr($activeKey, -4)
                : 'key-pendek';

            throw new RuntimeException("Midtrans Error ({$statusCode}) [key={$maskedKey}, url={$this->baseUrl()}]: {$statusMessage}");
        }

        $qrUrl = $this->extractQrUrl($body['actions'] ?? []);
        $expiresAt = isset($body['expiry_time'])
            ? Carbon::parse((string) $body['expiry_time'])
            : now()->addMinutes($expiryMinutes);

        return [
            'midtrans_transaction_id' => isset($body['transaction_id']) ? (string) $body['transaction_id'] : null,
            'qr_string' => isset($body['qr_string']) ? (string) $body['qr_string'] : null,
            'qr_url' => $qrUrl,
            'expires_at' => $expiresAt,
            'raw' => $body,
        ];
    }

    /**
     * Mengambil status transaksi terkini langsung dari Midtrans (/v2/{order_id}/status).
     *
     * @return array<string, mixed>
     */
    public function fetchTransactionStatus(string $kodeTransaksi): array
    {
        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl()."/v2/{$kodeTransaksi}/status");

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        if (! $response->successful() || ! isset($body['transaction_status'])) {
            $statusCode = (string) ($body['status_code'] ?? $response->status());
            $statusMessage = (string) ($body['status_message'] ?? 'Gagal mengecek status transaksi ke Midtrans.');
            throw new RuntimeException("Midtrans Status Error ({$statusCode}): {$statusMessage}");
        }

        return $body;
    }

    /**
     * Memverifikasi signature_key pada notifikasi Webhook Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey());

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Menyinkronkan status Transaksi dan seluruh Pesanan multi-stan berdasarkan payload Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    public function syncTransactionStatus(Transaksi $transaksi, array $payload): Transaksi
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        return DB::transaction(function () use ($transaksi, $payload, $transactionStatus, $fraudStatus): Transaksi {
            /** @var Transaksi $lockedTransaksi */
            $lockedTransaksi = Transaksi::query()
                ->whereKey($transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isPaid = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($isPaid && $lockedTransaksi->status_pembayaran !== 'paid') {
                $paidAt = isset($payload['settlement_time'])
                    ? Carbon::parse((string) $payload['settlement_time'])
                    : now();

                $lockedTransaksi->update([
                    'status_pembayaran' => 'paid',
                    'status' => 'sedang diproses',
                    'paid_at' => $paidAt,
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $lockedTransaksi->midtrans_transaction_id,
                ]);

                Pesanan::query()
                    ->where('id_transaksi', $lockedTransaksi->id)
                    ->where('status', 'menunggu pembayaran')
                    ->update([
                        'status' => 'sedang diproses',
                    ]);
            } elseif ($transactionStatus === 'expire' && $lockedTransaksi->status_pembayaran === 'pending') {
                $this->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'expired');
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'failure'], true) && $lockedTransaksi->status_pembayaran === 'pending') {
                $this->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'cancelled');
            }

            return $lockedTransaksi->fresh([
                'pembeli',
                'pesanans.stan',
                'pesanans.meja',
                'pesanans.menuPesanans',
            ]);
        });
    }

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

    /**
     * @param  array<int, mixed>  $actions
     */
    protected function extractQrUrl(array $actions): ?string
    {
        foreach (['generate-qr-code', 'generate-qr-code-v2'] as $preferredAction) {
            foreach ($actions as $action) {
                if (is_array($action) && ($action['name'] ?? null) === $preferredAction && ! empty($action['url'])) {
                    return (string) $action['url'];
                }
            }
        }

        foreach ($actions as $action) {
            if (is_array($action) && ! empty($action['url'])) {
                return (string) $action['url'];
            }
        }

        return null;
    }
}
