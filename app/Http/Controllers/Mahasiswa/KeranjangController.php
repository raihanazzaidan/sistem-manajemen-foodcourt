<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ItemKeranjang;
use App\Models\Keranjang;
use App\Models\Menu;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KeranjangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $keranjang = Keranjang::query()
            ->firstOrCreate(['id_pembeli' => $request->user()->id]);

        $keranjang->load(['items.menu.stan.pengaturanOperasional']);

        $ringkasanPerStan = $keranjang->items
            ->groupBy(fn (ItemKeranjang $item): int => (int) $item->menu?->id_stan)
            ->map(function ($items) {
                $stan = $items->first()?->menu?->stan;
                $subtotal = $items->sum(fn (ItemKeranjang $item): int => (int) $item->menu->harga * (int) $item->jumlah);

                return [
                    'stan' => $stan,
                    'subtotal' => $subtotal,
                    'items' => $items->values(),
                ];
            })
            ->values();

        $totalBayar = $ringkasanPerStan->sum('subtotal');

        return response()->json([
            'success' => true,
            'message' => 'Data keranjang berhasil diambil.',
            'data' => [
                'id_keranjang' => $keranjang->id,
                'total_bayar' => $totalBayar,
                'grup_stan' => $ringkasanPerStan,
                'items' => $keranjang->items,
            ],
        ]);
    }

    public function storeItem(Request $request, StanAvailabilityService $availabilityService): JsonResponse
    {
        $validated = $request->validate([
            'id_menu' => ['required', 'integer', 'exists:menus,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $menu = Menu::with('stan.pengaturanOperasional')->findOrFail($validated['id_menu']);

        if ($menu->stan === null || $menu->stan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'id_menu' => ["Stan '{$menu->stan?->nama_stan}' sedang tidak aktif."],
            ]);
        }

        if (! $availabilityService->isCurrentlyOpen($menu->stan)) {
            throw ValidationException::withMessages([
                'id_menu' => ["Stan '{$menu->stan->nama_stan}' sedang tutup saat ini."],
            ]);
        }

        $keranjang = Keranjang::query()
            ->firstOrCreate(['id_pembeli' => $request->user()->id]);

        $existingItem = ItemKeranjang::query()
            ->where('id_keranjang', $keranjang->id)
            ->where('id_menu', $menu->id)
            ->first();

        $jumlahBaru = ($existingItem?->jumlah ?? 0) + (int) $validated['jumlah'];

        if ($menu->stok < $jumlahBaru) {
            throw ValidationException::withMessages([
                'jumlah' => ["Stok menu '{$menu->nama_menu}' tidak mencukupi (tersisa {$menu->stok})."],
            ]);
        }

        $incomingNote = isset($validated['catatan']) ? trim((string) $validated['catatan']) : '';

        if ($existingItem !== null) {
            $existingItem->update([
                'jumlah' => $jumlahBaru,
                'catatan' => $incomingNote !== '' ? $incomingNote : $existingItem->catatan,
            ]);
            $item = $existingItem->fresh(['menu.stan']);
        } else {
            $item = ItemKeranjang::query()->create([
                'id_keranjang' => $keranjang->id,
                'id_menu' => $menu->id,
                'jumlah' => $validated['jumlah'],
                'catatan' => $incomingNote !== '' ? $incomingNote : null,
            ]);
            $item->load('menu.stan');
        }

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan ke keranjang.',
            'data' => $item,
        ], 201);
    }

    public function updateItem(Request $request, ItemKeranjang $itemKeranjang): JsonResponse
    {
        $this->authorizeCartItem($request, $itemKeranjang);

        $validated = $request->validate([
            'jumlah' => ['sometimes', 'required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['jumlah'])) {
            $menu = $itemKeranjang->menu;
            if ($menu !== null && $menu->stok < (int) $validated['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => ["Stok menu '{$menu->nama_menu}' tidak mencukupi (tersisa {$menu->stok})."],
                ]);
            }
        }

        $itemKeranjang->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Item keranjang berhasil diperbarui.',
            'data' => $itemKeranjang->fresh(['menu.stan']),
        ]);
    }

    public function destroyItem(Request $request, ItemKeranjang $itemKeranjang): JsonResponse
    {
        $this->authorizeCartItem($request, $itemKeranjang);

        $itemKeranjang->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item berhasil dihapus dari keranjang.',
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $keranjang = Keranjang::query()
            ->where('id_pembeli', $request->user()->id)
            ->first();

        if ($keranjang !== null) {
            $keranjang->items()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Keranjang berhasil dikosongkan.',
        ]);
    }

    protected function authorizeCartItem(Request $request, ItemKeranjang $itemKeranjang): void
    {
        $keranjang = $itemKeranjang->keranjang;

        if ($keranjang === null || (int) $keranjang->id_pembeli !== (int) $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke item keranjang ini.');
        }
    }
}
