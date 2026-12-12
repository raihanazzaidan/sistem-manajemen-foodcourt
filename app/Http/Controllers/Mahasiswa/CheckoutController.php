<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ItemKeranjang;
use App\Models\Keranjang;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\PengaturanPembayaran;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Services\ActivityLogger;
use App\Services\MidtransQrisService;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        protected MidtransQrisService $midtransQrisService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $transaksis = Transaksi::query()
            ->with(['pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'refunds'])
            ->where('id_pembeli', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat transaksi berhasil diambil.',
            'data' => $transaksis,
        ]);
    }

    /**
     * Multi-Stan Checkout & Generate QRIS Dinamis (Midtrans Core API).
     *
     * Mendukung 2 sumber item sekaligus:
     * 1. Dari keranjang database pembeli (jika field `items` tidak dikirim).
     * 2. Dari payload `items` langsung (jika frontend menyimpan cart di state lokal).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipe_order' => ['required', Rule::in(['dine-in', 'take-away'])],
            'id_meja' => [
                Rule::requiredIf(fn (): bool => $request->input('tipe_order') === 'dine-in'),
                'nullable',
                'integer',
                'exists:mejas,id',
            ],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.id_menu' => ['required_with:items', 'integer', 'exists:menus,id'],
            'items.*.jumlah' => ['required_with:items', 'integer', 'min:1'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $idMeja = $validated['tipe_order'] === 'dine-in' ? (int) $validated['id_meja'] : null;

        if ($idMeja !== null) {
            $meja = Meja::findOrFail($idMeja);
            if (! $meja->is_active) {
                throw ValidationException::withMessages([
                    'id_meja' => ["Meja nomor {$meja->nomor} sedang tidak aktif."],
                ]);
            }
        }

        $usingDatabaseCart = empty($validated['items']);
        $keranjang = null;

        if ($usingDatabaseCart) {
            $keranjang = Keranjang::query()
                ->with('items')
                ->where('id_pembeli', $user->id)
                ->first();

            if ($keranjang === null || $keranjang->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'keranjang' => ['Keranjang belanja Anda masih kosong.'],
                ]);
            }

            $requestedItems = $keranjang->items
                ->map(fn (ItemKeranjang $item): array => [
                    'id_menu' => (int) $item->id_menu,
                    'jumlah' => (int) $item->jumlah,
                    'catatan' => $item->catatan,
                ])
                ->all();
        } else {
            $requestedItems = collect($validated['items'])
                ->map(fn (array $item): array => [
                    'id_menu' => (int) $item['id_menu'],
                    'jumlah' => (int) $item['jumlah'],
                    'catatan' => $item['catatan'] ?? null,
                ])
                ->all();
        }

        $paymentSettings = PengaturanPembayaran::current();
        if (! $paymentSettings->qris_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran QRIS sedang dinonaktifkan sementara oleh admin.',
            ], 422);
        }

        $expiryMinutes = max(1, (int) $paymentSettings->qris_expiry_minutes);

        try {
            $transaksi = DB::transaction(function () use (
                $user,
                $validated,
                $idMeja,
                $requestedItems,
                $usingDatabaseCart,
                $keranjang,
                $expiryMinutes
            ): Transaksi {
                // Urutkan berdasarkan id_menu sebelum row-lock untuk mencegah deadlock antar pembeli
                $sortedItems = collect($requestedItems)
                    ->sortBy('id_menu')
                    ->values();

                $preparedItems = [];
                foreach ($sortedItems as $reqItem) {
                    $menu = Menu::kurangiStokAman($reqItem['id_menu'], $reqItem['jumlah']);
                    $menu->loadMissing('stan');

                    if ($menu->stan === null || $menu->stan->status !== 'aktif') {
                        throw ValidationException::withMessages([
                            'stan' => ["Stan untuk menu '{$menu->nama_menu}' sedang tidak aktif."],
                        ]);
                    }
                    // Validasi buka/tutup outlet, jadwal mingguan/khusus, dan tipe layanan.
                    app(StanAvailabilityService::class)->assertCanAcceptOrder($menu->stan, $validated['tipe_order']);

                    $preparedItems[] = [
                        'menu' => $menu,
                        'id_stan' => (int) $menu->id_stan,
                        'jumlah' => (int) $reqItem['jumlah'],
                        'harga' => (int) $menu->harga,
                        'subtotal' => (int) $menu->harga * (int) $reqItem['jumlah'],
                        'catatan' => $reqItem['catatan'],
                    ];
                }

                $groupedByStan = collect($preparedItems)->groupBy('id_stan');
                $totalBayar = (int) collect($preparedItems)->sum('subtotal');
                $initialExpiresAt = now()->addMinutes($expiryMinutes);

                $transaksi = Transaksi::query()->create([
                    'kode_transaksi' => $this->generateKodeTransaksi(),
                    'id_pembeli' => $user->id,
                    'total_bayar' => $totalBayar,
                    'status_pembayaran' => 'pending',
                    'status' => 'menunggu pembayaran',
                    'expires_at' => $initialExpiresAt,
                ]);

                foreach ($groupedByStan as $idStan => $stanItems) {
                    $subtotalStan = (int) $stanItems->sum('subtotal');

                    $pesanan = Pesanan::query()->create([
                        'id_transaksi' => $transaksi->id,
                        'id_pembeli' => $user->id,
                        'id_stan' => (int) $idStan,
                        'id_meja' => $idMeja,
                        'nomor_antrean' => $this->generateNomorAntrean((int) $idStan),
                        'tipe_order' => $validated['tipe_order'],
                        'tipe_pesanan' => 'online',
                        'status' => 'menunggu pembayaran',
                        'status_settlement' => 'belum_dicairkan',
                        'total_harga' => $subtotalStan,
                        'expires_at' => $initialExpiresAt,
                    ]);

                    foreach ($stanItems as $stanItem) {
                        /** @var Menu $menuModel */
                        $menuModel = $stanItem['menu'];

                        $pesanan->menuPesanans()->create([
                            'id_menu' => $menuModel->id,
                            'nama_menu' => $menuModel->nama_menu,
                            'harga' => $stanItem['harga'],
                            'jumlah' => $stanItem['jumlah'],
                            'catatan' => $stanItem['catatan'],
                        ]);
                    }
                }

                $qrisCharge = $this->midtransQrisService->createQrisCharge($transaksi, $expiryMinutes);

                $transaksi->update([
                    'midtrans_transaction_id' => $qrisCharge['midtrans_transaction_id'],
                    'qr_string' => $qrisCharge['qr_string'],
                    'qr_url' => $qrisCharge['qr_url'],
                    'expires_at' => $qrisCharge['expires_at'],
                ]);

                Pesanan::query()
                    ->where('id_transaksi', $transaksi->id)
                    ->update(['expires_at' => $qrisCharge['expires_at']]);

                if ($usingDatabaseCart && $keranjang !== null) {
                    $keranjang->items()->delete();
                }

                return $transaksi->fresh([
                    'pembeli',
                    'pesanans.stan',
                    'pesanans.meja',
                    'pesanans.menuPesanans',
                ]);
            });
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Checkout berhasil. Silakan scan QRIS untuk menyelesaikan pembayaran.',
            'data' => $transaksi,
        ], 201);
    }

    public function show(Request $request, string $kodeTransaksi): JsonResponse
    {
        $transaksi = $this->findAuthorizedTransaksi($request, $kodeTransaksi);

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil.',
            'data' => $transaksi,
        ]);
    }

    /**
     * Endpoint Polling / Cek Status Pembayaran langsung ke Midtrans (ramah localhost tanpa ngrok).
     */
    public function checkStatus(Request $request, string $kodeTransaksi): JsonResponse
    {
        $transaksi = $this->findAuthorizedTransaksi($request, $kodeTransaksi);

        if ($transaksi->status_pembayaran === 'pending') {
            $syncError = null;
            try {
                $midtransStatus = $this->midtransQrisService->fetchTransactionStatus($transaksi->kode_transaksi);
                $transaksi = $this->midtransQrisService->syncTransactionStatus($transaksi, $midtransStatus);
            } catch (RuntimeException $e) {
                $syncError = $e;
            }

            $paymentSettings = PengaturanPembayaran::current();
            if (
                $transaksi->status_pembayaran === 'pending'
                && $paymentSettings->auto_cancel_expired
                && $transaksi->expires_at !== null
                && $transaksi->expires_at->isPast()
            ) {
                $transaksi = DB::transaction(function () use ($transaksi): Transaksi {
                    /** @var Transaksi $lockedTransaksi */
                    $lockedTransaksi = Transaksi::query()
                        ->whereKey($transaksi->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedTransaksi->status_pembayaran === 'pending') {
                        $this->midtransQrisService->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'expired');
                    }

                    return $lockedTransaksi->fresh([
                        'pembeli',
                        'pesanans.stan',
                        'pesanans.meja',
                        'pesanans.menuPesanans.menu',
                        'refunds',
                    ]);
                });
            } elseif ($syncError !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $syncError->getMessage(),
                    'data' => $transaksi,
                ], 502);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pembayaran berhasil diperiksa.',
            'data' => [
                'kode_transaksi' => $transaksi->kode_transaksi,
                'status_pembayaran' => $transaksi->status_pembayaran,
                'is_paid' => $transaksi->status_pembayaran === 'paid',
                'paid_at' => $transaksi->paid_at,
                'expires_at' => $transaksi->expires_at,
                'transaksi' => $transaksi,
            ],
        ]);
    }

    /**
     * Membatalkan transaksi yang masih menunggu pembayaran dan mengembalikan stok menu.
     */
    public function cancel(Request $request, string $kodeTransaksi): JsonResponse
    {
        $transaksi = $this->findAuthorizedTransaksi($request, $kodeTransaksi);

        if ($transaksi->status_pembayaran !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya transaksi yang menunggu pembayaran yang dapat dibatalkan.',
            ], 422);
        }

        $cancelledTransaksi = DB::transaction(function () use ($transaksi): Transaksi {
            /** @var Transaksi $lockedTransaksi */
            $lockedTransaksi = Transaksi::query()
                ->whereKey($transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaksi->status_pembayaran === 'pending') {
                $this->midtransQrisService->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'cancelled');
            }

            return $lockedTransaksi->fresh([
                'pembeli',
                'pesanans.stan',
                'pesanans.meja',
                'pesanans.menuPesanans.menu',
                'refunds',
            ]);
        });

        ActivityLogger::log(
            'Ubah',
            'Pembayaran',
            "Pembeli membatalkan transaksi {$cancelledTransaksi->kode_transaksi}",
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'batal', 'transaksi_id' => $cancelledTransaksi->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan dan stok menu telah dikembalikan.',
            'data' => $cancelledTransaksi,
        ]);
    }

    /**
     * Mengajukan permintaan pengembalian dana (refund) oleh pembeli.
     */
    public function requestRefund(Request $request, string $kodeTransaksi): JsonResponse
    {
        $transaksi = $this->findAuthorizedTransaksi($request, $kodeTransaksi);

        if ($transaksi->status_pembayaran !== 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Refund hanya dapat diajukan untuk transaksi yang sudah dibayar.',
            ], 422);
        }

        $existingPending = Refund::query()
            ->where('id_transaksi', $transaksi->id)
            ->whereIn('status', ['pending', 'approved', 'processed'])
            ->exists();

        if ($existingPending) {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan refund untuk transaksi ini sudah pernah diajukan.',
            ], 422);
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
            'id_stan' => ['nullable', 'integer', 'exists:stans,id'],
        ]);

        $stanId = $validated['id_stan'] ?? $transaksi->pesanans->first()?->id_stan;

        $refund = Refund::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $request->user()->id,
            'id_stan' => $stanId,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'alasan' => $validated['alasan'],
            'nominal' => (int) $transaksi->total_bayar,
            'status' => 'pending',
        ]);

        ActivityLogger::log(
            'Tambah',
            'Pembayaran',
            "Pembeli mengajukan refund untuk transaksi {$transaksi->kode_transaksi}",
            $request->user(),
            ['module' => 'pembayaran', 'kategori' => 'refund', 'refund_id' => $refund->id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Permintaan refund berhasil dikirim dan menunggu persetujuan admin.',
            'data' => $refund,
        ], 201);
    }

    protected function findAuthorizedTransaksi(Request $request, string $kodeTransaksi): Transaksi
    {
        $transaksi = Transaksi::query()
            ->with(['pembeli', 'pesanans.stan', 'pesanans.meja', 'pesanans.menuPesanans.menu', 'refunds'])
            ->where('kode_transaksi', $kodeTransaksi)
            ->firstOrFail();

        $user = $request->user();
        if ($user->role !== 'admin' && (int) $transaksi->id_pembeli !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
        }

        return $transaksi;
    }

    protected function generateKodeTransaksi(): string
    {
        do {
            $kode = 'TRX-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        } while (Transaksi::query()->where('kode_transaksi', $kode)->exists());

        return $kode;
    }

    protected function generateNomorAntrean(int $idStan): string
    {
        $urutanHariIni = Pesanan::query()
            ->where('id_stan', $idStan)
            ->whereDate('created_at', today())
            ->lockForUpdate()
            ->count() + 1;

        return sprintf('S%d-%03d', $idStan, $urutanHariIni);
    }
}
