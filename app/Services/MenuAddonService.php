<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuAddonGroup;
use App\Models\MenuAddonOption;
use Illuminate\Validation\ValidationException;

class MenuAddonService
{
    /**
     * Validasi dan bangun snapshot add-on yang dipilih untuk suatu menu.
     *
     * @param  array<int, int|string>  $selectedOptionIds
     * @return array{
     *     addons: array<int, array{id_option: int, id_group: int, nama_grup: string, nama_opsi: string, harga_tambahan: int}>,
     *     harga_addons: int,
     *     signature: string
     * }
     */
    public function resolveAndValidate(Menu $menu, array $selectedOptionIds): array
    {
        $menu->loadMissing('addonGroups.options');

        $selectedIds = collect($selectedOptionIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        /** @var array<int, array{group: MenuAddonGroup, option: MenuAddonOption}> $optionMap */
        $optionMap = [];
        foreach ($menu->addonGroups as $group) {
            foreach ($group->options as $option) {
                $optionMap[(int) $option->id] = [
                    'group' => $group,
                    'option' => $option,
                ];
            }
        }

        foreach ($selectedIds as $optionId) {
            if (! isset($optionMap[$optionId])) {
                throw ValidationException::withMessages([
                    'addons' => ["Opsi add-on tidak valid untuk menu '{$menu->nama_menu}'."],
                ]);
            }

            if (! $optionMap[$optionId]['option']->is_available) {
                $namaOpsi = $optionMap[$optionId]['option']->nama_opsi;
                throw ValidationException::withMessages([
                    'addons' => ["Opsi add-on '{$namaOpsi}' sedang tidak tersedia."],
                ]);
            }
        }

        $selectedLookup = array_flip($selectedIds->all());

        foreach ($menu->addonGroups as $group) {
            $selectedInGroup = $group->options
                ->filter(static fn (MenuAddonOption $option): bool => isset($selectedLookup[(int) $option->id]))
                ->count();

            $minRequired = $group->is_required
                ? max(1, (int) $group->min_pilih)
                : (int) $group->min_pilih;

            if ($selectedInGroup < $minRequired) {
                throw ValidationException::withMessages([
                    'addons' => ["Pilihan '{$group->nama_grup}' wajib dipilih minimal {$minRequired} opsi."],
                ]);
            }

            if ((int) $group->max_pilih > 0 && $selectedInGroup > (int) $group->max_pilih) {
                throw ValidationException::withMessages([
                    'addons' => ["Pilihan '{$group->nama_grup}' maksimal {$group->max_pilih} opsi."],
                ]);
            }
        }

        $addons = [];
        $hargaAddons = 0;
        $orderedIds = [];

        foreach ($menu->addonGroups as $group) {
            foreach ($group->options as $option) {
                if (! isset($selectedLookup[(int) $option->id])) {
                    continue;
                }

                $hargaTambahan = (int) $option->harga_tambahan;
                $addons[] = [
                    'id_option' => (int) $option->id,
                    'id_group' => (int) $group->id,
                    'nama_grup' => (string) $group->nama_grup,
                    'nama_opsi' => (string) $option->nama_opsi,
                    'harga_tambahan' => $hargaTambahan,
                ];
                $hargaAddons += $hargaTambahan;
                $orderedIds[] = (int) $option->id;
            }
        }

        return [
            'addons' => $addons,
            'harga_addons' => $hargaAddons,
            'signature' => $orderedIds !== [] ? hash('sha256', implode(',', $orderedIds)) : '',
        ];
    }

    /**
     * Ambil daftar ID opsi dari snapshot add-on yang tersimpan.
     *
     * @param  array<int, array<string, mixed>>|null  $addons
     * @return array<int, int>
     */
    public function extractOptionIds(?array $addons): array
    {
        if (! is_array($addons) || $addons === []) {
            return [];
        }

        return collect($addons)
            ->map(static fn ($addon): int => (int) ($addon['id_option'] ?? 0))
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
