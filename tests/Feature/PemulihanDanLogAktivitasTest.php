<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Stan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PemulihanDanLogAktivitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_dan_memulihkan_data_soft_deleted_serta_tercatat_di_log_aktivitas(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Foodcourt']);
        $penjual = User::factory()->create(['role' => 'penjual', 'name' => 'Pak Rudi']);

        $stan = Stan::query()->create(['id_user' => $penjual->id, 'nama_stan' => 'Kopi Rektorat', 'status' => 'aktif']);
        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Es Teh Jumbo',
            'harga' => 5000,
            'stok' => 20,
            'kategori' => 'minuman',
        ]);
        $meja = Meja::query()->create(['nomor' => 'B09', 'keterangan' => 'Area Tengah', 'is_active' => true]);

        // Penjual menghapus menu (soft delete)
        Sanctum::actingAs($penjual);
        $this->deleteJson("/api/menu/{$menu->id}")->assertOk();

        // Admin menghapus meja (soft delete)
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/meja/{$meja->id}")->assertOk();

        $this->assertSoftDeleted('menus', ['id' => $menu->id]);
        $this->assertSoftDeleted('mejas', ['id' => $meja->id]);

        // Admin melihat daftar data terhapus
        $this->getJson('/api/admin/pemulihan')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/admin/pemulihan?jenis=menu')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', 'Menu')
            ->assertJsonPath('data.0.oleh', 'Pak Rudi');

        // Admin memulihkan menu & meja
        $this->postJson("/api/admin/pemulihan/menu/{$menu->id}/restore")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson("/api/admin/pemulihan/meja/{$meja->id}/restore")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotSoftDeleted('menus', ['id' => $menu->id]);
        $this->assertNotSoftDeleted('mejas', ['id' => $meja->id]);
        $this->assertNull($menu->fresh()->deleted_by);
        $this->assertNull($meja->fresh()->deleted_by);

        // Log aktivitas mencatat aksi Hapus dan Pulihkan
        $this->getJson('/api/admin/log-aktivitas')
            ->assertOk()
            ->assertJsonCount(4, 'data');

        $this->getJson('/api/admin/log-aktivitas?jenis=Pulihkan&q=Es%20Teh')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pengguna', 'Admin Foodcourt')
            ->assertJsonPath('data.0.peran', 'Admin')
            ->assertJsonPath('data.0.objek', 'Menu');

        // Export CSV log aktivitas
        $exportRes = $this->get('/api/admin/log-aktivitas/export');
        $exportRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportRes->headers->get('content-type'));
    }

    public function test_non_admin_diblokir_mengakses_pemulihan_dan_log_aktivitas(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        Sanctum::actingAs($mahasiswa);

        $this->getJson('/api/admin/pemulihan')->assertForbidden();
        $this->getJson('/api/admin/log-aktivitas')->assertForbidden();
    }
}
