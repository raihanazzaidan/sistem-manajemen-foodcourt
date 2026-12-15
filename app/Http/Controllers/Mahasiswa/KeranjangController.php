<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ItemKeranjang;
use App\Models\Keranjang;
use App\Models\Menu;
use App\Services\MenuAddonService;
use App\Services\StanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KeranjangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $keranjang = Keranjang::query()
            ->firstOrCreate(['id_pembeli' => $request->user()->id]);

        $keranjang->load(['items.menu.stan.pengaturanOperasional', 'items.menu.addonGroups.options']);

        $invalidItemIds = $keranjang->items
            ->filter(fn (ItemKeranjang $item): bool => $item->menu === null || $item->menu->stan === null)
            ->pluck('id')
            ->all();

        if ($invalidItemIds !== []) {
            ItemKeranjang::query()->whereIn('id', $invalidItemIds)->delete();
            $keranjang->setRelation(
                'items',
                $keranjang->items->reject(fn (ItemKeranjang $item): bool => in_array($item->id, $invalidItemIds, true))->values()
            );
        }

        $stanIds = $keranjang->items
            ->map(fn (ItemKeranjang $item): int => (int) ($item->menu?->id_stan ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $stanMenus = $stanIds->isNotEmpty()
            ? Menu::query()
                ->with('addonGroups.options')
                ->whereIn('id_stan', $stanIds)
                ->where('kategori', '!=', 'add on')
                ->where('stok', '>', 0)
                ->orderBy('nama_menu')
                ->get()
                ->groupBy(fn (Menu $menu): string => (string) $menu->id_stan)
            : collect();

        $ringkasanPerStan = $keranjang->items
            ->groupBy(fn (ItemKeranjang $item): int => (int) $item->menu->id_stan)
            ->map(function ($items) {
                $stan = $items->first()?->menu?->stan;
                $subtotal = $items->sum(function (ItemKeranjang $item): int {
                    $addonTotal = (int) collect($item->addons ?? [])->sum('harga_tambahan');

                    return ((int) $item->menu->harga + $addonTotal) * (int) $item->jumlah;
                });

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
                'stan_menus' => $stanMenus,
            ],
        ]);
    }

    public function storeItem(Request $request, StanAvailabilityService $availabilityService, MenuAddonService $addonService): JsonResponse
    {
        $validated = $request->validate([
            'id_menu' => ['required', 'integer', Rule::exists('menus', 'id')->whereNull('deleted_at')],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer'],
        ]);

        $menu = Menu::with(['stan.pengaturanOperasional', 'addonGroups.options'])->findOrFail($validated['id_menu']);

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

        $resolvedAddons = $addonService->resolveAndValidate($menu, $validated['addons'] ?? []);

        $keranjang = Keranjang::query()
            ->firstOrCreate(['id_pembeli' => $request->user()->id]);

        $incomingNote = isset($validated['catatan']) ? trim((string) $validated['catatan']) : '';
        $normalizedNote = $incomingNote !== '' ? $incomingNote : null;

        $totalInCartForMenu = (int) ItemKeranjang::query()
            ->where('id_keranjang', $keranjang->id)
            ->where('id_menu', $menu->id)
            ->sum('jumlah');

        if ($menu->stok < $totalInCartForMenu + (int) $validated['jumlah']) {
            throw ValidationException::withMessages([
                'jumlah' => ["Stok menu '{$menu->nama_menu}' tidak mencukupi (tersisa {$menu->stok})."],
            ]);
        }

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
                'jumlah' => (int) $existingItem->jumlah + (int) $validated['jumlah'],
                'addons' => $resolvedAddons['addons'] !== [] ? $resolvedAddons['addons'] : null,
                'addon_signature' => $resolvedAddons['signature'] !== '' ? $resolvedAddons['signature'] : null,
            ]);
            $item = $existingItem->fresh(['menu.stan']);
        } else {
            $item = ItemKeranjang::query()->create([
                'id_keranjang' => $keranjang->id,
                'id_menu' => $menu->id,
                'jumlah' => $validated['jumlah'],
                'catatan' => $normalizedNote,
                'addons' => $resolvedAddons['addons'] !== [] ? $resolvedAddons['addons'] : null,
                'addon_signature' => $resolvedAddons['signature'] !== '' ? $resolvedAddons['signature'] : null,
            ]);
            $item->load('menu.stan');
        }

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan ke keranjang.',
            'data' => $item,
        ], 201);
    }

    public function updateItem(Request $request, ItemKeranjang $itemKeranjang, MenuAddonService $addonService): JsonResponse
    {
        $this->authorizeCartItem($request, $itemKeranjang);

        $validated = $request->validate([
            'jumlah' => ['sometimes', 'required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'addons' => ['sometimes', 'nullable', 'array'],
            'addons.*' => ['integer'],
        ]);

        $menu = $itemKeranjang->menu()->with(['stan', 'addonGroups.options'])->first();

        if ($menu === null || $menu->stan === null || $menu->stan->status !== 'aktif') {
            throw ValidationException::withMessages([
                'id_menu' => ['Menu atau stan sudah tidak tersedia atau tidak aktif.'],
            ]);
        }

        if (isset($validated['jumlah'])) {
            $otherQtyInCart = (int) ItemKeranjang::query()
                ->where('id_keranjang', $itemKeranjang->id_keranjang)
                ->where('id_menu', $menu->id)
                ->where('id', '!=', $itemKeranjang->id)
                ->sum('jumlah');

            if ($menu->stok < $otherQtyInCart + (int) $validated['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => ["Stok menu '{$menu->nama_menu}' tidak mencukupi (tersisa {$menu->stok})."],
                ]);
            }
        }

        $updatePayload = [];
        if (array_key_exists('jumlah', $validated)) {
            $updatePayload['jumlah'] = $validated['jumlah'];
        }
        if (array_key_exists('catatan', $validated)) {
            $note = trim((string) ($validated['catatan'] ?? ''));
            $updatePayload['catatan'] = $note !== '' ? $note : null;
        }
        if (array_key_exists('addons', $validated)) {
            $resolvedAddons = $addonService->resolveAndValidate($menu, $validated['addons'] ?? []);
            $updatePayload['addons'] = $resolvedAddons['addons'] !== [] ? $resolvedAddons['addons'] : null;
            $updatePayload['addon_signature'] = $resolvedAddons['signature'] !== '' ? $resolvedAddons['signature'] : null;
        }

        $itemKeranjang->update($updatePayload);
        $itemKeranjang->refresh();

        $duplicateTarget = ItemKeranjang::query()
            ->where('id_keranjang', $itemKeranjang->id_keranjang)
            ->where('id_menu', $itemKeranjang->id_menu)
            ->where('id', '!=', $itemKeranjang->id)
            ->where(function ($query) use ($itemKeranjang): void {
                $signature = (string) ($itemKeranjang->addon_signature ?? '');
                if ($signature === '') {
                    $query->whereNull('addon_signature')->orWhere('addon_signature', '');
                } else {
                    $query->where('addon_signature', $signature);
                }
            })
            ->where(function ($query) use ($itemKeranjang): void {
                $note = trim((string) ($itemKeranjang->catatan ?? ''));
                if ($note === '') {
                    $query->whereNull('catatan')->orWhere('catatan', '');
                } else {
                    $query->where('catatan', $note);
                }
            })
            ->first();

        if ($duplicateTarget !== null) {
            $duplicateTarget->update([
                'jumlah' => (int) $duplicateTarget->jumlah + (int) $itemKeranjang->jumlah,
            ]);
            $itemKeranjang->delete();
            $itemKeranjang = $duplicateTarget;
        }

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
