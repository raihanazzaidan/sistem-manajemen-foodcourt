<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Services\ActivityLogger;
use App\Services\StanAvailabilityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    /**
     * Daftar antrean pesanan khusus stan milik penjual yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $stan = $this->resolveOwnedStan($request);

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => ['nullable', Rule::in([
                'semua',
                'menunggu pembayaran',
                'sedang diproses',
                'siap diambil',
                'selesai',
                'dibatalkan',
            ])],
            'tipe_order' => ['nullable', Rule::in(['dine-in', 'take-away'])],
            'tipe_pesanan' => ['nullable', Rule::in(['online', 'walk-in'])],
            'tanggal' => ['nullable', 'date'],
        ]);

        $pesanans = Pesanan::query()
            ->with([
                'meja:id,nomor,keterangan',
                'pembeli:id,name',
                'transaksi:id,kode_transaksi,status_pembayaran,status,paid_at',
                'menuPesanans.menu',
            ])
            ->where('id_stan', $stan->id)
            ->when(
                ! isset($validated['status']),
                fn (Builder $query): Builder => $query->whereNotIn('status', ['menunggu pembayaran', 'dibatalkan'])
            )
            ->when(
                isset($validated['status']) && $validated['status'] !== 'semua',
                fn (Builder $query): Builder => $query->where('status', $validated['status'])
            )
            ->when(isset($validated['tipe_order']), fn (Builder $query): Builder => $query->where('tipe_order', $validated['tipe_order']))
            ->when(isset($validated['tipe_pesanan']), fn (Builder $query): Builder => $query->where('tipe_pesanan', $validated['tipe_pesanan']))
            ->when(isset($validated['tanggal']), fn (Builder $query): Builder => $query->whereDate('created_at', $validated['tanggal']))
            ->oldest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar antrean pesanan stan berhasil diambil.',
            'data' => [
                'stan' => $stan,
                'pesanans' => $pesanans,
            ],
        ]);
    }

    /**
     * Memperbarui status pesanan per stan.
     */
    public function updateStatus(Request $request, Pesanan $pesanan): JsonResponse
    {
        $user = $request->user();
        $stan = $this->resolveOwnedStan($request, $pesanan->id_stan);

        if ($stan === null || ($user->role !== 'admin' && (int) $pesanan->id_stan !== (int) $stan->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah pesanan stan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['siap diambil', 'selesai', 'dibatalkan'])],
        ]);

        $newStatus = $validated['status'];

        $updatedPesanan = DB::transaction(function () use ($pesanan, $newStatus): Pesanan {
            /** @var Pesanan $lockedPesanan */
            $lockedPesanan = Pesanan::query()
                ->with('menuPesanans')
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransitions = [
                'sedang diproses' => ['siap diambil', 'dibatalkan'],
                'siap diambil' => ['selesai'],
            ];

            $allowedNext = $allowedTransitions[$lockedPesanan->status] ?? [];

            if (! in_array($newStatus, $allowedNext, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Status pesanan tidak dapat diubah dari '{$lockedPesanan->status}' menjadi '{$newStatus}'."],
                ]);
            }

            if ($newStatus === 'dibatalkan') {
                foreach ($lockedPesanan->menuPesanans as $item) {
                    if ($item->id_menu !== null) {
                        Menu::query()
                            ->whereKey($item->id_menu)
                            ->increment('stok', $item->jumlah);
                    }
                }
            }

            $lockedPesanan->update(['status' => $newStatus]);

            if ($newStatus === 'dibatalkan' && $lockedPesanan->id_transaksi !== null) {
                $lockedTransaksi = Transaksi::query()
                    ->whereKey($lockedPesanan->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTransaksi !== null) {
                    $hasActiveOrders = Pesanan::query()
                        ->where('id_transaksi', $lockedTransaksi->id)
                        ->where('status', '!=', 'dibatalkan')
                        ->exists();

                    if (! $hasActiveOrders) {
                        $lockedTransaksi->update(['status' => 'dibatalkan']);
                    }
                }
            }

            if ($newStatus === 'selesai' && $lockedPesanan->id_transaksi !== null) {
                $lockedTransaksi = Transaksi::query()
                    ->whereKey($lockedPesanan->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTransaksi !== null) {
                    $hasIncompleteOrders = Pesanan::query()
                        ->where('id_transaksi', $lockedTransaksi->id)
                        ->where('status', '!=', 'selesai')
                        ->exists();

                    if (! $hasIncompleteOrders) {
                        $lockedTransaksi->update(['status' => 'selesai']);
                    }
                }
            }

            return $lockedPesanan->fresh([
                'meja:id,nomor,keterangan',
                'pembeli:id,name',
                'transaksi:id,kode_transaksi,status_pembayaran,status,paid_at',
                'menuPesanans.menu',
            ]);
        });

        ActivityLogger::log(
            'Ubah',
            'Pesanan',
            "Mengubah status pesanan {$updatedPesanan->nomor_antrean} menjadi {$newStatus}",
            $user,
            ['pesanan_id' => $updatedPesanan->id, 'status' => $newStatus]
        );

        return response()->json([
            'success' => true,
            'message' => "Status pesanan berhasil diperbarui menjadi '{$newStatus}'.",
            'data' => $updatedPesanan,
        ]);
    }

    /**
     * Mencatat pesanan walk-in dengan pemotongan stok aman.
     */
    public function storeWalkIn(Request $request): JsonResponse
    {
        $stan = $this->resolveOwnedStan($request);

        if ($stan === null) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum memiliki stan terdaftar.',
            ], 404);
        }

        if ($stan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'stan' => ["Stan '{$stan->nama_stan}' sedang tidak aktif."],
            ]);
        }

        $validated = $request->validate([
            'tipe_order' => ['required', Rule::in(['dine-in', 'take-away'])],
            'id_meja' => [
                Rule::requiredIf(fn (): bool => $request->input('tipe_order') === 'dine-in'),
                'nullable',
                'integer',
                'exists:mejas,id',
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menus,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        app(StanAvailabilityService::class)->assertCanAcceptOrder($stan, $validated['tipe_order']);

        $idMeja = $validated['tipe_order'] === 'dine-in'
            ? (int) $validated['id_meja']
            : null;

        if ($idMeja !== null) {
            $meja = Meja::findOrFail($idMeja);

            if (! $meja->is_active) {
                throw ValidationException::withMessages([
                    'id_meja' => ["Meja nomor {$meja->nomor} sedang tidak aktif."],
                ]);
            }
        }

        $pesanan = DB::transaction(function () use ($stan, $validated, $idMeja): Pesanan {
            $sortedItems = collect($validated['items'])
                ->sortBy('id_menu')
                ->values();

            $preparedItems = [];

            foreach ($sortedItems as $reqItem) {
                $menu = Menu::kurangiStokAman(
                    (int) $reqItem['id_menu'],
                    (int) $reqItem['jumlah']
                );

                if ((int) $menu->id_stan !== (int) $stan->id) {
                    throw ValidationException::withMessages([
                        'items' => ["Menu '{$menu->nama_menu}' bukan milik stan Anda."],
                    ]);
                }

                $preparedItems[] = [
                    'menu' => $menu,
                    'jumlah' => (int) $reqItem['jumlah'],
                    'harga' => (int) $menu->harga,
                    'subtotal' => (int) $menu->harga * (int) $reqItem['jumlah'],
                    'catatan' => $reqItem['catatan'] ?? null,
                ];
            }

            $totalHarga = (int) collect($preparedItems)->sum('subtotal');

            $pesanan = Pesanan::query()->create([
                'id_transaksi' => null,
                'id_pembeli' => null,
                'id_stan' => $stan->id,
                'id_meja' => $idMeja,
                'nomor_antrean' => $this->generateNomorAntrean($stan->id),
                'tipe_order' => $validated['tipe_order'],
                'tipe_pesanan' => 'walk-in',
                'status' => 'sedang diproses',
                'status_settlement' => 'sudah_dicairkan',
                'total_harga' => $totalHarga,
            ]);

            foreach ($preparedItems as $item) {
                /** @var Menu $menuModel */
                $menuModel = $item['menu'];

                $pesanan->menuPesanans()->create([
                    'id_menu' => $menuModel->id,
                    'nama_menu' => $menuModel->nama_menu,
                    'harga' => $item['harga'],
                    'jumlah' => $item['jumlah'],
                    'catatan' => $item['catatan'],
                ]);
            }

            return $pesanan->fresh([
                'stan',
                'meja:id,nomor,keterangan',
                'menuPesanans.menu',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan walk-in berhasil dicatat.',
            'data' => $pesanan,
        ], 201);
    }

    protected function resolveOwnedStan(Request $request, ?int $fallbackStanId = null): ?Stan
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            $idStan = $request->filled('id_stan')
                ? $request->integer('id_stan')
                : $fallbackStanId;

            return $idStan !== null ? Stan::find($idStan) : $user->stan;
        }

        return $user->stan;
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
