<?php

namespace App\Http\Controllers\Stan;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuAddonGroup;
use App\Models\Stan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuAddonController extends Controller
{
    public function index(Request $request, Menu $menu): JsonResponse
    {
        $this->authorizeMenuOwner($request, $menu);

        $menu->load('addonGroups.options');

        return response()->json([
            'success' => true,
            'message' => 'Daftar grup add-on menu berhasil diambil.',
            'data' => [
                'id_menu' => $menu->id,
                'addon_groups' => $menu->addonGroups,
            ],
        ]);
    }

    public function sync(Request $request, Menu $menu): JsonResponse
    {
        $this->authorizeMenuOwner($request, $menu);

        $validated = $request->validate([
            'groups' => ['present', 'array', 'max:20'],
            'groups.*.nama_grup' => ['required', 'string', 'max:100'],
            'groups.*.is_required' => ['required', 'boolean'],
            'groups.*.min_pilih' => ['nullable', 'integer', 'min:0'],
            'groups.*.max_pilih' => ['nullable', 'integer', 'min:0'],
            'groups.*.options' => ['required', 'array', 'min:1', 'max:30'],
            'groups.*.options.*.nama_opsi' => ['required', 'string', 'max:100'],
            'groups.*.options.*.harga_tambahan' => ['required', 'integer', 'min:0'],
            'groups.*.options.*.is_available' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['groups'] as $index => $group) {
            $isRequired = (bool) $group['is_required'];
            $minPilih = $isRequired ? max(1, (int) ($group['min_pilih'] ?? 1)) : (int) ($group['min_pilih'] ?? 0);
            $maxPilih = (int) ($group['max_pilih'] ?? ($isRequired ? 1 : 0));

            if ($maxPilih > 0 && $minPilih > $maxPilih) {
                throw ValidationException::withMessages([
                    "groups.{$index}.min_pilih" => ["Minimal pilihan grup '{$group['nama_grup']}' tidak boleh melebihi maksimal pilihan."],
                ]);
            }

            $availableCount = collect($group['options'])
                ->filter(static fn (array $option): bool => (bool) ($option['is_available'] ?? true))
                ->count();

            if ($minPilih > $availableCount) {
                throw ValidationException::withMessages([
                    "groups.{$index}.options" => ["Grup '{$group['nama_grup']}' membutuhkan minimal {$minPilih} opsi yang tersedia."],
                ]);
            }
        }

        DB::transaction(function () use ($menu, $validated): void {
            $menu->addonGroups()->delete();

            foreach ($validated['groups'] as $groupIndex => $groupData) {
                $isRequired = (bool) $groupData['is_required'];
                $minPilih = $isRequired ? max(1, (int) ($groupData['min_pilih'] ?? 1)) : (int) ($groupData['min_pilih'] ?? 0);
                $maxPilih = (int) ($groupData['max_pilih'] ?? ($isRequired ? 1 : 0));

                /** @var MenuAddonGroup $group */
                $group = $menu->addonGroups()->create([
                    'nama_grup' => trim((string) $groupData['nama_grup']),
                    'is_required' => $isRequired,
                    'min_pilih' => $minPilih,
                    'max_pilih' => $maxPilih,
                    'urutan' => $groupIndex,
                ]);

                foreach ($groupData['options'] as $optionIndex => $optionData) {
                    $group->options()->create([
                        'nama_opsi' => trim((string) $optionData['nama_opsi']),
                        'harga_tambahan' => (int) $optionData['harga_tambahan'],
                        'is_available' => (bool) ($optionData['is_available'] ?? true),
                        'urutan' => $optionIndex,
                    ]);
                }
            }
        });

        $menu->load('addonGroups.options');

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan add-on menu berhasil disimpan.',
            'data' => [
                'id_menu' => $menu->id,
                'addon_groups' => $menu->addonGroups,
            ],
        ]);
    }

    protected function authorizeMenuOwner(Request $request, Menu $menu): void
    {
        $user = $request->user();

        if ($user === null) {
            abort(401, 'Tidak terautentikasi.');
        }

        if ($user->role === 'admin') {
            return;
        }

        $stan = Stan::query()->where('id_user', $user->id)->first();

        if ($stan === null || (int) $menu->id_stan !== (int) $stan->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola add-on menu ini.');
        }
    }
}
