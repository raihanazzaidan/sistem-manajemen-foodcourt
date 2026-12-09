<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use App\Models\Meja;
use App\Models\Menu;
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
    }
}
