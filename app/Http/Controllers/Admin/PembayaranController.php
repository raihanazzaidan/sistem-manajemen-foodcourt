<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\PengaturanPembayaran;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Models\WebhookLog;
use App\Services\ActivityLogger;
use App\Services\IpaymuService;
use App\Services\MidtransQrisService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class PembayaranController extends Controller
{
    public function __construct(
        protected PaymentGateway $paymentGateway
    ) {}

    /**
     * Mengambil pengaturan pembayaran dan status integrasi Midtrans.
     */
    public function settings(): JsonResponse
    {
        $settings = PengaturanPembayaran::current();

        return response()->json([
            'success' => true,
            'data' => [
                'settings' => $this->formatSettings($settings),
                'integration' => $this->integrationStatus($settings),
            ],
        ]);
    }

    /**
     * Memperbarui pengaturan pembayaran QRIS Dinamis.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qris_enabled' => ['required', 'boolean'],
            'qris_expiry_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'payment_timeout_minutes' => ['required', 'integer', 'min:5', 'max:1440', 'gte:qris_expiry_minutes'],
            'auto_cancel_expired' => ['required', 'boolean'],
            'allow_repayment' => ['required', 'boolean'],
            'max_payment_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'payment_instructions' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_timeout_minutes.gte' => 'Batas waktu pembayaran tidak boleh lebih singkat dari masa berlaku QRIS.',
        ]);

        $activeGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
        $providerLabel = $activeGateway === 'ipaymu' ? 'iPaymu' : 'Midtrans';
        $gatewayConfigured = $activeGateway === 'ipaymu'
            ? trim((string) config('services.ipaymu.va', '')) !== '' && trim((string) config('services.ipaymu.api_key', '')) !== ''
            : trim((string) config('services.midtrans.server_key', '')) !== '';

        if ($validated['qris_enabled'] && ! $gatewayConfigured) {
            return response()->json([
                'success' => false,
                'message' => "Konfigurasi {$providerLabel} belum lengkap. QRIS belum dapat diaktifkan.",
            ], 422);
        }

        $settings = PengaturanPembayaran::current();
        $settings->update($validated);

        ActivityLogger::log(
            'Ubah',
            'Pembayaran',
            'Memperbarui pengaturan pembayaran QRIS Dinamis',
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'pengaturan', 'qris_enabled' => $settings->qris_enabled]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan pembayaran berhasil disimpan.',
            'data' => [
                'settings' => $this->formatSettings($settings->fresh()),
                'integration' => $this->integrationStatus($settings->fresh()),
            ],
        ]);
    }

    /**
     * Monitoring daftar transaksi pembayaran.
     */
    public function transactions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('tanggal_mulai'), ['after_or_equal:tanggal_mulai'])],
        ]);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $startDate = (string) ($validated['tanggal_mulai'] ?? '');
        $endDate = (string) ($validated['tanggal_selesai'] ?? '');

        $query = Transaksi::query()
            ->with(['pembeli:id,name,email', 'pesanans.stan:id,nama_stan'])
            ->latest();

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('pembeli', function (Builder $pembeli) use ($search): void {
                        $pembeli->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pesanans.stan', function (Builder $stan) use ($search): void {
                        $stan->where('nama_stan', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== '' && $status !== 'Semua') {
            $mappedStatus = match ($status) {
                'settlement' => 'paid',
                'expire' => 'expired',
                'cancel' => 'cancelled',
                'refund' => 'refunded',
                default => $status,
            };
            $query->where('status_pembayaran', $mappedStatus);
        }

        if ($startDate !== '') {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== '') {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $items = $query->take(100)->get()->map(function (Transaksi $transaksi): array {
            $tenantNames = $transaksi->pesanans
                ->pluck('stan.nama_stan')
                ->filter()
                ->unique()
                ->implode(', ');

            return [
                'id' => $transaksi->id,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'nama_pembeli' => $transaksi->pembeli?->name ?? '-',
                'email_pembeli' => $transaksi->pembeli?->email ?? '-',
                'nama_tenant' => $tenantNames !== '' ? $tenantNames : '-',
                'total_bayar' => (int) $transaksi->total_bayar,
                'created_at' => $transaksi->created_at?->toIso8601String(),
                'status_pembayaran' => $transaksi->status_pembayaran,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
            ],
        ]);
    }

    /**
     * Memeriksa dan menyinkronkan status transaksi ke Midtrans.
     */
    public function syncTransaction(Request $request, Transaksi $transaksi): JsonResponse
    {
        try {
            $gateway = $this->resolveGatewayForTransaksi($transaksi);
            $gatewayPayload = $gateway->fetchTransactionStatus($transaksi->kode_transaksi);
            $internalStatus = $gateway->normalizeStatus($gatewayPayload);
            $updated = $gateway->syncTransactionStatus($transaksi, $internalStatus, $gatewayPayload);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $settings = PengaturanPembayaran::current();
        $settings->update(['last_sync_at' => now()]);

        ActivityLogger::log(
            'Ubah',
            'Pembayaran',
            "Sinkronisasi status transaksi {$updated->kode_transaksi} ({$updated->status_pembayaran})",
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'transaksi', 'kode_transaksi' => $updated->kode_transaksi]
        );

        return response()->json([
            'success' => true,
            'message' => "Status transaksi {$updated->kode_transaksi} berhasil disinkronkan ({$updated->status_pembayaran}).",
            'data' => [
                'id' => $updated->id,
                'kode_transaksi' => $updated->kode_transaksi,
                'status_pembayaran' => $updated->status_pembayaran,
            ],
        ]);
    }

    /**
     * Daftar permintaan pengembalian dana (refund).
     */
    public function refunds(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('tanggal_mulai'), ['after_or_equal:tanggal_mulai'])],
        ]);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $startDate = (string) ($validated['tanggal_mulai'] ?? '');
        $endDate = (string) ($validated['tanggal_selesai'] ?? '');

        $query = Refund::query()
            ->with(['pembeli:id,name', 'stan:id,nama_stan', 'transaksi.pesanans:id,id_transaksi,id_stan,status'])
            ->latest();

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('pembeli', function (Builder $pembeli) use ($search): void {
                        $pembeli->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== '' && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($startDate !== '') {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== '') {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $items = $query->take(100)->get()->map(fn (Refund $refund): array => [
            'id' => $refund->id,
            'kode_transaksi' => $refund->kode_transaksi,
            'nama_pembeli' => $refund->pembeli?->name ?? '-',
            'nama_tenant' => $refund->stan?->nama_stan ?? '-',
            'alasan' => $refund->alasan,
            'nominal' => (int) $refund->nominal,
            'created_at' => $refund->created_at?->toIso8601String(),
            'status' => $refund->status,
            'can_approve' => ! $this->hasReadyOrCompletedOrder($refund),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
            ],
        ]);
    }

    /**
     * Menyetujui permintaan refund.
     */
    public function approveRefund(Request $request, Refund $refund): JsonResponse
    {
        try {
            $refund->loadMissing('transaksi.pesanans');

            if ($refund->status !== 'pending') {
                throw new \DomainException('Permintaan refund ini sudah diproses sebelumnya.');
            }

            if ($this->hasReadyOrCompletedOrder($refund)) {
                throw new \DomainException('Refund tidak dapat disetujui karena pesanan sudah siap diambil atau selesai.');
            }

            if ($this->hasSettledOrder($refund)) {
                throw new \DomainException('Refund tidak dapat disetujui karena pesanan terkait sudah dicairkan ke stan.');
            }

            $gatewayResult = ['manual_required' => false];

            if ($refund->transaksi !== null && $refund->transaksi->status_pembayaran === 'paid') {
                $gateway = $this->resolveGatewayForTransaksi($refund->transaksi);
                $gatewayResult = $gateway->refundTransaction(
                    $refund->transaksi,
                    (int) $refund->nominal,
                    (string) $refund->alasan
                );
            }

            DB::transaction(function () use ($request, $refund): void {
                /** @var Refund $lockedRefund */
                $lockedRefund = Refund::query()
                    ->with('transaksi.pesanans')
                    ->whereKey($refund->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedRefund->status !== 'pending') {
                    throw new \DomainException('Permintaan refund ini sudah diproses sebelumnya.');
                }

                if ($this->hasReadyOrCompletedOrder($lockedRefund)) {
                    throw new \DomainException('Refund tidak dapat disetujui karena pesanan sudah siap diambil atau selesai.');
                }

                if ($this->hasSettledOrder($lockedRefund)) {
                    throw new \DomainException('Refund tidak dapat disetujui karena pesanan terkait sudah dicairkan ke stan.');
                }

                $lockedRefund->update([
                    'status' => 'approved',
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                ]);

                /** @var Transaksi|null $lockedTransaksi */
                $lockedTransaksi = Transaksi::query()
                    ->whereKey($lockedRefund->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTransaksi === null) {
                    return;
                }

                $targetOrdersQuery = Pesanan::query()
                    ->with('menuPesanans')
                    ->where('id_transaksi', $lockedTransaksi->id)
                    ->where('status', '!=', 'dibatalkan')
                    ->lockForUpdate();

                if ($lockedRefund->id_stan !== null) {
                    $targetOrdersQuery->where('id_stan', (int) $lockedRefund->id_stan);
                }

                $targetOrders = $targetOrdersQuery->get();

                foreach ($targetOrders as $pesanan) {
                    foreach ($pesanan->menuPesanans as $item) {
                        if ($item->id_menu !== null) {
                            Menu::withTrashed()
                                ->whereKey($item->id_menu)
                                ->increment('stok', $item->jumlah);
                        }
                    }

                    $pesanan->update([
                        'status' => 'dibatalkan',
                    ]);
                }

                $hasRemainingActiveOrders = Pesanan::query()
                    ->where('id_transaksi', $lockedTransaksi->id)
                    ->where('status', '!=', 'dibatalkan')
                    ->exists();

                if (! $hasRemainingActiveOrders) {
                    $lockedTransaksi->update([
                        'status_pembayaran' => 'refunded',
                        'status' => 'dibatalkan',
                    ]);
                }
            });
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        ActivityLogger::log(
            'Ubah',
            'Pembayaran',
            "Menyetujui permintaan refund transaksi {$refund->kode_transaksi}",
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'refund', 'refund_id' => $refund->id]
        );

        $message = ($gatewayResult['manual_required'] ?? false)
            ? "Permintaan refund {$refund->kode_transaksi} disetujui. Silakan lanjutkan transfer refund pada dashboard iPaymu."
            : "Permintaan refund {$refund->kode_transaksi} berhasil disetujui.";

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $refund->fresh(),
        ]);
    }

    /**
     * Menolak permintaan refund dengan alasan.
     */
    public function rejectRefund(Request $request, Refund $refund): JsonResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $refund, $validated): void {
                /** @var Refund $lockedRefund */
                $lockedRefund = Refund::query()
                    ->whereKey($refund->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedRefund->status !== 'pending') {
                    throw new \DomainException('Permintaan refund ini sudah diproses sebelumnya.');
                }

                $lockedRefund->update([
                    'status' => 'rejected',
                    'alasan_penolakan' => $validated['alasan'],
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        ActivityLogger::log(
            'Ubah',
            'Pembayaran',
            "Menolak permintaan refund transaksi {$refund->kode_transaksi}",
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'refund', 'refund_id' => $refund->id, 'alasan' => $validated['alasan']]
        );

        return response()->json([
            'success' => true,
            'message' => "Permintaan refund {$refund->kode_transaksi} berhasil ditolak.",
            'data' => $refund->fresh(),
        ]);
    }

    /**
     * Status integrasi Midtrans dan riwayat notifikasi webhook.
     */
    public function integration(): JsonResponse
    {
        $settings = PengaturanPembayaran::current();
        $webhookLogs = WebhookLog::query()
            ->latest('received_at')
            ->take(50)
            ->get()
            ->map(fn (WebhookLog $log): array => [
                'id' => $log->id,
                'received_at' => $log->received_at?->toIso8601String(),
                'event' => $log->event,
                'kode_transaksi' => $log->kode_transaksi,
                'processing_status' => $log->processing_status,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'integration' => $this->integrationStatus($settings),
                'webhook_logs' => $webhookLogs,
            ],
        ]);
    }

    /**
     * Log aktivitas khusus modul pembayaran.
     */
    public function activities(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('tanggal_mulai'), ['after_or_equal:tanggal_mulai'])],
        ]);

        $search = trim((string) $request->query('search', ''));
        $jenis = trim((string) $request->query('jenis', ''));
        $startDate = (string) ($validated['tanggal_mulai'] ?? '');
        $endDate = (string) ($validated['tanggal_selesai'] ?? '');

        $query = ActivityLog::query()
            ->where('objek', 'Pembayaran')
            ->latest();

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('pengguna', 'like', "%{$search}%")
                    ->orWhere('aktivitas', 'like', "%{$search}%")
                    ->orWhere('objek', 'like', "%{$search}%");
            });
        }

        if ($jenis !== '' && $jenis !== 'Semua') {
            $query->where('metadata->kategori', strtolower($jenis));
        }

        if ($startDate !== '') {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== '') {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $items = $query->take(100)->get()->map(fn (ActivityLog $log): array => [
            'id' => $log->id,
            'pengguna' => $log->pengguna,
            'aktivitas' => $log->aktivitas,
            'objek' => $log->objek,
            'jenis' => ucfirst((string) ($log->metadata['kategori'] ?? $log->jenis)),
            'waktu' => $log->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
            ],
        ]);
    }

    protected function hasReadyOrCompletedOrder(Refund $refund): bool
    {
        $refund->loadMissing('transaksi.pesanans');
        $pesanans = $refund->transaksi?->pesanans;
        if ($pesanans === null) {
            return false;
        }

        if ($refund->id_stan !== null) {
            $pesanans = $pesanans->where('id_stan', (int) $refund->id_stan);
        }

        return $pesanans->contains(
            fn ($pesanan): bool => in_array($pesanan->status, ['siap diambil', 'selesai'], true)
        );
    }

    protected function hasSettledOrder(Refund $refund): bool
    {
        $refund->loadMissing('transaksi.pesanans');
        $pesanans = $refund->transaksi?->pesanans;
        if ($pesanans === null) {
            return false;
        }

        if ($refund->id_stan !== null) {
            $pesanans = $pesanans->where('id_stan', (int) $refund->id_stan);
        }

        return $pesanans->contains(
            fn ($pesanan): bool => $pesanan->status_settlement === 'sudah_dicairkan'
        );
    }

    protected function resolveGatewayForTransaksi(Transaksi $transaksi): PaymentGateway
    {
        $defaultGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
        $transaksiGateway = strtolower(trim((string) ($transaksi->payment_gateway ?: $defaultGateway)));

        if ($transaksiGateway === $defaultGateway) {
            return $this->paymentGateway;
        }

        return match ($transaksiGateway) {
            'ipaymu' => app(IpaymuService::class),
            'midtrans' => app(MidtransQrisService::class),
            default => $this->paymentGateway,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatSettings(PengaturanPembayaran $settings): array
    {
        return [
            'qris_enabled' => $settings->qris_enabled,
            'qris_expiry_minutes' => $settings->qris_expiry_minutes,
            'payment_timeout_minutes' => $settings->payment_timeout_minutes,
            'auto_cancel_expired' => $settings->auto_cancel_expired,
            'allow_repayment' => $settings->allow_repayment,
            'max_payment_attempts' => $settings->max_payment_attempts,
            'payment_instructions' => $settings->payment_instructions ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function integrationStatus(PengaturanPembayaran $settings): array
    {
        $activeGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
        $latestWebhook = WebhookLog::query()->latest('received_at')->first();

        if ($activeGateway === 'ipaymu') {
            $isProduction = filter_var(config('services.ipaymu.is_production', false), FILTER_VALIDATE_BOOLEAN);
            $va = trim((string) config('services.ipaymu.va', ''));
            $apiKey = trim((string) config('services.ipaymu.api_key', ''));
            $configured = $va !== '' && $apiKey !== '';

            return [
                'provider' => 'iPaymu',
                'mode' => $isProduction ? 'Production' : 'Sandbox',
                'merchant_id' => $va,
                'configured' => $configured,
                'server_key_configured' => $configured,
                'client_key_configured' => $configured,
                'webhook_url' => route('webhooks.ipaymu'),
                'webhook_status' => $latestWebhook ? $latestWebhook->processing_status : 'Belum diketahui',
                'last_webhook_at' => $latestWebhook?->received_at?->toIso8601String(),
                'last_sync_at' => $settings->last_sync_at?->toIso8601String(),
            ];
        }

        $isProduction = filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        $serverKeyConfigured = trim((string) config('services.midtrans.server_key', '')) !== '';
        $clientKeyConfigured = trim((string) config('services.midtrans.client_key', '')) !== '';
        $merchantId = trim((string) config('services.midtrans.merchant_id', ''));

        return [
            'provider' => 'Midtrans',
            'mode' => $isProduction ? 'Production' : 'Sandbox',
            'merchant_id' => $merchantId,
            'configured' => $serverKeyConfigured && $clientKeyConfigured,
            'server_key_configured' => $serverKeyConfigured,
            'client_key_configured' => $clientKeyConfigured,
            'webhook_url' => route('webhooks.midtrans'),
            'webhook_status' => $latestWebhook ? $latestWebhook->processing_status : 'Belum diketahui',
            'last_webhook_at' => $latestWebhook?->received_at?->toIso8601String(),
            'last_sync_at' => $settings->last_sync_at?->toIso8601String(),
        ];
    }
}
