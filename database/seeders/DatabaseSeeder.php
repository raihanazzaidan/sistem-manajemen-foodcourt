<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\PengaturanStan;
use App\Models\Stan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // user admin
        User::updateOrCreate(
            ['email' => 'admin@foodcourt.test'],
            [
                'name' => 'Administrator Foodcourt',
                'role' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );

        // user penjual 1
        $penjual1 = User::updateOrCreate(
            ['email' => 'penjual1@foodcourt.test'],
            [
                'name' => 'Budi Santoso',
                'role' => 'penjual',
                'password' => Hash::make('password123'),
            ]
        );

        // user penjual 2
        $penjual2 = User::updateOrCreate(
            ['email' => 'penjual2@foodcourt.test'],
            [
                'name' => 'Siti Aminah',
                'role' => 'penjual',
                'password' => Hash::make('password123'),
            ]
        );

        // user penjual 3
        $penjual3 = User::updateOrCreate(
            ['email' => 'penjual3@foodcourt.test'],
            [
                'name' => 'Dimas Pratama',
                'role' => 'penjual',
                'password' => Hash::make('password123'),
            ]
        );

        // user mahasiswa
        $mahasiswa = User::updateOrCreate(
            ['email' => '25051204170@mhs.unesa.ac.id'],
            [
                'name' => 'Muhammad Raihan Azzaidan',
                'role' => 'mahasiswa',
                'password' => Hash::make('rey12345'),
            ]
        );

        // seed stan penjual 1
        $stanMakanan = Stan::updateOrCreate(
            ['id_user' => $penjual1->id],
            [
                'nama_stan' => 'Stan 01 - Lalapan & Geprek Cak Budi',
                'deskripsi' => 'Menyediakan berbagai macam lalapan dan ayam geprek dengan sambal spesial.',
                'kategori' => 'makanan berat',
                'status' => 'aktif',
                'logo' => null,
            ]
        );

        // seed mahasiswa
        $mahasiswa = Mahasiswa::updateOrCreate(
            ['id_user' => $mahasiswa->id],
            [
                'nim' => '25051204170',
                'prodi' => 'Teknik Informatika',
            ]
        );

        // seed menu untuk stan penjual 1
        $menus = [
            [
                'id_stan' => $stanMakanan->id,
                'nama_menu' => 'Nasi Ayam Geprek Sambal Bawang',
                'harga' => 13000,
                'stok' => 25,
                'kategori' => 'makanan',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMakanan->id,
                'nama_menu' => 'Nasi Lalapan Lele Goreng',
                'harga' => 12000,
                'stok' => 20,
                'kategori' => 'makanan',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMakanan->id,
                'nama_menu' => 'Nasi Tahu Tempe Penyet',
                'harga' => 9000,
                'stok' => 30,
                'kategori' => 'makanan',
                'foto' => null,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(
                [
                    'id_stan' => $menu['id_stan'],
                    'nama_menu' => $menu['nama_menu'],
                ],
                $menu
            );
        }

        // seed stan penjual 2 (Minuman & Dessert)
        $stanMinuman = Stan::updateOrCreate(
            ['id_user' => $penjual2->id],
            [
                'nama_stan' => 'Stan 02 - Kedai Es & Kopi Bu Siti',
                'deskripsi' => 'Aneka minuman segar, es teh, kopi susu kampus, dan camilan pendamping.',
                'kategori' => 'minuman',
                'alamat' => 'Area Tengah Kios 02',
                'status' => 'aktif',
                'logo' => null,
            ]
        );

        PengaturanStan::updateOrCreate(
            ['id_stan' => $stanMinuman->id],
            [
                ...PengaturanStan::defaultsForStan((int) $stanMinuman->id),
                'estimasi_siap' => '5-10 mnt',
                'catatan_pembeli' => 'Tersedia pilihan level gula dan es batu.',
                'jam_operasional' => array_map(
                    fn (array $day): array => [...$day, 'aktif' => true, 'buka_24_jam' => true],
                    PengaturanStan::defaultWeeklySchedule()
                ),
            ]
        );

        $menusStan2 = [
            [
                'id_stan' => $stanMinuman->id,
                'nama_menu' => 'Es Teh Manis Jumbo',
                'deskripsi' => 'Teh melati dingin ukuran jumbo penyegar dahaga.',
                'harga' => 5000,
                'stok' => 40,
                'kategori' => 'minuman',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMinuman->id,
                'nama_menu' => 'Es Kopi Susu Kampus',
                'deskripsi' => 'Espresso arabika dengan susu segar dan gula aren.',
                'harga' => 12000,
                'stok' => 25,
                'kategori' => 'minuman',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMinuman->id,
                'nama_menu' => 'Matcha Latte Dingin',
                'deskripsi' => 'Perpaduan matcha premium dan susu full cream.',
                'harga' => 14000,
                'stok' => 18,
                'kategori' => 'minuman',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMinuman->id,
                'nama_menu' => 'Es Jeruk Peras Murni',
                'deskripsi' => 'Jeruk peras segar tanpa pemanis buatan.',
                'harga' => 7000,
                'stok' => 30,
                'kategori' => 'minuman',
                'foto' => null,
            ],
            [
                'id_stan' => $stanMinuman->id,
                'nama_menu' => 'Topping Boba Gula Aren',
                'deskripsi' => 'Tambahan boba kenyal untuk minuman favoritmu.',
                'harga' => 4000,
                'stok' => 20,
                'kategori' => 'add on',
                'foto' => null,
            ],
        ];

        foreach ($menusStan2 as $menu) {
            Menu::updateOrCreate(
                [
                    'id_stan' => $menu['id_stan'],
                    'nama_menu' => $menu['nama_menu'],
                ],
                $menu
            );
        }

        // seed stan penjual 3 (Mie & Bakso)
        $stanBakso = Stan::updateOrCreate(
            ['id_user' => $penjual3->id],
            [
                'nama_stan' => 'Stan 03 - Mie & Bakso Mas Dimas',
                'deskripsi' => 'Bakso urat kuah kaldu sapi dan mie ayam pangsit hangat setiap hari.',
                'kategori' => 'makanan berat',
                'alamat' => 'Area Depan Kios 03',
                'status' => 'aktif',
                'logo' => null,
            ]
        );

        PengaturanStan::updateOrCreate(
            ['id_stan' => $stanBakso->id],
            [
                ...PengaturanStan::defaultsForStan((int) $stanBakso->id),
                'estimasi_siap' => '10-15 mnt',
                'catatan_pembeli' => 'Tulis di catatan jika ingin kuah dipisah.',
                'jam_operasional' => array_map(
                    fn (array $day): array => [...$day, 'aktif' => true, 'buka_24_jam' => true],
                    PengaturanStan::defaultWeeklySchedule()
                ),
            ]
        );

        $menusStan3 = [
            [
                'id_stan' => $stanBakso->id,
                'nama_menu' => 'Bakso Urat Komplit',
                'deskripsi' => 'Bakso urat daging sapi dengan tahu, siomay, dan bihun.',
                'harga' => 15000,
                'stok' => 22,
                'kategori' => 'makanan',
                'foto' => null,
            ],
            [
                'id_stan' => $stanBakso->id,
                'nama_menu' => 'Mie Ayam Pangsit Rebus',
                'deskripsi' => 'Mie kenyal dengan topping ayam kecap dan pangsit lembut.',
                'harga' => 13000,
                'stok' => 24,
                'kategori' => 'makanan',
                'foto' => null,
            ],
            [
                'id_stan' => $stanBakso->id,
                'nama_menu' => 'Mie Yamin Pedas Manis',
                'deskripsi' => 'Mie yamin bumbu spesial dengan level pedas menggoda.',
                'harga' => 14000,
                'stok' => 15,
                'kategori' => 'makanan',
                'foto' => null,
            ],
            [
                'id_stan' => $stanBakso->id,
                'nama_menu' => 'Kerupuk Pangsit Goreng',
                'deskripsi' => 'Pangsit goreng renyah sebagai pelengkap mie atau bakso.',
                'harga' => 3000,
                'stok' => 35,
                'kategori' => 'add on',
                'foto' => null,
            ],
            [
                'id_stan' => $stanBakso->id,
                'nama_menu' => 'Bakso Mercon Jumbo',
                'deskripsi' => 'Bakso isi cabai rawit pedas (stok uji habis).',
                'harga' => 17000,
                'stok' => 0,
                'kategori' => 'makanan',
                'foto' => null,
            ],
        ];

        foreach ($menusStan3 as $menu) {
            Menu::updateOrCreate(
                [
                    'id_stan' => $menu['id_stan'],
                    'nama_menu' => $menu['nama_menu'],
                ],
                $menu
            );
        }

        // seed meja kantin (Meja 1 - Meja 30)
        for ($i = 1; $i <= 30; $i++) {
            $area = match (true) {
                $i <= 10 => 'Area Depan',
                $i <= 20 => 'Area Tengah',
                default => 'Area Belakang',
            };

            Meja::updateOrCreate(
                ['nomor' => sprintf('M-%02d', $i)],
                [
                    'keterangan' => $area,
                    'is_active' => true,
                ]
            );
        }

        $this->call(MenuAddonSeeder::class);
    }
}
