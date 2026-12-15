<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Stan;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class PemulihanController extends Controller
{
    /**
     * Daftar seluruh data terhapus (soft delete) untuk dipulihkan Admin.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis' => ['nullable', Rule::in(['tenant', 'menu', 'meja', 'Tenant', 'Menu', 'Meja'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $filterJenis = isset($validated['jenis']) ? strtolower($validated['jenis']) : null;
        $keyword = isset($validated['q']) ? strtolower(trim($validated['q'])) : '';

        $items = collect();

        if ($filterJenis === null || $filterJenis === 'tenant') {
            $items = $items->merge(
                Stan::onlyTrashed()
                    ->with('deletedBy:id,name')
                    ->latest('deleted_at')
                    ->get()
                    ->map(fn (Stan $stan): array => [
                        'id' => $stan->id,
                        'tipe' => 'tenant',
                        'jenis' => 'Tenant',
                        'nama' => $stan->nama_stan,
                        'oleh' => $stan->deletedBy?->name ?? 'Sistem',
                        'tgl' => $stan->deleted_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '-',
                        'deleted_at' => $stan->deleted_at?->toIso8601String(),
                    ])
            );
        }

        if ($filterJenis === null || $filterJenis === 'menu') {
            $items = $items->merge(
                Menu::onlyTrashed()
                    ->with([
                        'stan' => fn ($q) => $q->withTrashed()->select('id', 'nama_stan'),
                        'deletedBy:id,name',
                    ])
                    ->latest('deleted_at')
                    ->get()
                    ->map(fn (Menu $menu): array => [
                        'id' => $menu->id,
                        'tipe' => 'menu',
                        'jenis' => 'Menu',
                        'nama' => $menu->stan ? "{$menu->nama_menu} ({$menu->stan->nama_stan})" : $menu->nama_menu,
                        'oleh' => $menu->deletedBy?->name ?? 'Sistem',
                        'tgl' => $menu->deleted_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '-',
                        'deleted_at' => $menu->deleted_at?->toIso8601String(),
                    ])
            );
        }

        if ($filterJenis === null || $filterJenis === 'meja') {
            $items = $items->merge(
                Meja::onlyTrashed()
                    ->with('deletedBy:id,name')
                    ->latest('deleted_at')
                    ->get()
                    ->map(fn (Meja $meja): array => [
                        'id' => $meja->id,
                        'tipe' => 'meja',
                        'jenis' => 'Meja',
                        'nama' => "Meja {$meja->nomor}",
                        'oleh' => $meja->deletedBy?->name ?? 'Sistem',
                        'tgl' => $meja->deleted_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '-',
                        'deleted_at' => $meja->deleted_at?->toIso8601String(),
                    ])
            );
        }

        /** @var Collection<int, array<string, mixed>> $sorted */
        $sorted = $items
            ->when($keyword !== '', fn (Collection $col): Collection => $col->filter(
                fn (array $item): bool => str_contains(strtolower((string) $item['nama']), $keyword)
                    || str_contains(strtolower((string) $item['oleh']), $keyword)
            ))
            ->sortByDesc('deleted_at')
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar data terhapus berhasil diambil.',
            'data' => $sorted,
        ]);
    }

    /**
     * Memulihkan (restore) data terhapus berdasarkan tipe dan ID.
     */
    public function restore(Request $request, string $tipe, int $id): JsonResponse
    {
        $normalizedType = strtolower($tipe);

        $target = match ($normalizedType) {
            'tenant' => Stan::onlyTrashed()->findOrFail($id),
            'menu' => Menu::onlyTrashed()->findOrFail($id),
            'meja' => Meja::onlyTrashed()->findOrFail($id),
            default => abort(404, 'Tipe data pemulihan tidak dikenali.'),
        };

        if ($normalizedType === 'menu') {
            $parentStan = Stan::withTrashed()->find($target->id_stan);

            if ($parentStan === null || $parentStan->trashed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Menu tidak dapat dipulihkan karena stan pemiliknya masih terhapus. Pulihkan stan terlebih dahulu.',
                ], 422);
            }
        }

        $target->restore();
        $target->update(['deleted_by' => null]);

        [$objek, $label] = match ($normalizedType) {
            'tenant' => ['Tenant', "Memulihkan tenant {$target->nama_stan}"],
            'menu' => ['Menu', "Memulihkan menu {$target->nama_menu}"],
            'meja' => ['Meja', "Memulihkan meja {$target->nomor}"],
        };

        ActivityLogger::log('Pulihkan', $objek, $label, $request->user(), [
            'restored_type' => $normalizedType,
            'restored_id' => $id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$objek} berhasil dipulihkan.",
            'data' => $target->fresh(),
        ]);
    }
}
