<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Contracts\PaymentGateway;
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
use App\Services\IpaymuService;
use App\Services\MenuAddonService;
use App\Services\MidtransQrisService;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        protected PaymentGateway $paymentGateway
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
            'items.*.id_menu' => ['required_with:items', 'integer', Rule::exists('menus', 'id')->whereNull('deleted_at')],
            'items.*.jumlah' => ['required_with:items', 'integer', 'min:1'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
            'items.*.addons' => ['nullable', 'array'],
            'items.*.addons.*' => ['integer'],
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

        $addonService = app(MenuAddonService::class);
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
                    'addons' => $addonService->extractOptionIds($item->addons ?? []),
                ])
                ->all();
        } else {
            $requestedItems = collect($validated['items'])
                ->map(fn (array $item): array => [
                    'id_menu' => (int) $item['id_menu'],
                    'jumlah' => (int) $item['jumlah'],
                    'catatan' => $item['catatan'] ?? null,
                    'addons' => $item['addons'] ?? [],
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
                $expiryMinutes,
                $addonService
            ): Transaksi {
                // Urutkan berdasarkan id_menu sebelum row-lock untuk mencegah deadlock antar pembeli
                $sortedItems = collect($requestedItems)
                    ->sortBy('id_menu')
                    ->values();

                $preparedItems = [];
                foreach ($sortedItems as $reqItem) {
                    $menu = Menu::kurangiStokAman($reqItem['id_menu'], $reqItem['jumlah']);
                    $menu->loadMissing(['stan', 'addonGroups.options']);

                    if ($menu->stan === null || $menu->stan->status !== 'aktif') {
                        throw ValidationException::withMessages([
                            'stan' => ["Stan untuk menu '{$menu->nama_menu}' sedang tidak aktif."],
                        ]);
                    }
                    // Validasi buka/tutup outlet, jadwal mingguan/khusus, dan tipe layanan.
                    app(StanAvailabilityService::class)->assertCanAcceptOrder($menu->stan, $validated['tipe_order']);

                    $resolvedAddons = $addonService->resolveAndValidate($menu, $reqItem['addons'] ?? []);
                    $unitPrice = (int) $menu->harga + $resolvedAddons['harga_addons'];

                    $preparedItems[] = [
                        'menu' => $menu,
                        'id_stan' => (int) $menu->id_stan,
                        'jumlah' => (int) $reqItem['jumlah'],
                        'harga' => $unitPrice,
                        'harga_addons' => $resolvedAddons['harga_addons'],
                        'addons' => $resolvedAddons['addons'],
                        'subtotal' => $unitPrice * (int) $reqItem['jumlah'],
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
                            'addons' => $stanItem['addons'] !== [] ? $stanItem['addons'] : null,
                            'harga_addons' => $stanItem['harga_addons'],
                        ]);
                    }
                }

                $activeGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
                $paymentCharge = $this->paymentGateway->createPayment($transaksi, $expiryMinutes);

                $transaksi->update([
                    'payment_gateway' => $activeGateway,
                    'payment_url' => $paymentCharge['payment_url'] ?? null,
                    'payment_reference' => $paymentCharge['payment_reference'] ?? ($paymentCharge['session_id'] ?? null),
                    'midtrans_transaction_id' => $paymentCharge['midtrans_transaction_id'] ?? null,
                    'qr_string' => $paymentCharge['qr_string'] ?? null,
                    'qr_url' => $paymentCharge['qr_url'] ?? null,
                    'expires_at' => $paymentCharge['expires_at'] ?? $initialExpiresAt,
                ]);

                Pesanan::query()
                    ->where('id_transaksi', $transaksi->id)
                    ->update(['expires_at' => $paymentCharge['expires_at'] ?? $initialExpiresAt]);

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
            Log::error('Gagal membuat pembayaran melalui gateway saat checkout.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan pembayaran sedang mengalami gangguan. Silakan coba beberapa saat lagi.',
            ], 502);
        }

        $activeGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
        $successMessage = $activeGateway === 'ipaymu'
            ? 'Checkout berhasil. Silakan lanjutkan pembayaran melalui halaman iPaymu.'
            : 'Checkout berhasil. Silakan scan QRIS untuk menyelesaikan pembayaran.';

        return response()->json([
            'success' => true,
            'message' => $successMessage,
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
            $gateway = $this->resolveGatewayForTransaksi($transaksi);
            $syncError = null;
            try {
                $gatewayStatus = $gateway->fetchTransactionStatus($transaksi->kode_transaksi);
                $internalStatus = $gateway->normalizeStatus($gatewayStatus);
                $transaksi = $gateway->syncTransactionStatus($transaksi, $internalStatus, $gatewayStatus);
            } catch (RuntimeException $e) {
                Log::error('Gagal memeriksa status pembayaran ke gateway.', [
                    'kode_transaksi' => $transaksi->kode_transaksi,
                    'payment_gateway' => $transaksi->payment_gateway,
                    'error' => $e->getMessage(),
                ]);
                $syncError = $e;
            }

            $paymentSettings = PengaturanPembayaran::current();
            if (
                $transaksi->status_pembayaran === 'pending'
                && $paymentSettings->auto_cancel_expired
                && $transaksi->expires_at !== null
                && $transaksi->expires_at->isPast()
            ) {
                $transaksi = DB::transaction(function () use ($transaksi, $gateway): Transaksi {
                    /** @var Transaksi $lockedTransaksi */
                    $lockedTransaksi = Transaksi::query()
                        ->whereKey($transaksi->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedTransaksi->status_pembayaran === 'pending') {
                        $gateway->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'expired');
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
                    'message' => 'Gagal memeriksa status pembayaran saat ini. Silakan coba beberapa saat lagi.',
                    'data' => $transaksi,
                ], 502);
            }
        }

        if ($transaksi->status_pembayaran === 'paid' && $request->hasSession()) {
            $request->session()->forget('scanned_meja');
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
                $this->paymentGateway->cancelPendingOrdersAndRestoreStock($lockedTransaksi, 'cancelled');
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

        $requestedStanId = isset($validated['id_stan']) ? (int) $validated['id_stan'] : null;

        if ($requestedStanId !== null) {
            $targetPesanans = $transaksi->pesanans->where('id_stan', $requestedStanId);

            if ($targetPesanans->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stan yang dipilih tidak termasuk dalam transaksi ini.',
                ], 422);
            }
        } else {
            $targetPesanans = $transaksi->pesanans;
        }

        if ($targetPesanans->isEmpty() || $targetPesanans->every(fn (Pesanan $pesanan): bool => $pesanan->status === 'dibatalkan')) {
            return response()->json([
                'success' => false,
                'message' => 'Refund tidak dapat diajukan karena seluruh pesanan target sudah dibatalkan.',
            ], 422);
        }

        $hasReadyOrCompletedOrder = $targetPesanans
            ->contains(fn (Pesanan $pesanan): bool => in_array($pesanan->status, ['siap diambil', 'selesai'], true));

        if ($hasReadyOrCompletedOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Refund tidak dapat diajukan karena pesanan sudah siap diambil atau selesai dibuat.',
            ], 422);
        }

        $stanId = $requestedStanId ?? ($transaksi->pesanans->count() === 1 ? $transaksi->pesanans->first()?->id_stan : null);
        $nominal = $requestedStanId !== null
            ? (int) round((float) $targetPesanans->sum('total_harga'))
            : (int) $transaksi->total_bayar;

        $refund = Refund::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $request->user()->id,
            'id_stan' => $stanId,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'alasan' => $validated['alasan'],
            'nominal' => $nominal,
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

    /**
     * Memasukkan kembali item dari transaksi selesai ke keranjang belanja.
     */
    public function reorder(Request $request, string $kodeTransaksi, StanAvailabilityService $availabilityService): JsonResponse
    {
        $transaksi = $this->findAuthorizedTransaksi($request, $kodeTransaksi);
        $transaksi->loadMissing(['pesanans.stan.pengaturanOperasional', 'pesanans.menuPesanans.menu.addonGroups.options']);

        $isCompleted = $transaksi->status_pembayaran === 'paid'
            && $transaksi->pesanans->contains(fn (Pesanan $pesanan): bool => $pesanan->status === 'selesai');

        if (! $isCompleted) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur pesan lagi hanya tersedia untuk transaksi yang telah selesai.',
            ], 422);
        }

        $addonService = app(MenuAddonService::class);
        $addedCount = 0;
        $skipped = [];

        DB::transaction(function () use ($request, $transaksi, $availabilityService, $addonService, &$addedCount, &$skipped): void {
            $keranjang = Keranjang::query()
                ->firstOrCreate(['id_pembeli' => $request->user()->id]);

            foreach ($transaksi->pesanans as $pesanan) {
                $stan = $pesanan->stan;

                foreach ($pesanan->menuPesanans as $orderItem) {
                    $menu = $orderItem->menu;
                    $menuName = $orderItem->nama_menu ?? $menu?->nama_menu ?? 'Menu';

                    if ($menu === null || $stan === null || $stan->status !== 'aktif') {
                        $skipped[] = "{$menuName} (menu/stan tidak tersedia)";

                        continue;
                    }

                    if (! $availabilityService->isCurrentlyOpen($stan)) {
                        $skipped[] = "{$menuName} (stan {$stan->nama_stan} sedang tutup)";

                        continue;
                    }

                    if ($menu->stok <= 0) {
                        $skipped[] = "{$menuName} (stok habis)";

                        continue;
                    }

                    try {
                        $resolvedAddons = $addonService->resolveAndValidate(
                            $menu,
                            $addonService->extractOptionIds($orderItem->addons ?? [])
                        );
                    } catch (ValidationException) {
                        $skipped[] = "{$menuName} (opsi add-on sudah berubah atau tidak tersedia)";

                        continue;
                    }

                    $totalInCartForMenu = (int) ItemKeranjang::query()
                        ->where('id_keranjang', $keranjang->id)
                        ->where('id_menu', $menu->id)
                        ->sum('jumlah');

                    $availableToAdd = max(0, (int) $menu->stok - $totalInCartForMenu);

                    if ($availableToAdd <= 0) {
                        $skipped[] = "{$menuName} (jumlah di keranjang sudah mencapai batas stok)";

                        continue;
                    }

                    $qtyToAdd = min((int) $orderItem->jumlah, $availableToAdd);
                    $incomingNote = trim((string) ($orderItem->catatan ?? ''));
                    $normalizedNote = $incomingNote !== '' ? $incomingNote : null;

                    $existingItem = ItemKeranjang::query()
                        ->where('id_keranjang', $keranjang->id)
                        ->where('id_menu', $menu->id)
                        ->where(function ($query) use ($resolvedAddons): void {
                            if ($resolvedAddons['signature'] === '') {
                                $query->whereNull('addon_signature')->orWhere('addon_signature', '');
                            } else {
                                $query->where('addon_signature', $resolvedAddons['signature']);
                            }
                        })
                        ->where(function ($query) use ($normalizedNote): void {
                            if ($normalizedNote === null) {
                                $query->whereNull('catatan')->orWhere('catatan', '');
                            } else {
                                $query->where('catatan', $normalizedNote);
                            }
                        })
                        ->first();

                    if ($existingItem !== null) {
                        $existingItem->update([
                            'jumlah' => (int) $existingItem->jumlah + $qtyToAdd,
                            'addons' => $resolvedAddons['addons'] !== [] ? $resolvedAddons['addons'] : null,
                            'addon_signature' => $resolvedAddons['signature'] !== '' ? $resolvedAddons['signature'] : null,
                        ]);
                    } else {
                        ItemKeranjang::query()->create([
                            'id_keranjang' => $keranjang->id,
                            'id_menu' => $menu->id,
                            'jumlah' => $qtyToAdd,
                            'catatan' => $normalizedNote,
                            'addons' => $resolvedAddons['addons'] !== [] ? $resolvedAddons['addons'] : null,
                            'addon_signature' => $resolvedAddons['signature'] !== '' ? $resolvedAddons['signature'] : null,
                        ]);
                    }

                    $addedCount++;

                    if ($qtyToAdd < (int) $orderItem->jumlah) {
                        $skipped[] = "{$menuName} (ditambahkan {$qtyToAdd}× karena sisa stok terbatas)";
                    }
                }
            }
        });

        if ($addedCount === 0) {
            return response()->json([
                'success' => false,
                'message' => $skipped !== []
                    ? 'Tidak ada menu yang dapat ditambahkan: '.implode(', ', $skipped).'.'
                    : 'Tidak ada menu yang dapat ditambahkan ke keranjang.',
                'data' => [
                    'added_count' => 0,
                    'skipped' => $skipped,
                ],
            ], 422);
        }

        $message = "{$addedCount} menu berhasil ditambahkan ke keranjang.";
        if ($skipped !== []) {
            $message .= ' Beberapa item disesuaikan/dilewati: '.implode(', ', $skipped).'.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'added_count' => $addedCount,
                'skipped' => $skipped,
            ],
        ]);
    }

    protected function resolveGatewayForTransaksi(Transaksi $transaksi): PaymentGateway
    {
        $defaultGateway = strtolower(trim((string) config('services.payment_gateway', 'midtrans')));
        $transaksiGateway = strtolower(trim((string) ($transaksi->payment_gateway ?? $defaultGateway)));

        if ($transaksiGateway === $defaultGateway) {
            return $this->paymentGateway;
        }

        return match ($transaksiGateway) {
            'ipaymu' => app(IpaymuService::class),
            'midtrans' => app(MidtransQrisService::class),
            default => $this->paymentGateway,
        };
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
