<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Stan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ValidasiDanProteksiKepemilikanTest extends TestCase
{
    use RefreshDatabase;

    public function test_penjual_bisa_kelola_menu_milik_sendiri_dengan_validasi_kategori_dan_diblokir_untuk_stan_lain(): void
    {
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create(['id_user' => $penjualA->id, 'nama_stan' => 'Stan A', 'status' => 'aktif']);
        $stanB = Stan::query()->create(['id_user' => $penjualB->id, 'nama_stan' => 'Stan B', 'status' => 'aktif']);

        $menuB = Menu::query()->create([
            'id_stan' => $stanB->id,
            'nama_menu' => 'Soto Ayam',
            'harga' => 12000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        Sanctum::actingAs($penjualA);

        // Kategori invalid ditolak
        $this->postJson('/api/menu', [
            'nama_menu' => 'Bakso',
            'harga' => 10000,
            'stok' => 5,
            'kategori' => 'snack',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['kategori']);

        // Kategori valid (case-insensitive dinormalisasi) berhasil dan otomatis memakai stan milik Penjual A
        $createRes = $this->postJson('/api/menu', [
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 8,
            'kategori' => 'Makanan',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.id_stan', $stanA->id)
            ->assertJsonPath('data.kategori', 'makanan');

        $menuAId = $createRes->json('data.id');

        // Penjual A tidak bisa tambah menu ke Stan B
        $this->postJson('/api/menu', [
            'id_stan' => $stanB->id,
            'nama_menu' => 'Menu Susupan',
            'harga' => 5000,
            'stok' => 1,
            'kategori' => 'minuman',
        ])->assertForbidden();

        // Penjual A tidak bisa update atau hapus menu milik Stan B
        $this->putJson("/api/menu/{$menuB->id}", ['harga' => 1000])->assertForbidden();
        $this->deleteJson("/api/menu/{$menuB->id}")->assertForbidden();

        // Penjual A tidak bisa memindahkan menunya ke Stan B
        $this->putJson("/api/menu/{$menuAId}", ['id_stan' => $stanB->id])->assertForbidden();

        // Penjual A bisa update dan hapus menunya sendiri
        $this->putJson("/api/menu/{$menuAId}", [
            'harga' => 16000,
            'kategori' => 'add on',
        ])->assertOk()
            ->assertJsonPath('data.harga', 16000)
            ->assertJsonPath('data.kategori', 'add on');

        $this->deleteJson("/api/menu/{$menuAId}")->assertOk();
        $this->assertDatabaseMissing('menus', ['id' => $menuAId]);
    }

    public function test_penjual_tidak_bisa_aktivasi_stan_sendiri_atau_mengubah_stan_penjual_lain(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanB = Stan::query()->create(['id_user' => $penjualB->id, 'nama_stan' => 'Stan B', 'status' => 'aktif']);

        Sanctum::actingAs($penjualA);

        // Penjual A mendaftarkan stan tanpa id_user; status dipaksa nonaktif meski mengirim aktif
        $createRes = $this->postJson('/api/stan', [
            'nama_stan' => 'Stan A Baru',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.id_user', $penjualA->id)
            ->assertJsonPath('data.status', 'nonaktif');

        $stanAId = $createRes->json('data.id');

        // Penjual A tidak bisa membuat stan kedua
        $this->postJson('/api/stan', [
            'nama_stan' => 'Stan A Kedua',
        ])->assertUnprocessable();

        // Penjual A tidak bisa mengaktifkan stannya sendiri atau mengganti pemilik
        $this->putJson("/api/stan/{$stanAId}", ['status' => 'aktif'])->assertForbidden();
        $this->putJson("/api/stan/{$stanAId}", ['id_user' => $penjualB->id])->assertForbidden();

        // Penjual A tidak bisa mengubah Stan B
        $this->putJson("/api/stan/{$stanB->id}", ['nama_stan' => 'Dibajak'])->assertForbidden();

        // Penjual A bisa mengubah detail stannya sendiri
        $this->putJson("/api/stan/{$stanAId}", ['nama_stan' => 'Stan A Update'])
            ->assertOk()
            ->assertJsonPath('data.nama_stan', 'Stan A Update');

        // Admin dapat mengaktifkan Stan A
        Sanctum::actingAs($admin);
        $this->putJson("/api/stan/{$stanAId}", ['status' => 'aktif'])
            ->assertOk()
            ->assertJsonPath('data.status', 'aktif');
    }

    public function test_route_web_admin_terproteksi_auth_dan_role_admin(): void
    {
        $this->withoutVite();

        $this->get('/admin/dashboard')->assertRedirect('/masuk');

        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mahasiswa)
            ->get('/admin/dashboard')
            ->assertForbidden();

        $penjual = User::factory()->create(['role' => 'penjual']);
        $this->actingAs($penjual)
            ->get('/admin/tenant')
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk();
    }
}
