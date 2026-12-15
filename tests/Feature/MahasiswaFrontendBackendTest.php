<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MahasiswaFrontendBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_mahasiswa_mengembalikan_maksimal_empat_menu_per_stan_dan_pengumuman(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $penjual1 = User::factory()->create(['role' => 'penjual']);
        $penjual2 = User::factory()->create(['role' => 'penjual']);

        $stan1 = Stan::query()->create([
            'id_user' => $penjual1->id,
            'nama_stan' => 'Stan Alpha',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);
        $stan2 = Stan::query()->create([
            'id_user' => $penjual2->id,
            'nama_stan' => 'Stan Beta',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Menu::query()->create([
                'id_stan' => $stan1->id,
                'nama_menu' => "Menu Alpha {$i}",
                'harga' => 10000 + $i * 1000,
                'stok' => 10,
                'kategori' => 'makanan',
            ]);
            Menu::query()->create([
                'id_stan' => $stan2->id,
                'nama_menu' => "Menu Beta {$i}",
                'harga' => 8000 + $i * 1000,
                'stok' => 10,
                'kategori' => 'minuman',
            ]);
        }

        Pengumuman::query()->create([
            'judul' => 'Promo Awal Semester',
            'isi' => 'Nikmati menu hemat di semua stan.',
            'is_aktif' => true,
        ]);

        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/home')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/Home')
                ->has('stans', 2)
                ->has('stans.0.menus', 4)
                ->has('stans.1.menus', 4)
                ->has('announcements', 1)
                ->has('stats')
            );
    }

    public function test_mahasiswa_dapat_memperbarui_profil_dan_kata_sandi(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Lama',
            'role' => 'mahasiswa',
            'password' => Hash::make('passwordlama'),
        ]);

        Mahasiswa::query()->create([
            'id_user' => $user->id,
            'nim' => '25051204001',
            'prodi' => 'Sistem Informasi',
            'fakultas' => 'Teknik',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/mahasiswa/profil', [
            'name' => 'Siti Baru',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknik',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Siti Baru')
            ->assertJsonPath('data.mahasiswa.prodi', 'Teknik Informatika')
            ->assertJsonPath('data.mahasiswa.fakultas', 'Fakultas Teknik');

        $this->putJson('/api/mahasiswa/password', [
            'current_password' => 'salah1234',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->putJson('/api/mahasiswa/password', [
            'current_password' => 'passwordlama',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertOk();

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
    }

    public function test_halaman_detail_dan_status_pesanan_mahasiswa_memuat_data_asli_dan_refund(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Nusantara',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Nasi Goreng',
            'deskripsi' => 'Nasi goreng spesial.',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        $transaksi = Transaksi::query()->create([
            'id_pembeli' => $mahasiswa->id,
            'kode_transaksi' => 'TRX-MHS-001',
            'total_bayar' => 15000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        Pesanan::query()->create([
            'id_stan' => $stan->id,
            'id_pembeli' => $mahasiswa->id,
            'id_transaksi' => $transaksi->id,
            'nomor_antrean' => 'S1-001',
            'tipe_pesanan' => 'online',
            'tipe_order' => 'take-away',
            'total_harga' => 15000,
            'status' => 'sedang diproses',
        ]);

        $this->actingAs($mahasiswa)
            ->get("/mahasiswa/menu/{$menu->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/DetailMenu')
                ->where('menu.nama_menu', 'Nasi Goreng')
            );

        $this->actingAs($mahasiswa)
            ->get("/mahasiswa/tenant/{$stan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/DetailTenant')
                ->where('stan.nama_stan', 'Stan Nusantara')
            );

        Sanctum::actingAs($mahasiswa);
        $this->postJson('/api/transaksi/TRX-MHS-001/refund', [
            'alasan' => 'Pesanan terlalu lama menunggu.',
        ])->assertCreated();

        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/status-pesanan/TRX-MHS-001')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/StatusPesanan')
                ->where('transaksi.kode_transaksi', 'TRX-MHS-001')
                ->has('transaksi.refunds', 1)
            );
    }

    public function test_menu_add_on_tidak_ditampilkan_di_dashboard_dan_katalog_mahasiswa(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        $stan = Stan::create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Utama',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $menuUtama = Menu::create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Ayam Geprek',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        Menu::create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Kerupuk Pangsit',
            'harga' => 3000,
            'stok' => 10,
            'kategori' => 'add on',
        ]);

        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/home')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/Home')
                ->has('allMenus', 1)
                ->where('allMenus.0.id', $menuUtama->id)
                ->has('stans.0.menus', 1)
            );

        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/menu')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/Menu')
                ->has('menus', 1)
                ->where('menus.0.id', $menuUtama->id)
                ->has('stans.0.menus', 1)
            );

        $this->actingAs($mahasiswa)
            ->get("/mahasiswa/tenant/{$stan->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/DetailTenant')
                ->has('stan.menus', 1)
                ->where('stan.menus.0.id', $menuUtama->id)
            );
    }
}
