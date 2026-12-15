<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\WebhookLog;
use App\Services\IpaymuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class IpaymuWebhookController extends Controller
{
    public function __construct(
        protected IpaymuService $ipaymuService
    ) {}

    /**
     * Menerima HTTP Notification (Webhook) dari iPaymu dan mengonfirmasi ulang status ke API iPaymu.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();
        $referenceId = trim((string) ($payload['reference_id'] ?? $payload['referenceId'] ?? ''));

        if (! $this->ipaymuService->verifyWebhookSignature($payload)) {
            WebhookLog::query()->create([
                'kode_transaksi' => $referenceId !== '' ? $referenceId : null,
                'event' => (string) ($payload['status'] ?? 'invalid_signature'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Signature webhook iPaymu tidak valid.',
            ], 403);
        }

        $transaksi = $referenceId !== ''
            ? Transaksi::query()->where('kode_transaksi', $referenceId)->first()
            : null;

        if ($transaksi === null) {
            WebhookLog::query()->create([
                'kode_transaksi' => $referenceId !== '' ? $referenceId : null,
                'event' => (string) ($payload['status'] ?? 'unknown'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $transactionId = trim((string) ($payload['trx_id'] ?? $payload['transactionId'] ?? $transaksi->payment_reference ?? ''));
        if ($transactionId === '') {
            WebhookLog::query()->create([
                'id_transaksi' => $transaksi->id,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'event' => (string) ($payload['status'] ?? 'missing_trx_id'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'ID transaksi iPaymu tidak ditemukan pada callback.',
            ], 422);
        }

        try {
            // Konfirmasi ulang status ke API iPaymu agar tidak hanya percaya isi webhook mentah.
            $verifiedResponse = $this->ipaymuService->fetchTransactionById($transactionId);
        } catch (RuntimeException $e) {
            WebhookLog::query()->create([
                'id_transaksi' => $transaksi->id,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'event' => (string) ($payload['status'] ?? 'verify_failed'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }

        $verifiedData = is_array($verifiedResponse['Data'] ?? null) ? $verifiedResponse['Data'] : [];
        $numericTransactionId = trim((string) ($verifiedData['TransactionId'] ?? $transactionId));
        if ($numericTransactionId !== '' && ctype_digit($numericTransactionId) && $transaksi->payment_reference !== $numericTransactionId) {
            $transaksi->update(['payment_reference' => $numericTransactionId]);
        }

        $internalStatus = $this->ipaymuService->normalizeStatus($verifiedResponse);
        $updatedTransaksi = $this->ipaymuService->syncTransactionStatus($transaksi, $internalStatus, $verifiedResponse);
        WebhookLog::query()->create([
            'id_transaksi' => $updatedTransaksi->id,
            'kode_transaksi' => $updatedTransaksi->kode_transaksi,
            'event' => (string) ($verifiedData['StatusDesc'] ?? $payload['status'] ?? 'notification'),
            'processing_status' => 'Normal',
            'payload' => $payload,
            'received_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi webhook iPaymu berhasil diproses.',
            'data' => [
                'kode_transaksi' => $updatedTransaksi->kode_transaksi,
                'status_pembayaran' => $updatedTransaksi->status_pembayaran,
            ],
        ]);
    }
}
