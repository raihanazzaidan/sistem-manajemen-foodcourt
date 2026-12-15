<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Favorit;
use App\Models\Menu;
use App\Models\Stan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoritController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->favoritePayload($request->user()->id),
        ]);
    }

    public function toggleMenu(Request $request, Menu $menu): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $existing = Favorit::query()
            ->where('id_user', $userId)
            ->where('id_menu', $menu->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $isFavorite = false;
        } else {
            Favorit::query()->create([
                'id_user' => $userId,
                'id_menu' => $menu->id,
            ]);
            $isFavorite = true;
        }

        return response()->json([
            'success' => true,
            'message' => $isFavorite
                ? "{$menu->nama_menu} ditambahkan ke favorit."
                : "{$menu->nama_menu} dihapus dari favorit.",
            'data' => [
                'is_favorite' => $isFavorite,
                ...$this->favoritePayload($userId),
            ],
        ]);
    }

    public function toggleStan(Request $request, Stan $stan): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $existing = Favorit::query()
            ->where('id_user', $userId)
            ->where('id_stan', $stan->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $isFavorite = false;
        } else {
            Favorit::query()->create([
                'id_user' => $userId,
                'id_stan' => $stan->id,
            ]);
            $isFavorite = true;
        }

        return response()->json([
            'success' => true,
            'message' => $isFavorite
                ? "{$stan->nama_stan} ditambahkan ke favorit."
                : "{$stan->nama_stan} dihapus dari favorit.",
            'data' => [
                'is_favorite' => $isFavorite,
                ...$this->favoritePayload($userId),
            ],
        ]);
    }

    /**
     * @return array{menu_ids: array<int, int>, stan_ids: array<int, int>}
     */
    private function favoritePayload(int $userId): array
    {
        $rows = Favorit::query()
            ->where('id_user', $userId)
            ->get(['id_menu', 'id_stan']);

        return [
            'menu_ids' => $rows->pluck('id_menu')
                ->filter(fn ($id): bool => $id !== null)
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all(),
            'stan_ids' => $rows->pluck('id_stan')
                ->filter(fn ($id): bool => $id !== null)
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all(),
        ];
    }
}
