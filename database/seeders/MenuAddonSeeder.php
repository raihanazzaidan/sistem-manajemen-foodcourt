<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuAddonGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuAddonSeeder extends Seeder
{
    /**
     * Mengisi grup dan opsi add-on (Wajib & Opsional) sesuai masing-masing menu utama.
     */
    public function run(): void
    {
        $menus = Menu::query()
            ->where('kategori', '!=', 'add on')
            ->get();

        foreach ($menus as $menu) {
            if ($menu->addonGroups()->exists()) {
                continue;
            }

            $groups = $this->resolveGroupsForMenu($menu);

            if ($groups === []) {
                continue;
            }

            DB::transaction(function () use ($menu, $groups): void {
                foreach ($groups as $groupIndex => $groupData) {
                    /** @var MenuAddonGroup $group */
                    $group = $menu->addonGroups()->create([
                        'nama_grup' => $groupData['nama_grup'],
                        'is_required' => $groupData['is_required'],
                        'min_pilih' => $groupData['min_pilih'],
                        'max_pilih' => $groupData['max_pilih'],
                        'urutan' => $groupIndex,
                    ]);

                    foreach ($groupData['options'] as $optionIndex => $optionData) {
                        $group->options()->create([
                            'nama_opsi' => $optionData['nama_opsi'],
                            'harga_tambahan' => $optionData['harga_tambahan'],
                            'is_available' => true,
                            'urutan' => $optionIndex,
                        ]);
                    }
                }
            });
        }
    }

    /**
     * @return array<int, array{
     *     nama_grup: string,
     *     is_required: bool,
     *     min_pilih: int,
     *     max_pilih: int,
     *     options: array<int, array{nama_opsi: string, harga_tambahan: int}>
     * }>
     */
    private function resolveGroupsForMenu(Menu $menu): array
    {
        $name = strtolower((string) $menu->nama_menu);
        $category = strtolower((string) $menu->kategori);

        if (str_contains($name, 'geprek') || str_contains($name, 'lalapan') || str_contains($name, 'penyet')) {
            $toppingOptions = [
                ['nama_opsi' => 'Telur Ceplok', 'harga_tambahan' => 4000],
                ['nama_opsi' => 'Nasi Ekstra', 'harga_tambahan' => 4000],
                ['nama_opsi' => 'Sambal Bawang Ekstra', 'harga_tambahan' => 2000],
            ];

            if (str_contains($name, 'geprek')) {
                array_unshift($toppingOptions, ['nama_opsi' => 'Keju Mozzarella', 'harga_tambahan' => 5000]);
            }

            return [
                [
                    'nama_grup' => 'Tingkat Kepedasan',
                    'is_required' => true,
                    'min_pilih' => 1,
                    'max_pilih' => 1,
                    'options' => [
                        ['nama_opsi' => 'Level 1 (Tidak Pedas)', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Level 2 (Sedang)', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Level 3 (Pedas)', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Level 4 (Ekstra Pedas)', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Level 5 (Super Pedas)', 'harga_tambahan' => 0],
                    ],
                ],
                [
                    'nama_grup' => 'Ekstra Lauk & Topping',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 3,
                    'options' => $toppingOptions,
                ],
                [
                    'nama_grup' => 'Kemasan & Alat Makan',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 2,
                    'options' => [
                        ['nama_opsi' => 'Sendok & Garpu', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Kantong Plastik', 'harga_tambahan' => 500],
                    ],
                ],
            ];
        }

        if (str_contains($name, 'bakso') || str_contains($name, 'mie')) {
            $toppingOptions = [
                ['nama_opsi' => 'Kerupuk Pangsit Goreng', 'harga_tambahan' => 3000],
                ['nama_opsi' => 'Bakso Kecil (2 pcs)', 'harga_tambahan' => 4000],
                ['nama_opsi' => 'Pangsit Rebus (3 pcs)', 'harga_tambahan' => 4000],
                ['nama_opsi' => 'Telur Puyuh', 'harga_tambahan' => 3000],
            ];

            return [
                [
                    'nama_grup' => 'Tingkat Kepedasan',
                    'is_required' => true,
                    'min_pilih' => 1,
                    'max_pilih' => 1,
                    'options' => [
                        ['nama_opsi' => 'Tidak Pedas', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Sedang', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Pedas', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Ekstra Pedas', 'harga_tambahan' => 0],
                    ],
                ],
                [
                    'nama_grup' => 'Pelengkap & Topping',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 3,
                    'options' => $toppingOptions,
                ],
                [
                    'nama_grup' => 'Kemasan & Alat Makan',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 2,
                    'options' => [
                        ['nama_opsi' => 'Kuah Dipisah', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Sendok & Garpu', 'harga_tambahan' => 0],
                    ],
                ],
            ];
        }

        if (str_contains($name, 'kopi') || str_contains($name, 'latte') || str_contains($name, 'matcha')) {
            $toppingOptions = [
                ['nama_opsi' => 'Topping Boba Gula Aren', 'harga_tambahan' => 4000],
                ['nama_opsi' => 'Cheese Foam', 'harga_tambahan' => 4000],
            ];

            if (str_contains($name, 'kopi')) {
                $toppingOptions[] = ['nama_opsi' => 'Espresso Shot', 'harga_tambahan' => 5000];
            }

            return [
                [
                    'nama_grup' => 'Takaran Gula',
                    'is_required' => true,
                    'min_pilih' => 1,
                    'max_pilih' => 1,
                    'options' => [
                        ['nama_opsi' => 'Normal Sugar', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Less Sugar', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'No Sugar', 'harga_tambahan' => 0],
                    ],
                ],
                [
                    'nama_grup' => 'Takaran Es',
                    'is_required' => true,
                    'min_pilih' => 1,
                    'max_pilih' => 1,
                    'options' => [
                        ['nama_opsi' => 'Normal Ice', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Less Ice', 'harga_tambahan' => 0],
                    ],
                ],
                [
                    'nama_grup' => 'Ekstra Topping',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 2,
                    'options' => $toppingOptions,
                ],
            ];
        }

        if ($category === 'minuman') {
            return [
                [
                    'nama_grup' => 'Takaran Gula & Es',
                    'is_required' => true,
                    'min_pilih' => 1,
                    'max_pilih' => 1,
                    'options' => [
                        ['nama_opsi' => 'Normal Sugar & Ice', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'Less Sugar & Less Ice', 'harga_tambahan' => 0],
                        ['nama_opsi' => 'No Sugar', 'harga_tambahan' => 0],
                    ],
                ],
                [
                    'nama_grup' => 'Ekstra Topping',
                    'is_required' => false,
                    'min_pilih' => 0,
                    'max_pilih' => 2,
                    'options' => [
                        ['nama_opsi' => 'Topping Boba Gula Aren', 'harga_tambahan' => 4000],
                        ['nama_opsi' => 'Jelly Kelapa', 'harga_tambahan' => 3000],
                    ],
                ],
            ];
        }

        return [
            [
                'nama_grup' => 'Tingkat Kepedasan',
                'is_required' => true,
                'min_pilih' => 1,
                'max_pilih' => 1,
                'options' => [
                    ['nama_opsi' => 'Tidak Pedas', 'harga_tambahan' => 0],
                    ['nama_opsi' => 'Sedang', 'harga_tambahan' => 0],
                    ['nama_opsi' => 'Pedas', 'harga_tambahan' => 0],
                ],
            ],
            [
                'nama_grup' => 'Kemasan & Alat Makan',
                'is_required' => false,
                'min_pilih' => 0,
                'max_pilih' => 2,
                'options' => [
                    ['nama_opsi' => 'Sendok & Garpu', 'harga_tambahan' => 0],
                    ['nama_opsi' => 'Kantong Plastik', 'harga_tambahan' => 500],
                ],
            ],
        ];
    }
}
