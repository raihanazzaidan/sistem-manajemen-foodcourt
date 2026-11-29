<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Stan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjualMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_relasi_user_ke_stan_berfungsi(): void
    {
        $penjual = User::factory()->create();
        $stan = Stan::create([
            'id_pemilik' => $penjual->id,
            'nama_stan'  => 'Stan Ayam Geprek',
        ]);

        $this->assertNotNull($penjual->stan);
        $this->assertEquals($stan->id, $penjual->stan->id);
    }

    public function test_crud_menu_penjual(): void
    {
        $penjual = User::factory()->create();
        $stan = Stan::create([
            'id_pemilik' => $penjual->id,
            'nama_stan'  => 'Stan Ayam Geprek',
        ]);

        // 1. Store (Tambah menu)
        $storeResponse = $this->actingAs($penjual)->postJson('/penjual/menus', [
            'id_stan'   => $stan->id,
            'nama_menu' => 'Ayam Geprek Sambal Matah',
            'harga'     => 15000,
            'stok'      => 10,
            'kategori'  => 'makanan',
        ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_menu', 'Ayam Geprek Sambal Matah')
            ->assertJsonPath('data.stan.id', $stan->id);

        $menuId = $storeResponse->json('data.id');

        // 2. Index (Daftar menu + filter)
        $this->actingAs($penjual)
            ->getJson("/penjual/menus?id_stan={$stan->id}&kategori=makanan")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');

        // 3. Show (Detail menu)
        $this->actingAs($penjual)
            ->getJson("/penjual/menus/{$menuId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $menuId);

        // 4. Update (Ubah menu)
        $this->actingAs($penjual)
            ->putJson("/penjual/menus/{$menuId}", [
                'nama_menu' => 'Ayam Geprek Keju',
                'harga'     => 18000,
                'stok'      => 5,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_menu', 'Ayam Geprek Keju')
            ->assertJsonPath('data.stok', 5);

        // 5. Destroy (Hapus menu)
        $this->actingAs($penjual)
            ->deleteJson("/penjual/menus/{$menuId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('menus', ['id' => $menuId]);
    }
}