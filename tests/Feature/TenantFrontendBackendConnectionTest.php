<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantFrontendBackendConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_inertia_tenant_merender_props_dari_backend(): void
    {
        $this->withoutVite();

        $penjual = User::factory()->create(['role' => 'penjual', 'name' => 'Penjual Test']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Nusantara',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        $meja = Meja::query()->create(['nomor' => 'M-01', 'is_active' => true]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-TENANT-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 15000,
            'status_pembayaran' => 'paid',
            'status' => 'selesai',
            'paid_at' => now(),
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'id_meja' => $meja->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'dine-in',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 15000,
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-002',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 15000,
        ]);

        $this->actingAs($penjual)
            ->get('/tenant/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Dashboard')
                ->where('stan.id', $stan->id)
                ->has('pesanans', 2)
            );

        $this->actingAs($penjual)
            ->get('/tenant/pesanan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Pesanan')
                ->where('stan.id', $stan->id)
                ->has('pesanans', 2)
                ->has('mejas', 1)
            );

        $this->actingAs($penjual)
            ->get('/tenant/menu')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Menu')
                ->where('stan.id', $stan->id)
                ->has('menus', 1)
                ->where('menus.0.id', $menu->id)
            );

        $this->actingAs($penjual)
            ->get('/tenant/riwayat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Riwayat')
                ->where('stan.id', $stan->id)
                ->has('pesanans', 1)
                ->where('pesanans.0.status', 'selesai')
            );

        $this->actingAs($penjual)
            ->get('/tenant/pendapatan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Pendapatan')
                ->where('stan.id', $stan->id)
            );

        $this->actingAs($penjual)
            ->get('/tenant/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Profil')
                ->where('stan.id', $stan->id)
            );
    }

    public function test_endpoint_api_tenant_berjalan_dengan_session_web_dan_logout_berfungsi(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Kopi',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        $meja = Meja::query()->create(['nomor' => 'M-02', 'is_active' => true]);

        $headers = [
            'Referer' => 'http://localhost:8000',
            'X-Requested-With' => 'XMLHttpRequest',
        ];

        // 1. Tambah, ubah, dan hapus menu
        $createMenuResponse = $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/menu', [
                'id_stan' => $stan->id,
                'nama_menu' => 'Es Kopi Susu',
                'harga' => 12000,
                'stok' => 15,
                'kategori' => 'minuman',
            ])
            ->assertCreated();

        $menuId = $createMenuResponse->json('data.id');

        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->post('/api/menu/'.$menuId, [
                '_method' => 'PUT',
                'id_stan' => $stan->id,
                'nama_menu' => 'Es Kopi Susu Gula Aren',
                'harga' => 14000,
                'stok' => 20,
                'kategori' => 'minuman',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_menu', 'Es Kopi Susu Gula Aren');

        // 2. Catat pesanan Walk-In dan ubah status pesanan
        $walkInResponse = $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/penjual/pesanan/walk-in', [
                'tipe_order' => 'dine-in',
                'id_meja' => $meja->id,
                'items' => [
                    ['id_menu' => $menuId, 'jumlah' => 2, 'catatan' => 'Sedikit es'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'sedang diproses');

        $pesananId = $walkInResponse->json('data.id');

        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->patchJson("/api/penjual/pesanan/{$pesananId}/status", ['status' => 'siap diambil'])
            ->assertOk()
            ->assertJsonPath('data.status', 'siap diambil');

        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->patchJson("/api/penjual/pesanan/{$pesananId}/status", ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        // 3. Cek endpoint dashboard / pesanan / pendapatan
        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->getJson('/api/penjual/pesanan')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['stan', 'pesanans']]);

        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->getJson('/api/penjual/pendapatan')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['stan', 'ringkasan', 'pesanans']]);

        // 4. Ubah profil stan
        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->post("/api/stan/{$stan->id}", [
                '_method' => 'PUT',
                'nama_stan' => 'Stan Kopi Kampus',
                'deskripsi' => 'Kopi segar setiap hari',
                'kategori' => 'minuman',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_stan', 'Stan Kopi Kampus');

        // 5. Hapus menu
        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->deleteJson("/api/menu/{$menuId}")
            ->assertOk();

        // 6. Logout web (/keluar)
        $this->actingAs($penjual, 'web')
            ->post('/keluar')
            ->assertRedirect(route('login'));

        $this->assertGuest('web');
    }
}
