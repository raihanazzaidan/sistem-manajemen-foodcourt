<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Transaksi;
use App\Services\Concerns\SyncsTransactionStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransQrisService implements PaymentGateway
{
    use SyncsTransactionStatus {
        syncTransactionStatus as protected syncInternalTransactionStatus;
    }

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
     * Membuat pembayaran melalui gateway Midtrans QRIS.
     *
     * @return array{
     *     midtrans_transaction_id: ?string,
     *     qr_string: ?string,
     *     qr_url: ?string,
     *     expires_at: Carbon,
     *     raw: array<string, mixed>
     * }
     */
    public function createPayment(Transaksi $transaksi, int $expiryMinutes = 15): array
    {
        return $this->createQrisCharge($transaksi, $expiryMinutes);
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
            ->post($this->baseUrl() . '/v2/charge', $payload);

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
                ? mb_substr($activeKey, 0, 14) . '...' . mb_substr($activeKey, -4)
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
     * Mengajukan refund ke Midtrans Core API (/v2/{order_id}/refund).
     *
     * @return array<string, mixed>
     */
    public function refundTransaction(Transaksi $transaksi, int $amount, string $reason = ''): array
    {
        if (blank($transaksi->midtrans_transaction_id) && blank($transaksi->payment_reference)) {
            return [
                'supported' => false,
                'manual_required' => false,
                'message' => 'Transaksi tidak memiliki referensi gateway eksternal; status internal diperbarui.',
            ];
        }

        $payload = [
            'amount' => $amount,
            'reason' => $reason !== '' ? mb_substr($reason, 0, 250) : 'Refund disetujui oleh admin foodcourt',
        ];

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl() . "/v2/{$transaksi->kode_transaksi}/refund", $payload);

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];
        $statusCode = (string) ($body['status_code'] ?? $response->status());

        if (! $response->successful() || ! in_array($statusCode, ['200', '201', '412'], true)) {
            $statusMessage = (string) ($body['status_message'] ?? 'Gagal memproses refund ke Midtrans.');
            throw new RuntimeException("Midtrans Refund Error ({$statusCode}): {$statusMessage}");
        }

        return [
            'supported' => true,
            'manual_required' => false,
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
            ->get($this->baseUrl() . "/v2/{$kodeTransaksi}/status");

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

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey());

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Memetakan status transaksi Midtrans ke status internal.
     *
     * @param  array<string, mixed>  $payload
     */
    public function normalizeStatus(array $payload): string
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
            return 'paid';
        }

        if ($transactionStatus === 'expire') {
            return 'expired';
        }

        if (in_array($transactionStatus, ['cancel', 'deny', 'failure'], true)) {
            return 'cancelled';
        }

        if ($transactionStatus === 'refund') {
            return 'refunded';
        }

        return 'pending';
    }

    /**
     * Menyinkronkan status Transaksi dan seluruh Pesanan multi-stan berdasarkan status internal
     * atau payload mentah Midtrans (untuk kompatibilitas MidtransWebhookController).
     *
     * @param  string|array<string, mixed>  $statusOrPayload
     * @param  array<string, mixed>  $context
     */
    public function syncTransactionStatus(Transaksi $transaksi, string|array $statusOrPayload, array $context = []): Transaksi
    {
        if (is_array($statusOrPayload)) {
            $internalStatus = $this->normalizeStatus($statusOrPayload);
            $mergedContext = array_merge($statusOrPayload, $context);

            return $this->syncInternalTransactionStatus($transaksi, $internalStatus, $mergedContext);
        }

        return $this->syncInternalTransactionStatus($transaksi, $statusOrPayload, $context);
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
