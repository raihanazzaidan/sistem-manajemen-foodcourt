<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\WebhookLog;
use App\Services\MidtransQrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(
        protected MidtransQrisService $midtransQrisService
    ) {}

    /**
     * Menerima HTTP Notification (Webhook) otomatis dari Midtrans.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        if (! $this->midtransQrisService->verifyWebhookSignature($payload)) {
            WebhookLog::query()->create([
                'kode_transaksi' => $payload['order_id'] ?? null,
                'event' => (string) ($payload['transaction_status'] ?? 'unknown'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Signature key Midtrans tidak valid.',
            ], 403);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $transaksi = Transaksi::query()
            ->where('kode_transaksi', $orderId)
            ->first();

        if ($transaksi === null) {
            WebhookLog::query()->create([
                'kode_transaksi' => $orderId !== '' ? $orderId : null,
                'event' => (string) ($payload['transaction_status'] ?? 'unknown'),
                'processing_status' => 'Bermasalah',
                'payload' => $payload,
                'received_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $updatedTransaksi = $this->midtransQrisService->syncTransactionStatus($transaksi, $payload);

        WebhookLog::query()->create([
            'id_transaksi' => $updatedTransaksi->id,
            'kode_transaksi' => $updatedTransaksi->kode_transaksi,
            'event' => (string) ($payload['transaction_status'] ?? 'notification'),
            'processing_status' => 'Normal',
            'payload' => $payload,
            'received_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi webhook berhasil diproses.',
            'data' => [
                'kode_transaksi' => $updatedTransaksi->kode_transaksi,
                'status_pembayaran' => $updatedTransaksi->status_pembayaran,
            ],
        ]);
    }
}
