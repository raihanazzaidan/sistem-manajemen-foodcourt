<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Transaksi;
use App\Services\Concerns\SyncsTransactionStatus;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IpaymuService implements PaymentGateway
{
    use SyncsTransactionStatus;

    public function baseUrl(): string
    {
        $isProduction = filter_var(config('services.ipaymu.is_production', false), FILTER_VALIDATE_BOOLEAN);

        return $isProduction
            ? 'https://my.ipaymu.com'
            : 'https://sandbox.ipaymu.com';
    }

    protected function va(): string
    {
        $va = trim((string) config('services.ipaymu.va', ''));

        if ($va === '') {
            throw new RuntimeException('IPAYMU_VA belum dikonfigurasi pada file .env.');
        }

        return $va;
    }

    protected function apiKey(): string
    {
        $apiKey = trim((string) config('services.ipaymu.api_key', ''));

        if ($apiKey === '') {
            throw new RuntimeException('IPAYMU_API_KEY belum dikonfigurasi pada file .env.');
        }

        return $apiKey;
    }

    /**
     * Menghasilkan signature HMAC-SHA256 sesuai spesifikasi iPaymu API v2.
     * Sumber: https://docs.ipaymu.com (Authentication / Signature)
     */
    public function signature(string $method, string $bodyJson): string
    {
        $bodyHash = strtolower(hash('sha256', $bodyJson));
        $stringToSign = strtoupper($method) . ':' . $this->va() . ':' . $bodyHash . ':' . $this->apiKey();

        return hash_hmac('sha256', $stringToSign, $this->apiKey());
    }

    /**
     * Mengirim request HTTP ke iPaymu API v2.
     * Body di-encode sekali dengan JSON_UNESCAPED_SLASHES agar identik antara hash signature dan payload terkirim.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function request(string $method, string $endpoint, array $body = []): array
    {
        $upperMethod = strtoupper($method);
        $bodyJson = $body === [] ? '' : (string) json_encode($body, JSON_UNESCAPED_SLASHES);
        $hashSource = $body === [] ? '{}' : $bodyJson;
        $timestamp = now()->format('YmdHis');
        $signature = $this->signature($upperMethod, $hashSource);

        $pendingRequest = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'va' => $this->va(),
            'signature' => $signature,
            'timestamp' => $timestamp,
        ])->timeout(20);

        $url = $this->baseUrl() . $endpoint;

        /** @var Response $response */
        $response = match ($upperMethod) {
            'GET' => $pendingRequest->get($url, $body),
            default => $pendingRequest->withBody($bodyJson === '' ? '{}' : $bodyJson, 'application/json')->send($upperMethod, $url),
        };

        /** @var array<string, mixed> $decoded */
        $decoded = $response->json() ?? [];
        $apiStatus = (int) ($decoded['Status'] ?? $response->status());

        if (! $response->successful() || $apiStatus !== 200) {
            $message = (string) ($decoded['Message'] ?? $decoded['message'] ?? 'Gagal berkomunikasi dengan iPaymu.');
            throw new RuntimeException("iPaymu Error ({$apiStatus}) [url={$this->baseUrl()}]: {$message}");
        }

        return $decoded;
    }

    /**
     * Mengambil daftar payment channel aktif dari iPaymu (GET /api/v2/payment-channels).
     *
     * @return array<string, mixed>
     */
    public function paymentChannels(): array
    {
        return $this->request('GET', '/api/v2/payment-channels');
    }

    /**
     * Membuat sesi pembayaran redirect iPaymu (POST /api/v2/payment).
     * Sumber: https://docs.ipaymu.com (Redirect Payment)
     *
     * @return array{
     *     payment_url: string,
     *     session_id: ?string,
     *     expires_at: Carbon,
     *     raw: array<string, mixed>
     * }
     */
    public function createPayment(Transaksi $transaksi, int $expiryMinutes = 15): array
    {
        $transaksi->loadMissing(['pembeli', 'pesanans.stan', 'pesanans.menuPesanans']);

        $products = [];
        $qtys = [];
        $prices = [];
        $itemsTotal = 0;

        foreach ($transaksi->pesanans as $pesanan) {
            $namaStan = $pesanan->stan?->nama_stan ?? 'Stan';
            foreach ($pesanan->menuPesanans as $item) {
                $qty = (int) $item->jumlah;
                $price = (int) round((float) $item->harga);
                $products[] = mb_substr("{$item->nama_menu} ({$namaStan})", 0, 100);
                $qtys[] = $qty;
                $prices[] = $price;
                $itemsTotal += $qty * $price;
            }
        }

        // Pastikan total item sama persis dengan total_bayar agar tidak ditolak iPaymu
        if ($products === [] || $itemsTotal !== (int) $transaksi->total_bayar) {
            $products = ["Pembayaran Pesanan {$transaksi->kode_transaksi}"];
            $qtys = [1];
            $prices = [(int) $transaksi->total_bayar];
        }

        // Catatan: di localhost, notifyUrl/returnUrl/cancelUrl memerlukan URL publik (bukan localhost/tunnel terblokir).
        $configuredNotifyUrl = trim((string) config('services.ipaymu.notify_url', ''));
        $configuredReturnUrl = trim((string) config('services.ipaymu.return_url', ''));
        $configuredCancelUrl = trim((string) config('services.ipaymu.cancel_url', ''));

        $defaultPembayaranUrl = url('/mahasiswa/pembayaran?order=' . urlencode($transaksi->kode_transaksi));
        $notifyUrl = $configuredNotifyUrl !== '' ? $configuredNotifyUrl : route('webhooks.ipaymu');
        $returnUrl = $configuredReturnUrl !== ''
            ? $configuredReturnUrl . (str_contains($configuredReturnUrl, '?') ? '&' : '?') . 'order=' . urlencode($transaksi->kode_transaksi)
            : $defaultPembayaranUrl;
        $cancelUrl = $configuredCancelUrl !== ''
            ? $configuredCancelUrl . (str_contains($configuredCancelUrl, '?') ? '&' : '?') . 'order=' . urlencode($transaksi->kode_transaksi)
            : $defaultPembayaranUrl;

        $payload = [
            'product' => $products,
            'qty' => $qtys,
            'price' => $prices,
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl,
            'notifyUrl' => $notifyUrl,
            'referenceId' => $transaksi->kode_transaksi,
            'buyerName' => $transaksi->pembeli?->name ?? 'Pembeli',
            'buyerEmail' => $transaksi->pembeli?->email ?? 'pembeli@foodcourt.test',
            'buyerPhone' => '081234567890',
            'paymentMethod' => 'qris',
            // TODO(verifikasi): Pastikan di sandbox iPaymu apakah redirect /api/v2/payment mendukung expiredType=minutes atau hanya expired dalam jam.
            'expired' => max(1, $expiryMinutes),
            'expiredType' => 'minutes',
        ];

        $body = $this->request('POST', '/api/v2/payment', $payload);

        $data = is_array($body['Data'] ?? null) ? $body['Data'] : [];
        $paymentUrl = isset($data['Url']) ? trim((string) $data['Url']) : '';
        $sessionId = isset($data['SessionID']) ? (string) $data['SessionID'] : null;

        if ($paymentUrl === '') {
            throw new RuntimeException('iPaymu tidak mengembalikan URL halaman pembayaran (Data.Url).');
        }

        return [
            'payment_url' => $paymentUrl,
            'session_id' => $sessionId,
            'expires_at' => now()->addMinutes($expiryMinutes),
            'raw' => $body,
        ];
    }

    /**
     * iPaymu tidak menyediakan endpoint automated refund API publik untuk QRIS;
     * refund dilakukan melalui dashboard merchant iPaymu setelah persetujuan admin.
     *
     * @return array<string, mixed>
     */
    public function refundTransaction(Transaksi $transaksi, int $amount, string $reason = ''): array
    {
        return [
            'supported' => false,
            'manual_required' => true,
            'message' => 'Persetujuan internal berhasil. Proses pengembalian dana iPaymu dilakukan melalui dashboard merchant iPaymu.',
        ];
    }

    /**
     * Mengambil status transaksi dari iPaymu berdasarkan kode transaksi internal.
     * Menggunakan payment_reference (transactionId iPaymu) dari tabel transaksis.
     *
     * @return array<string, mixed>
     */
    public function fetchTransactionStatus(string $kodeTransaksi): array
    {
        $transaksi = Transaksi::query()
            ->where('kode_transaksi', $kodeTransaksi)
            ->first();

        $transactionId = trim((string) ($transaksi?->payment_reference ?? ''));

        if ($transactionId === '') {
            // TODO(verifikasi): Sebelum webhook pertama masuk, payment_reference berisi SessionID; pastikan apakah /api/v2/transaction menerima SessionID atau hanya trx_id.
            throw new RuntimeException('Referensi transaksi iPaymu belum tersedia untuk pengecekan status.');
        }

        return $this->fetchTransactionById($transactionId);
    }

    /**
     * Mengambil status transaksi dari iPaymu menggunakan transactionId (POST /api/v2/transaction).
     * Sumber: https://docs.ipaymu.com (Check Transaction)
     *
     * @return array<string, mixed>
     */
    public function fetchTransactionById(string $transactionId): array
    {
        return $this->request('POST', '/api/v2/transaction', [
            'transactionId' => $transactionId,
            'account' => $this->va(),
        ]);
    }

    /**
     * Memverifikasi keaslian callback webhook iPaymu menggunakan header X-Signature (HMAC-SHA256 dengan VA sebagai secret key).
     * Sumber: https://docs.ipaymu.com (Webhook / Callback Signature)
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload): bool
    {
        $headerSignature = trim((string) request()->header('X-Signature', ''));
        if ($headerSignature === '') {
            return false;
        }

        // TODO(verifikasi): Pastikan format payload yang di-hash pada X-Signature iPaymu (raw body vs sorted payload) sesuai pengaturan Content-Type di dashboard iPaymu.
        $rawContent = (string) request()->getContent();
        $bodyToHash = $rawContent !== '' ? $rawContent : (string) json_encode($payload, JSON_UNESCAPED_SLASHES);
        $expectedSignature = hash_hmac('sha256', $bodyToHash, $this->va());

        return hash_equals($expectedSignature, $headerSignature);
    }

    /**
     * Memetakan status response iPaymu (/api/v2/transaction atau callback) ke status internal.
     * Sumber: https://docs.ipaymu.com (Check Transaction: Data.Status 1=Berhasil, 0=Pending, -2=Expired).
     *
     * @param  array<string, mixed>  $payload
     */
    public function normalizeStatus(array $payload): string
    {
        $data = is_array($payload['Data'] ?? null) ? $payload['Data'] : $payload;

        if (isset($data['PaidStatus']) && strtolower((string) $data['PaidStatus']) === 'paid') {
            return 'paid';
        }

        if (isset($data['Status'])) {
            $numericStatus = (int) $data['Status'];
            if ($numericStatus === 1) {
                return 'paid';
            }
            if ($numericStatus === -2) {
                return 'expired';
            }
            if ($numericStatus === 2) {
                return 'cancelled';
            }
            if ($numericStatus === 0) {
                return 'pending';
            }
        }

        $textStatus = strtolower(trim((string) ($data['StatusDesc'] ?? $data['status'] ?? '')));

        return match ($textStatus) {
            'berhasil', 'paid', 'settled', 'success' => 'paid',
            'expired', 'kadaluarsa' => 'expired',
            'batal', 'cancelled', 'canceled', 'failed', 'gagal' => 'cancelled',
            default => 'pending',
        };
    }
}
